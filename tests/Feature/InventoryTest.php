<?php

use App\Enums\MovementType;
use App\Enums\StockLocationType;
use App\Models\Artisan;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\StockItem;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\InventoryException;
use App\Services\Inventory\InventoryService;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StockLocationSeeder;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        ReferenceDataSeeder::class,
        StockLocationSeeder::class,
    ]);

    $this->founder = User::factory()->create();
    $this->founder->roles()->attach(Role::query()->where('slug', Role::FOUNDER)->firstOrFail());

    $this->opsManager = User::factory()->create();
    $this->opsManager->roles()->attach(Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail());

    $this->central = StockLocation::query()->where('name', 'Central Store')->firstOrFail();
    $this->item = StockItem::factory()->create(['code' => 'MAT-BEAD-RED', 'unit' => 'pcs', 'standard_cost' => 10]);
    $this->inventory = app(InventoryService::class);
});

function onHand(StockItem $item, StockLocation $location): float
{
    return (float) (StockBalance::query()
        ->where('stock_item_id', $item->id)
        ->where('stock_location_id', $location->id)
        ->value('quantity_on_hand') ?? 0);
}

test('INV-01: receive 20, issue 5, issue 4, return 1 gives on-hand balance of 12 and ledger reconciles', function (): void {
    $this->actingAs($this->opsManager);

    $this->inventory->receive($this->item, $this->central, 20, 10.5, 'Supplier delivery');
    $this->inventory->issue($this->item, $this->central, 5, 'Issued for training');
    $this->inventory->issue($this->item, $this->central, 4);
    $last = $this->inventory->returnToStock($this->item, $this->central, 1, 'Unused beads returned');

    expect(onHand($this->item, $this->central))->toBe(12.0);
    expect((float) $last->balance_after)->toBe(12.0);

    // Signed convention: ledger sum equals on-hand.
    expect((float) StockMovement::query()->where('stock_item_id', $this->item->id)->sum('quantity'))->toBe(12.0);
    expect(StockMovement::query()->where('stock_item_id', $this->item->id)->count())->toBe(4);
    expect($this->inventory->reconcile())->toBeEmpty();
    expect(AuditLog::query()->where('action', 'stock.receipt')->exists())->toBeTrue();
});

test('INV-01 (HTTP): operations manager posts movements through the portal', function (): void {
    $post = fn (array $data) => $this->actingAs($this->opsManager)->post('/admin/inventory/movements', [
        'stock_item_id' => $this->item->id,
        'stock_location_id' => $this->central->id,
        ...$data,
    ]);

    $post(['operation' => 'receipt', 'quantity' => 20, 'unit_cost' => 12])->assertRedirect("/admin/inventory/items/{$this->item->id}");
    $post(['operation' => 'issue', 'quantity' => 5])->assertSessionHasNoErrors();
    $post(['operation' => 'issue', 'quantity' => 4])->assertSessionHasNoErrors();
    $post(['operation' => 'return', 'quantity' => 1])->assertSessionHasNoErrors();

    expect(onHand($this->item, $this->central))->toBe(12.0);

    $this->actingAs($this->opsManager)
        ->get("/admin/inventory/items/{$this->item->id}")
        ->assertOk()
        ->assertSee('MAT-BEAD-RED')
        ->assertSee('Movement History');
});

test('INV-02: issuing more than available is rejected with no partial movement or negative balance', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->item, $this->central, 10);
    $movementsBefore = StockMovement::query()->count();

    expect(fn () => $this->inventory->issue($this->item, $this->central, 15))
        ->toThrow(InsufficientStockException::class);

    expect(StockMovement::query()->count())->toBe($movementsBefore);
    expect(onHand($this->item, $this->central))->toBe(10.0);

    // Same rule via HTTP
    $this->post('/admin/inventory/movements', [
        'operation' => 'issue',
        'stock_item_id' => $this->item->id,
        'stock_location_id' => $this->central->id,
        'quantity' => 10.001,
    ])->assertSessionHasErrors('quantity');

    expect(StockMovement::query()->count())->toBe($movementsBefore);
    expect(onHand($this->item, $this->central))->toBe(10.0);
});

test('INV-02: a failed transfer rolls back both sides of the transaction', function (): void {
    $this->actingAs($this->opsManager);
    $other = StockLocation::factory()->create();
    $this->inventory->receive($this->item, $this->central, 3);

    expect(fn () => $this->inventory->transfer($this->item, $this->central, $other, 5))
        ->toThrow(InsufficientStockException::class);

    expect(onHand($this->item, $this->central))->toBe(3.0);
    expect(onHand($this->item, $other))->toBe(0.0);
    expect(StockMovement::query()->whereNotNull('transfer_group_id')->count())->toBe(0);
});

test('INV-03: transfer decreases source and increases destination by the same quantity', function (): void {
    $artisan = Artisan::factory()->create();
    $artisanLocation = StockLocation::factory()->create([
        'name' => 'Held by '.$artisan->artisan_no,
        'location_type' => StockLocationType::Artisan,
        'artisan_id' => $artisan->id,
    ]);

    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->item, $this->central, 50);

    $this->post('/admin/inventory/movements', [
        'operation' => 'transfer',
        'stock_item_id' => $this->item->id,
        'stock_location_id' => $this->central->id,
        'destination_location_id' => $artisanLocation->id,
        'quantity' => 18.5,
        'reason' => 'Materials for crochet assignment',
    ])->assertSessionHasNoErrors();

    expect(onHand($this->item, $this->central))->toBe(31.5);
    expect(onHand($this->item, $artisanLocation))->toBe(18.5);

    $pair = StockMovement::query()->whereNotNull('transfer_group_id')->get();
    expect($pair)->toHaveCount(2);
    expect($pair->pluck('transfer_group_id')->unique())->toHaveCount(1);
    expect((float) $pair->sum('quantity'))->toBe(0.0);
    expect($pair->firstWhere('movement_type', MovementType::TransferOut)->stock_location_id)->toBe($this->central->id);
    expect($this->inventory->reconcile())->toBeEmpty();

    // Transfer to the same location is rejected by validation.
    $this->post('/admin/inventory/movements', [
        'operation' => 'transfer',
        'stock_item_id' => $this->item->id,
        'stock_location_id' => $this->central->id,
        'destination_location_id' => $this->central->id,
        'quantity' => 1,
    ])->assertSessionHasErrors('destination_location_id');
});

test('INV-04: stock adjustment without a reason is rejected', function (): void {
    $this->actingAs($this->founder);
    $this->inventory->receive($this->item, $this->central, 10);
    $before = StockMovement::query()->count();

    $this->post('/admin/inventory/movements', [
        'operation' => 'adjustment',
        'adjustment_direction' => 'out',
        'stock_item_id' => $this->item->id,
        'stock_location_id' => $this->central->id,
        'quantity' => 2,
        'reason' => '',
    ])->assertSessionHasErrors('reason');

    expect(fn () => $this->inventory->adjust($this->item, $this->central, 'out', 2, '   '))
        ->toThrow(InventoryException::class);

    // Wastage also requires a reason.
    expect(fn () => $this->inventory->recordWastage($this->item, $this->central, 1, null))
        ->toThrow(InventoryException::class);

    expect(StockMovement::query()->count())->toBe($before);

    // With a reason, the Founder's adjustment posts and is audited.
    $this->post('/admin/inventory/movements', [
        'operation' => 'adjustment',
        'adjustment_direction' => 'out',
        'stock_item_id' => $this->item->id,
        'stock_location_id' => $this->central->id,
        'quantity' => 2,
        'reason' => 'Physical count variance — December stock take',
    ])->assertSessionHasNoErrors();

    expect(onHand($this->item, $this->central))->toBe(8.0);
    expect(AuditLog::query()->where('action', 'stock.adjustment_out')->exists())->toBeTrue();
});

test('operations manager cannot post stock adjustments (inventory.adjust is Founder-only)', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->item, $this->central, 10);

    $this->post('/admin/inventory/movements', [
        'operation' => 'adjustment',
        'adjustment_direction' => 'in',
        'stock_item_id' => $this->item->id,
        'stock_location_id' => $this->central->id,
        'quantity' => 5,
        'reason' => 'Trying to inflate stock',
    ])->assertForbidden();

    expect(onHand($this->item, $this->central))->toBe(10.0);
});

test('posted stock movements are immutable and cannot be edited or deleted', function (): void {
    $this->actingAs($this->opsManager);
    $movement = $this->inventory->receive($this->item, $this->central, 5);

    expect(fn () => $movement->update(['quantity' => 500]))->toThrow(LogicException::class);
    expect(fn () => $movement->delete())->toThrow(LogicException::class);
    expect((float) $movement->fresh()->quantity)->toBe(5.0);
});

test('reservations reduce available stock and block issuing reserved quantities', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->item, $this->central, 10);
    $this->inventory->reserve($this->item, $this->central, 7);

    expect($this->inventory->availableQuantity($this->item, $this->central))->toBe(3.0);
    expect(onHand($this->item, $this->central))->toBe(10.0);

    expect(fn () => $this->inventory->issue($this->item, $this->central, 4))
        ->toThrow(InsufficientStockException::class);
    expect(fn () => $this->inventory->reserve($this->item, $this->central, 4))
        ->toThrow(InsufficientStockException::class);

    $this->inventory->releaseReservation($this->item, $this->central, 7);
    expect($this->inventory->availableQuantity($this->item, $this->central))->toBe(10.0);
    expect($this->inventory->reconcile())->toBeEmpty();
});

test('reconciliation detects a tampered cached balance', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->item, $this->central, 10);

    StockBalance::query()
        ->where('stock_item_id', $this->item->id)
        ->update(['quantity_on_hand' => 99]);

    $discrepancies = $this->inventory->reconcile();
    expect($discrepancies)->toHaveCount(1);
    expect($discrepancies->first()['ledger_on_hand'])->toBe(10.0);
    expect($discrepancies->first()['cached_on_hand'])->toBe(99.0);

    $this->get('/admin/inventory/reports')
        ->assertOk()
        ->assertSee('1 discrepancies');
});

test('low-stock items are flagged in reports, list filter and dashboard', function (): void {
    $this->actingAs($this->opsManager);
    $low = StockItem::factory()->create(['code' => 'MAT-YARN-LOW', 'minimum_level' => 20]);
    $ok = StockItem::factory()->create(['code' => 'MAT-YARN-OK', 'minimum_level' => 5]);
    $this->inventory->receive($low, $this->central, 8);
    $this->inventory->receive($ok, $this->central, 30);

    expect(StockItem::query()->lowStock()->pluck('code')->all())->toBe(['MAT-YARN-LOW']);

    $this->get('/admin/inventory/items?low_stock=1')
        ->assertOk()
        ->assertSee('MAT-YARN-LOW')
        ->assertDontSee('MAT-YARN-OK');

    $this->get('/admin/inventory/reports')
        ->assertOk()
        ->assertSee('MAT-YARN-LOW')
        ->assertSee('Reconciled');

    $this->get('/admin/dashboard')->assertOk()->assertSee('Low-Stock Items');
});

test('stock items, locations and movement pages render and stock item codes are unique', function (): void {
    $this->actingAs($this->opsManager);

    $this->post('/admin/inventory/items', [
        'code' => 'pkg-box-small',
        'name' => 'Small gift box',
        'item_type' => 'packaging',
        'unit' => 'pcs',
        'minimum_level' => 10,
        'standard_cost' => 35,
        'currency' => 'KES',
        'is_active' => '1',
    ])->assertRedirect();

    expect(StockItem::query()->where('code', 'PKG-BOX-SMALL')->exists())->toBeTrue();

    $this->post('/admin/inventory/items', [
        'code' => 'PKG-BOX-SMALL',
        'name' => 'Duplicate',
        'item_type' => 'packaging',
        'unit' => 'pcs',
        'minimum_level' => 0,
        'currency' => 'KES',
    ])->assertSessionHasErrors('code');

    $this->post('/admin/inventory/locations', [
        'name' => 'Artisan-held stock',
        'location_type' => 'artisan',
    ])->assertSessionHasErrors('artisan_id');

    $this->get('/admin/inventory/items')->assertOk()->assertSee('PKG-BOX-SMALL');
    $this->get('/admin/inventory/locations')->assertOk()->assertSee('Central Store')->assertSee('Finished Goods Store');
    $this->get('/admin/inventory/movements')->assertOk();
    $this->get('/admin/inventory/movements/create')->assertOk()->assertDontSee('Adjustment — audited');

    $this->actingAs($this->founder)
        ->get('/admin/inventory/movements/create')
        ->assertOk()
        ->assertSee('Adjustment — audited');
});
