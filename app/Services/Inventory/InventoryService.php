<?php

namespace App\Services\Inventory;

use App\Enums\MovementType;
use App\Models\StockBalance;
use App\Models\StockItem;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Single entry point for all stock changes.
 *
 * Every operation validates input, locks the relevant balance row(s), posts
 * immutable signed ledger movements and updates cached balances inside one
 * database transaction. Failures roll back completely (no partial movements).
 */
class InventoryService
{
    private const PRECISION = 3;

    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function receive(StockItem $item, StockLocation $location, float|string $quantity, float|string|null $unitCost = null, ?string $reason = null, ?Model $reference = null): StockMovement
    {
        return $this->record(MovementType::Receipt, $item, $location, $quantity, $reason, $reference, $unitCost);
    }

    public function issue(StockItem $item, StockLocation $location, float|string $quantity, ?string $reason = null, ?Model $reference = null): StockMovement
    {
        return $this->record(MovementType::Issue, $item, $location, $quantity, $reason, $reference);
    }

    public function returnToStock(StockItem $item, StockLocation $location, float|string $quantity, ?string $reason = null, ?Model $reference = null): StockMovement
    {
        return $this->record(MovementType::ReturnToStock, $item, $location, $quantity, $reason, $reference);
    }

    public function recordWastage(StockItem $item, StockLocation $location, float|string $quantity, ?string $reason, ?Model $reference = null): StockMovement
    {
        return $this->record(MovementType::Wastage, $item, $location, $quantity, $reason, $reference);
    }

    public function adjust(StockItem $item, StockLocation $location, string $direction, float|string $quantity, ?string $reason): StockMovement
    {
        $type = match ($direction) {
            'in' => MovementType::AdjustmentIn,
            'out' => MovementType::AdjustmentOut,
            default => throw new InventoryException('Adjustment direction must be "in" or "out".'),
        };

        return $this->record($type, $item, $location, $quantity, $reason);
    }

    public function reserve(StockItem $item, StockLocation $location, float|string $quantity, ?Model $reference = null, ?string $reason = null): StockMovement
    {
        return $this->record(MovementType::Reservation, $item, $location, $quantity, $reason, $reference);
    }

    public function releaseReservation(StockItem $item, StockLocation $location, float|string $quantity, ?Model $reference = null, ?string $reason = null): StockMovement
    {
        return $this->record(MovementType::ReservationRelease, $item, $location, $quantity, $reason, $reference);
    }

    /**
     * Post a single (non-transfer) movement.
     */
    public function record(
        MovementType $type,
        StockItem $item,
        StockLocation $location,
        float|string $quantity,
        ?string $reason = null,
        ?Model $reference = null,
        float|string|null $unitCost = null
    ): StockMovement {
        if ($type->isTransfer()) {
            throw new InventoryException('Use transfer() to move stock between locations.');
        }

        $qty = $this->normaliseQuantity($quantity);
        $reason = $this->normaliseReason($reason);
        $this->guardReason($type, $reason);
        $this->guardActive($item, $location);

        return DB::transaction(function () use ($type, $item, $location, $qty, $reason, $reference, $unitCost): StockMovement {
            $balance = $this->lockBalance($item->id, $location->id);
            $movement = $this->post($balance, $type, $item, $location, $qty, $reason, $reference, $unitCost);

            $this->auditService->record(
                action: 'stock.'.$type->value,
                entity: $movement,
                after: $this->snapshot($movement, $item, $location),
                metadata: $reason ? ['reason' => $reason] : null
            );

            return $movement;
        });
    }

    /**
     * Move stock between two locations as a paired transfer_out / transfer_in.
     */
    public function transfer(StockItem $item, StockLocation $from, StockLocation $to, float|string $quantity, ?string $reason = null): StockTransfer
    {
        if ($from->is($to)) {
            throw new InventoryException('Source and destination locations must be different.');
        }

        $qty = $this->normaliseQuantity($quantity);
        $reason = $this->normaliseReason($reason);
        $this->guardActive($item, $from);
        $this->guardActive($item, $to);

        return DB::transaction(function () use ($item, $from, $to, $qty, $reason): StockTransfer {
            $groupId = (string) Str::uuid();

            // Lock in a deterministic order to avoid deadlocks between concurrent transfers.
            $locationIds = [$from->id, $to->id];
            sort($locationIds);
            $balances = [];
            foreach ($locationIds as $locationId) {
                $balances[$locationId] = $this->lockBalance($item->id, $locationId);
            }

            $out = $this->post($balances[$from->id], MovementType::TransferOut, $item, $from, $qty, $reason, null, null, $groupId);
            $in = $this->post($balances[$to->id], MovementType::TransferIn, $item, $to, $qty, $reason, null, null, $groupId);

            $transfer = StockTransfer::query()->create([
                'transfer_group_id' => $groupId,
                'stock_item_id' => $item->id,
                'from_location_id' => $from->id,
                'to_location_id' => $to->id,
                'quantity' => $qty,
                'reason' => $reason,
                'created_by' => Auth::id(),
                'created_at' => now(),
            ]);

            $this->auditService->record(
                action: 'stock.transfer',
                entity: $transfer,
                after: [
                    'item_code' => $item->code,
                    'from' => $from->name,
                    'to' => $to->name,
                    'quantity' => $qty,
                    'movement_ids' => [$out->id, $in->id],
                ],
                metadata: $reason ? ['reason' => $reason] : null
            );

            return $transfer;
        });
    }

    public function balanceFor(StockItem $item, StockLocation $location): ?StockBalance
    {
        return StockBalance::query()
            ->where('stock_item_id', $item->id)
            ->where('stock_location_id', $location->id)
            ->first();
    }

    public function availableQuantity(StockItem $item, StockLocation $location): float
    {
        return $this->balanceFor($item, $location)?->available() ?? 0.0;
    }

    /**
     * Compare cached balances with the authoritative ledger.
     *
     * @return Collection<int, array<string, mixed>> Discrepancies only (empty = reconciled).
     */
    public function reconcile(): Collection
    {
        $ledger = [];

        StockMovement::query()
            ->selectRaw('stock_item_id, stock_location_id, movement_type, SUM(quantity) as total')
            ->groupBy('stock_item_id', 'stock_location_id', 'movement_type')
            ->get()
            ->each(function (StockMovement $row) use (&$ledger): void {
                $key = $row->stock_item_id.'-'.$row->stock_location_id;
                $ledger[$key] ??= [
                    'stock_item_id' => (int) $row->stock_item_id,
                    'stock_location_id' => (int) $row->stock_location_id,
                    'on_hand' => 0.0,
                    'reserved' => 0.0,
                ];

                $type = $row->movement_type instanceof MovementType
                    ? $row->movement_type
                    : MovementType::from((string) $row->movement_type);

                $field = $type->affectsReserved() ? 'reserved' : 'on_hand';
                $ledger[$key][$field] = round($ledger[$key][$field] + (float) $row->getRawOriginal('total'), self::PRECISION);
            });

        $balances = StockBalance::query()->get()->keyBy(fn (StockBalance $b) => $b->stock_item_id.'-'.$b->stock_location_id);
        $keys = collect(array_keys($ledger))->merge($balances->keys())->unique();

        $items = StockItem::query()->pluck('code', 'id');
        $locations = StockLocation::query()->pluck('name', 'id');

        return $keys->map(function (string $key) use ($ledger, $balances, $items, $locations): ?array {
            $balance = $balances->get($key);
            $entry = $ledger[$key] ?? null;

            $itemId = $entry['stock_item_id'] ?? $balance->stock_item_id;
            $locationId = $entry['stock_location_id'] ?? $balance->stock_location_id;

            $ledgerOnHand = $entry['on_hand'] ?? 0.0;
            $ledgerReserved = $entry['reserved'] ?? 0.0;
            $cachedOnHand = round((float) ($balance?->quantity_on_hand ?? 0), self::PRECISION);
            $cachedReserved = round((float) ($balance?->quantity_reserved ?? 0), self::PRECISION);

            if (abs($ledgerOnHand - $cachedOnHand) < 0.0005 && abs($ledgerReserved - $cachedReserved) < 0.0005) {
                return null;
            }

            return [
                'item_code' => $items[$itemId] ?? "#{$itemId}",
                'location' => $locations[$locationId] ?? "#{$locationId}",
                'cached_on_hand' => $cachedOnHand,
                'ledger_on_hand' => $ledgerOnHand,
                'cached_reserved' => $cachedReserved,
                'ledger_reserved' => $ledgerReserved,
            ];
        })->filter()->values();
    }

    private function post(
        StockBalance $balance,
        MovementType $type,
        StockItem $item,
        StockLocation $location,
        float $qty,
        ?string $reason,
        ?Model $reference,
        float|string|null $unitCost,
        ?string $transferGroupId = null
    ): StockMovement {
        $signed = round($type->direction() * $qty, self::PRECISION);
        $onHand = (float) $balance->quantity_on_hand;
        $reserved = (float) $balance->quantity_reserved;

        if ($type->affectsReserved()) {
            if ($signed > 0 && round($qty - ($onHand - $reserved), self::PRECISION) > 0) {
                throw new InsufficientStockException($this->insufficientMessage($item, $location, $qty, $onHand - $reserved));
            }

            $newReserved = round($reserved + $signed, self::PRECISION);
            if ($newReserved < 0) {
                throw new InventoryException('Cannot release more stock than is currently reserved.');
            }

            $balance->quantity_reserved = $newReserved;
        } else {
            if ($signed < 0 && ! $this->allowsNegativeStock()) {
                $available = round($onHand - $reserved, self::PRECISION);
                if (round($qty - $available, self::PRECISION) > 0) {
                    throw new InsufficientStockException($this->insufficientMessage($item, $location, $qty, $available));
                }
            }

            $balance->quantity_on_hand = round($onHand + $signed, self::PRECISION);
        }

        $balance->save();

        $hasCost = $unitCost !== null && $unitCost !== '';

        return StockMovement::query()->create([
            'stock_item_id' => $item->id,
            'stock_location_id' => $location->id,
            'movement_type' => $type,
            'quantity' => $signed,
            'balance_after' => $balance->quantity_on_hand,
            'unit_cost' => $hasCost ? round((float) $unitCost, 2) : null,
            'currency' => $hasCost ? ($item->currency ?: config('msems.default_currency', 'KES')) : null,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'transfer_group_id' => $transferGroupId,
            'reason' => $reason,
            'created_by' => Auth::id(),
            'created_at' => now(),
        ]);
    }

    private function lockBalance(int $itemId, int $locationId): StockBalance
    {
        StockBalance::query()->insertOrIgnore([
            'stock_item_id' => $itemId,
            'stock_location_id' => $locationId,
            'quantity_on_hand' => 0,
            'quantity_reserved' => 0,
            'updated_at' => now(),
        ]);

        return StockBalance::query()
            ->where('stock_item_id', $itemId)
            ->where('stock_location_id', $locationId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function normaliseQuantity(float|string $quantity): float
    {
        if (! is_numeric($quantity)) {
            throw new InventoryException('Quantity must be a number.');
        }

        $qty = round((float) $quantity, self::PRECISION);

        if ($qty <= 0) {
            throw new InventoryException('Quantity must be greater than zero.');
        }

        return $qty;
    }

    private function normaliseReason(?string $reason): ?string
    {
        $reason = $reason !== null ? trim($reason) : null;

        return $reason === '' ? null : $reason;
    }

    private function guardReason(MovementType $type, ?string $reason): void
    {
        if ($type->requiresReason() && $reason === null) {
            throw new InventoryException("A reason is required for {$type->label()} movements.");
        }
    }

    private function guardActive(StockItem $item, StockLocation $location): void
    {
        if (! $item->is_active) {
            throw new InventoryException("Stock item {$item->code} is inactive.");
        }

        if (! $location->is_active) {
            throw new InventoryException("Stock location {$location->name} is inactive.");
        }
    }

    private function allowsNegativeStock(): bool
    {
        return (bool) SystemSetting::getValue('stock.allow_negative_stock', false);
    }

    private function insufficientMessage(StockItem $item, StockLocation $location, float $requested, float $available): string
    {
        return sprintf(
            'Insufficient available stock for %s at %s: requested %s, available %s %s.',
            $item->code,
            $location->name,
            StockItem::formatQty($requested),
            StockItem::formatQty(max($available, 0)),
            $item->unit
        );
    }

    private function snapshot(StockMovement $movement, StockItem $item, StockLocation $location): array
    {
        return [
            'item_code' => $item->code,
            'location' => $location->name,
            'movement_type' => $movement->movement_type->value,
            'quantity' => (float) $movement->quantity,
            'balance_after' => (float) $movement->balance_after,
        ];
    }
}
