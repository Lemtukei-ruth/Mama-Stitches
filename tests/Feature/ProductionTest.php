<?php

use App\Enums\ArtisanStage;
use App\Enums\MovementType;
use App\Enums\ProductionAssignmentStatus;
use App\Enums\ProductionOrderStatus;
use App\Enums\QualityInspectionOutcome;
use App\Enums\RateBasis;
use App\Enums\StockItemType;
use App\Models\Artisan;
use App\Models\AuditLog;
use App\Models\ProductionAssignment;
use App\Models\ProductionOrder;
use App\Models\QualityInspection;
use App\Models\Role;
use App\Models\StockBalance;
use App\Models\StockItem;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\InventoryService;
use App\Services\Production\ProductionException;
use App\Services\Production\ProductionService;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StockLocationSeeder;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        ReferenceDataSeeder::class,
        StockLocationSeeder::class,
    ]);

    $this->opsManager = User::factory()->create();
    $this->opsManager->roles()->attach(Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail());

    $this->central = StockLocation::query()->where('name', 'Central Store')->firstOrFail();
    $this->finishedStore = StockLocation::query()->where('name', 'Finished Goods Store')->firstOrFail();

    $this->beads = StockItem::factory()->create([
        'code' => 'MAT-PEARL-BEADS',
        'name' => 'Pearl Beads',
        'item_type' => StockItemType::Material,
        'unit' => 'packs',
    ]);

    $this->almondBag = StockItem::factory()->create([
        'code' => 'FG-ALMOND-BAG',
        'name' => 'Almond Bead Bag',
        'item_type' => StockItemType::FinishedProduct,
        'unit' => 'pcs',
    ]);

    $this->artisan = Artisan::factory()->create(['stage' => ArtisanStage::Supplier]);
    $this->inventory = app(InventoryService::class);
    $this->production = app(ProductionService::class);
});

test('PROD-01: quality inspection enforces reconciliation of accepted, rejected and rework to submitted quantity', function (): void {
    $this->actingAs($this->opsManager);
    $order = $this->production->createOrder('PO-1001', $this->almondBag, 10);
    $assignment = $this->production->assignArtisan($order, $this->artisan, 10, 1200, 'KES', RateBasis::PerPiece);

    // Mismatched totals (7 + 2 != 10) must be rejected
    expect(fn () => $this->production->recordInspection($assignment, 10, 7, 2, 0, 'Loose clasp'))
        ->toThrow(ProductionException::class);

    // Rejected units without reason must be rejected
    expect(fn () => $this->production->recordInspection($assignment, 10, 8, 2, 0, ''))
        ->toThrow(ProductionException::class);

    // Reconciled inspection (7 accepted + 2 rejected + 1 rework = 10 submitted) succeeds
    $inspection = $this->production->recordInspection($assignment, 10, 7, 2, 1, '2 broken handles, 1 loose lining');

    expect($inspection->outcome)->toBe(QualityInspectionOutcome::Partial);
    expect((float) $inspection->accepted_quantity)->toBe(7.0);
    expect((float) $inspection->rejected_quantity)->toBe(2.0);
    expect((float) $inspection->rework_quantity)->toBe(1.0);
    expect($inspection->calculatedPayableAmount())->toBe(8400.0);
});

test('PROD-02: attempting to receive rejected units into saleable stock is blocked', function (): void {
    $this->actingAs($this->opsManager);
    $order = $this->production->createOrder('PO-1002', $this->almondBag, 5);
    $assignment = $this->production->assignArtisan($order, $this->artisan, 5, 1000, 'KES');

    $inspection = $this->production->recordInspection($assignment, 5, 0, 5, 0, 'Wrong bead pattern');
    expect($inspection->outcome)->toBe(QualityInspectionOutcome::Rejected);

    expect(fn () => $this->production->receiveAcceptedOutput($inspection, $this->finishedStore))
        ->toThrow(ProductionException::class);

    $finishedBalance = StockBalance::query()
        ->where('stock_item_id', $this->almondBag->id)
        ->where('stock_location_id', $this->finishedStore->id)
        ->value('quantity_on_hand');

    expect((float) ($finishedBalance ?? 0))->toBe(0.0);
    expect($inspection->fresh()->isReceivedToStock())->toBeFalse();
});

test('PROD-03: accepted production units enter finished stock once only and duplicate receipt is blocked', function (): void {
    $this->actingAs($this->opsManager);
    $order = $this->production->createOrder('PO-1003', $this->almondBag, 6);
    $assignment = $this->production->assignArtisan($order, $this->artisan, 6, 1500, 'KES');

    $inspection = $this->production->recordInspection($assignment, 6, 6, 0, 0);
    $received = $this->production->receiveAcceptedOutput($inspection, $this->finishedStore);

    expect($received->isReceivedToStock())->toBeTrue();
    expect($assignment->fresh()->status)->toBe(ProductionAssignmentStatus::Completed);
    expect($order->fresh()->status)->toBe(ProductionOrderStatus::Completed);

    $onHand = (float) StockBalance::query()
        ->where('stock_item_id', $this->almondBag->id)
        ->where('stock_location_id', $this->finishedStore->id)
        ->value('quantity_on_hand');
    expect($onHand)->toBe(6.0);

    // Second attempt to receive the same inspection must be blocked
    expect(fn () => $this->production->receiveAcceptedOutput($inspection, $this->finishedStore))
        ->toThrow(ProductionException::class);

    // Still 6.0 and only one production_receipt ledger entry
    expect(StockMovement::query()
        ->where('stock_item_id', $this->almondBag->id)
        ->where('movement_type', MovementType::ProductionReceipt->value)
        ->count())->toBe(1);
    expect($this->inventory->reconcile())->toBeEmpty();
    expect(AuditLog::query()->where('action', 'production.accepted_received')->exists())->toBeTrue();
});

test('material issues integrate with InventoryService and reconcile returned, consumed and wasted quantities', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->beads, $this->central, 30);

    $order = $this->production->createOrder('PO-1004', $this->almondBag, 5);
    $assignment = $this->production->assignArtisan($order, $this->artisan, 5, 1000, 'KES');

    // Issuing more than available fails cleanly
    expect(fn () => $this->production->issueMaterial($assignment, $this->beads, $this->central, 40))
        ->toThrow(InsufficientStockException::class);

    // Issue 20 packs
    $issue = $this->production->issueMaterial($assignment, $this->beads, $this->central, 20);
    expect($this->inventory->availableQuantity($this->beads, $this->central))->toBe(10.0);

    // Over-reconciling (> 20) fails
    expect(fn () => $this->production->reconcileMaterial($issue, 5, 15, 2))
        ->toThrow(ProductionException::class);

    // Reconcile: 3 returned + 16 consumed + 1 wasted = 20 issued
    $reconciled = $this->production->reconcileMaterial($issue, 3, 16, 1, '3 packs returned unused');
    expect($reconciled->outstandingQuantity())->toBe(0.0);
    expect($this->inventory->availableQuantity($this->beads, $this->central))->toBe(13.0);
    expect($this->inventory->reconcile())->toBeEmpty();
});

test('end-to-end production workflow works via HTTP portal routes', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->beads, $this->central, 50);

    $this->post('/admin/production/orders', [
        'order_no' => 'PO-HTTP-01',
        'finished_stock_item_id' => $this->almondBag->id,
        'target_quantity' => 4,
        'specifications' => 'Cream pearl finish',
    ])->assertRedirect();

    $order = ProductionOrder::query()->where('order_no', 'PO-HTTP-01')->firstOrFail();

    $this->post("/admin/production/orders/{$order->id}/assignments", [
        'artisan_id' => $this->artisan->id,
        'assigned_quantity' => 4,
        'agreed_rate' => 1250,
        'currency' => 'KES',
        'rate_basis' => RateBasis::PerPiece->value,
    ])->assertRedirect("/admin/production/orders/{$order->id}");

    $assignment = ProductionAssignment::query()->where('production_order_id', $order->id)->firstOrFail();

    $this->post("/admin/production/assignments/{$assignment->id}/materials", [
        'stock_item_id' => $this->beads->id,
        'stock_location_id' => $this->central->id,
        'quantity' => 12,
    ])->assertRedirect("/admin/production/orders/{$order->id}");

    $this->post("/admin/production/assignments/{$assignment->id}/inspections", [
        'submitted_quantity' => 4,
        'accepted_quantity' => 3,
        'rejected_quantity' => 1,
        'rework_quantity' => 0,
        'notes' => '1 uneven stitch',
    ])->assertRedirect("/admin/production/orders/{$order->id}");

    $inspection = QualityInspection::query()->where('production_assignment_id', $assignment->id)->firstOrFail();

    $this->post("/admin/production/inspections/{$inspection->id}/receive", [
        'stock_location_id' => $this->finishedStore->id,
    ])->assertRedirect("/admin/production/orders/{$order->id}");

    expect($this->inventory->availableQuantity($this->almondBag, $this->finishedStore))->toBe(3.0);

    $this->get("/admin/production/orders/{$order->id}")
        ->assertOk()
        ->assertSee('PO-HTTP-01')
        ->assertSee('KES 3,750.00');
});
