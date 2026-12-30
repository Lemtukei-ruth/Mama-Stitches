<?php

namespace App\Services\Orders;

use App\Enums\MovementType;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\StockLocationType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Models\StockLocation;
use App\Models\SystemSetting;
use App\Services\AuditService;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditService $auditService
    ) {
    }

    /**
     * @param  array<int, array{product_variant_id: int, quantity: float|int|string, unit_price?: float|int|string|null}>  $lines
     */
    public function createOrder(
        array $lines,
        ?Customer $customer = null,
        OrderSource $source = OrderSource::Direct,
        ?StockLocation $stockLocation = null,
        float|string $discount = 0,
        float|string $deliveryFee = 0,
        ?string $customerNotes = null,
        ?string $currency = null
    ): Order {
        if ($lines === []) {
            throw new OrderException('An order must contain at least one item.');
        }

        $resolvedCurrency = strtoupper($currency ?: (string) SystemSetting::getValue('currency.default', config('msems.default_currency', 'KES')));
        $discountVal = round((float) $discount, 2);
        $deliveryVal = round((float) $deliveryFee, 2);

        if ($discountVal < 0 || $deliveryVal < 0) {
            throw new OrderException('Discount and delivery fee cannot be negative.');
        }

        return DB::transaction(function () use (
            $lines,
            $customer,
            $source,
            $stockLocation,
            $discountVal,
            $deliveryVal,
            $customerNotes,
            $resolvedCurrency
        ): Order {
            $location = $stockLocation ?? $this->defaultFulfilmentLocation();

            $order = Order::query()->create([
                'order_no' => $this->generateOrderNo(),
                'customer_id' => $customer?->id,
                'stock_location_id' => $location?->id,
                'source' => $source,
                'status' => OrderStatus::Pending,
                'currency' => $resolvedCurrency,
                'subtotal' => 0,
                'discount' => $discountVal,
                'delivery_fee' => $deliveryVal,
                'total' => 0,
                'customer_notes' => $customerNotes,
                'created_by' => Auth::id(),
            ]);

            $subtotal = 0.0;

            foreach ($lines as $line) {
                $variant = ProductVariant::query()->with('product')->findOrFail($line['product_variant_id']);
                $qty = round((float) $line['quantity'], 3);
                if ($qty <= 0) {
                    throw new OrderException('Order item quantity must be greater than zero.');
                }

                $unitPrice = isset($line['unit_price']) && $line['unit_price'] !== ''
                    ? round((float) $line['unit_price'], 2)
                    : round((float) $variant->price, 2);

                $lineTotal = round($qty * $unitPrice, 2);
                $subtotal = round($subtotal + $lineTotal, 2);

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_variant_id' => $variant->id,
                    'product_name_snapshot' => $variant->displayLabel(),
                    'sku_snapshot' => $variant->sku,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
            }

            $total = round(max($subtotal - $discountVal + $deliveryVal, 0), 2);
            $order->update([
                'subtotal' => $subtotal,
                'total' => $total,
            ]);

            $this->recordHistory($order, null, OrderStatus::Pending, 'Order created');

            $this->auditService->record('order.created', $order, after: [
                'order_no' => $order->order_no,
                'source' => $order->source->value,
                'total' => $total,
                'currency' => $order->currency,
            ]);

            return $order->fresh(['items', 'customer']);
        });
    }

    /**
     * Confirm a pending order and reserve stock transactionally (ORD-01 & ORD-02).
     */
    public function confirm(Order $order, ?StockLocation $location = null): Order
    {
        return DB::transaction(function () use ($order, $location): Order {
            /** @var Order $locked */
            $locked = Order::query()
                ->with(['items.variant.stockItem', 'stockLocation'])
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($locked->status !== OrderStatus::Pending) {
                throw new OrderException("Only pending orders can be confirmed (current status: {$locked->status->label()}).");
            }

            $fulfilmentLocation = $location ?? $locked->stockLocation ?? $this->defaultFulfilmentLocation();
            $shouldReserve = (bool) SystemSetting::getValue('stock.reserve_on_order_confirm', true);

            if ($shouldReserve && ! $locked->hasActiveReservation()) {
                $stockLines = $locked->items->filter(fn (OrderItem $i) => $i->variant?->stockItem !== null);

                if ($stockLines->isNotEmpty() && ! $fulfilmentLocation) {
                    throw new OrderException('No active stock location configured for order fulfilment.');
                }

                foreach ($stockLines as $item) {
                    $this->inventory->reserve(
                        item: $item->variant->stockItem,
                        location: $fulfilmentLocation,
                        quantity: $item->quantity,
                        reference: $locked,
                        reason: "Reserved for order {$locked->order_no}"
                    );
                }

                $locked->stock_location_id = $fulfilmentLocation?->id;
                $locked->stock_reserved_at = now();
            }

            $locked->status = OrderStatus::Confirmed;
            $locked->confirmed_at = now();
            $locked->save();

            $this->recordHistory($locked, OrderStatus::Pending, OrderStatus::Confirmed, 'Order confirmed');

            $this->auditService->record('order.confirmed', $locked, after: [
                'order_no' => $locked->order_no,
                'stock_reserved' => $locked->hasActiveReservation(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Cancel an order and release any active stock reservation once only (ORD-03).
     */
    public function cancel(Order $order, ?string $reason): Order
    {
        $trimmedReason = $reason !== null ? trim($reason) : '';
        if ($trimmedReason === '') {
            throw new OrderException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($order, $trimmedReason): Order {
            /** @var Order $locked */
            $locked = Order::query()
                ->with(['items.variant.stockItem', 'stockLocation'])
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (in_array($locked->status, [OrderStatus::Cancelled, OrderStatus::Delivered, OrderStatus::Returned], true)) {
                throw new OrderException("Order in status {$locked->status->label()} cannot be cancelled.");
            }

            $previousStatus = $locked->status;

            if ($locked->hasActiveReservation() && $locked->stockLocation) {
                foreach ($locked->items as $item) {
                    if ($item->variant?->stockItem) {
                        $this->inventory->releaseReservation(
                            item: $item->variant->stockItem,
                            location: $locked->stockLocation,
                            quantity: $item->quantity,
                            reference: $locked,
                            reason: "Reservation released on cancellation of {$locked->order_no}: {$trimmedReason}"
                        );
                    }
                }
                $locked->stock_reserved_at = null;
            }

            $locked->status = OrderStatus::Cancelled;
            $locked->save();

            $this->recordHistory($locked, $previousStatus, OrderStatus::Cancelled, $trimmedReason);

            $this->auditService->record('order.cancelled', $locked, before: ['status' => $previousStatus->value], after: ['status' => OrderStatus::Cancelled->value], metadata: ['reason' => $trimmedReason]);

            return $locked->fresh();
        });
    }

    public function updateStatus(Order $order, OrderStatus $targetStatus, ?string $reason = null): Order
    {
        if ($targetStatus === OrderStatus::Confirmed) {
            return $this->confirm($order);
        }

        if ($targetStatus === OrderStatus::Cancelled) {
            return $this->cancel($order, $reason);
        }

        return DB::transaction(function () use ($order, $targetStatus, $reason): Order {
            /** @var Order $locked */
            $locked = Order::query()
                ->with(['items.variant.stockItem', 'stockLocation'])
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($locked->status === OrderStatus::Cancelled) {
                throw new OrderException('Cannot change the status of a cancelled order.');
            }

            $previousStatus = $locked->status;

            if ($targetStatus === OrderStatus::Dispatched && $locked->stock_dispatched_at === null) {
                $location = $locked->stockLocation ?? $this->defaultFulfilmentLocation();

                foreach ($locked->items as $item) {
                    if ($item->variant?->stockItem && $location) {
                        if ($locked->hasActiveReservation()) {
                            $this->inventory->releaseReservation(
                                $item->variant->stockItem,
                                $location,
                                $item->quantity,
                                $locked,
                                "Released for dispatch of {$locked->order_no}"
                            );
                        }

                        $this->inventory->record(
                            type: MovementType::Sale,
                            item: $item->variant->stockItem,
                            location: $location,
                            quantity: $item->quantity,
                            reason: "Dispatched for order {$locked->order_no}",
                            reference: $locked
                        );
                    }
                }

                $locked->stock_reserved_at = null;
                $locked->stock_dispatched_at = now();
            }

            if ($targetStatus === OrderStatus::Returned) {
                $trimmedReason = $reason !== null ? trim($reason) : '';
                if ($trimmedReason === '') {
                    throw new OrderException('A reason is required when marking an order as returned.');
                }

                $location = $locked->stockLocation ?? $this->defaultFulfilmentLocation();
                if ($locked->stock_dispatched_at !== null && $location) {
                    foreach ($locked->items as $item) {
                        if ($item->variant?->stockItem) {
                            $this->inventory->record(
                                type: MovementType::CustomerReturn,
                                item: $item->variant->stockItem,
                                location: $location,
                                quantity: $item->quantity,
                                reason: "Customer return for {$locked->order_no}: {$trimmedReason}",
                                reference: $locked
                            );
                        }
                    }
                }
            }

            $locked->status = $targetStatus;
            $locked->save();

            $this->recordHistory($locked, $previousStatus, $targetStatus, $reason);

            $this->auditService->record('order.status_updated', $locked, before: ['status' => $previousStatus->value], after: ['status' => $targetStatus->value]);

            return $locked->fresh();
        });
    }

    public function recordPayment(
        Order $order,
        float|string $amount,
        string $channel,
        ?string $reference = null,
        OrderPaymentStatus $status = OrderPaymentStatus::Confirmed,
        ?string $notes = null
    ): OrderPayment {
        $amountVal = round((float) $amount, 2);
        if ($amountVal <= 0) {
            throw new OrderException('Payment amount must be greater than zero.');
        }

        $payment = OrderPayment::query()->create([
            'order_id' => $order->id,
            'amount' => $amountVal,
            'currency' => $order->currency,
            'channel' => trim($channel),
            'reference' => $reference ? trim($reference) : null,
            'status' => $status,
            'paid_at' => now(),
            'recorded_by' => Auth::id(),
            'notes' => $notes,
        ]);

        $this->auditService->record('order.payment_recorded', $payment, after: [
            'order_no' => $order->order_no,
            'amount' => $amountVal,
            'currency' => $payment->currency,
            'channel' => $payment->channel,
            'status' => $payment->status->value,
        ]);

        return $payment;
    }

    private function defaultFulfilmentLocation(): ?StockLocation
    {
        return StockLocation::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN location_type = ? THEN 0 ELSE 1 END", [StockLocationType::FinishedGoods->value])
            ->first();
    }

    private function generateOrderNo(): string
    {
        $prefix = 'ORD-'.now()->format('Ymd').'-';
        $count = Order::query()->where('order_no', 'like', $prefix.'%')->count() + 1;

        return $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    private function recordHistory(Order $order, ?OrderStatus $from, OrderStatus $to, ?string $reason): void
    {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'changed_by' => Auth::id(),
            'created_at' => now(),
        ]);
    }
}
