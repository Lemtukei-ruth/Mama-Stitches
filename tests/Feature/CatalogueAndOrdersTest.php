<?php

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\StockItemType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\StockItem;
use App\Models\StockLocation;
use App\Models\User;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\OrderException;
use App\Services\Orders\OrderService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StockLocationSeeder;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        ReferenceDataSeeder::class,
        StockLocationSeeder::class,
        CategorySeeder::class,
    ]);

    $this->founder = User::factory()->create();
    $this->founder->roles()->attach(Role::query()->where('slug', Role::FOUNDER)->firstOrFail());

    $this->opsManager = User::factory()->create();
    $this->opsManager->roles()->attach(Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail());

    $this->finishedStore = StockLocation::query()->where('name', 'Finished Goods Store')->firstOrFail();

    $this->stockItem = StockItem::factory()->create([
        'code' => 'FG-ALMOND-01',
        'name' => 'Almond Bead Bag',
        'item_type' => StockItemType::FinishedProduct,
        'unit' => 'pcs',
    ]);

    $this->product = Product::factory()->create([
        'name' => 'Almond Bead Bag',
        'slug' => 'almond-bead-bag',
        'status' => ProductStatus::Draft,
        'base_price' => 5000,
    ]);

    $this->variant = ProductVariant::factory()->create([
        'product_id' => $this->product->id,
        'stock_item_id' => $this->stockItem->id,
        'sku' => 'BAG-ALM-01',
        'variant_name' => 'Pearl White',
        'price' => 5000,
    ]);

    $this->inventory = app(InventoryService::class);
    $this->orders = app(OrderService::class);
});

test('ORD-01: confirming an order with sufficient stock reserves stock and reduces availability', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->stockItem, $this->finishedStore, 10);

    $customer = Customer::factory()->create(['name' => 'Wanjiku Kamau']);
    $order = $this->orders->createOrder(
        lines: [['product_variant_id' => $this->variant->id, 'quantity' => 3]],
        customer: $customer,
        source: OrderSource::WhatsApp,
        stockLocation: $this->finishedStore,
        deliveryFee: 300
    );

    expect((float) $order->subtotal)->toBe(15000.0);
    expect((float) $order->total)->toBe(15300.0);

    $confirmed = $this->orders->confirm($order);

    expect($confirmed->status)->toBe(OrderStatus::Confirmed);
    expect($confirmed->hasActiveReservation())->toBeTrue();
    expect($this->inventory->availableQuantity($this->stockItem, $this->finishedStore))->toBe(7.0);
    expect($this->inventory->reconcile())->toBeEmpty();
});

test('ORD-02: confirming an order above available stock is blocked with no oversell or partial reservation', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->stockItem, $this->finishedStore, 2);

    $order = $this->orders->createOrder(
        lines: [['product_variant_id' => $this->variant->id, 'quantity' => 5]],
        source: OrderSource::Direct,
        stockLocation: $this->finishedStore
    );

    expect(fn () => $this->orders->confirm($order))->toThrow(InsufficientStockException::class);

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
    expect($order->fresh()->hasActiveReservation())->toBeFalse();
    expect($this->inventory->availableQuantity($this->stockItem, $this->finishedStore))->toBe(2.0);
    expect($this->inventory->reconcile())->toBeEmpty();
});

test('ORD-03: cancelling a confirmed order releases reservation once and records history with reason', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->stockItem, $this->finishedStore, 8);

    $order = $this->orders->createOrder(
        lines: [['product_variant_id' => $this->variant->id, 'quantity' => 4]],
        source: OrderSource::Direct,
        stockLocation: $this->finishedStore
    );

    $this->orders->confirm($order);
    expect($this->inventory->availableQuantity($this->stockItem, $this->finishedStore))->toBe(4.0);

    // Cancellation without reason is rejected
    expect(fn () => $this->orders->cancel($order, ''))->toThrow(OrderException::class);

    $cancelled = $this->orders->cancel($order, 'Customer requested cancellation');
    expect($cancelled->status)->toBe(OrderStatus::Cancelled);
    expect($cancelled->hasActiveReservation())->toBeFalse();
    expect($this->inventory->availableQuantity($this->stockItem, $this->finishedStore))->toBe(8.0);
    expect($cancelled->statusHistory()->where('to_status', 'cancelled')->exists())->toBeTrue();

    // Second cancel attempt is blocked (reservation released once only)
    expect(fn () => $this->orders->cancel($cancelled, 'Duplicate cancel'))->toThrow(OrderException::class);
    expect($this->inventory->reconcile())->toBeEmpty();
});

test('dispatching a confirmed order converts reservation into a sale and preserves order item snapshots', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->stockItem, $this->finishedStore, 5);

    $order = $this->orders->createOrder(
        lines: [['product_variant_id' => $this->variant->id, 'quantity' => 2]],
        source: OrderSource::Popup,
        stockLocation: $this->finishedStore
    );

    $this->orders->confirm($order);
    $this->orders->updateStatus($order, OrderStatus::Dispatched, 'Sent via courier');

    expect($this->inventory->availableQuantity($this->stockItem, $this->finishedStore))->toBe(3.0);
    expect((float) $this->inventory->balanceFor($this->stockItem, $this->finishedStore)->quantity_reserved)->toBe(0.0);
    expect($this->inventory->reconcile())->toBeEmpty();

    // Changing catalogue price/SKU afterwards does not alter order item snapshots
    $this->variant->update(['price' => 6500, 'sku' => 'BAG-ALM-NEW']);
    $item = $order->fresh('items')->items->first();
    expect((float) $item->unit_price)->toBe(5000.0);
    expect($item->sku_snapshot)->toBe('BAG-ALM-01');

    // Recording payment updates paid/balance figures
    $this->orders->recordPayment($order, 10000, 'mpesa', 'MPESA123', OrderPaymentStatus::Confirmed);
    expect($order->fresh()->totalPaid())->toBe(10000.0);
    expect($order->fresh()->balanceDue())->toBe(0.0);
});

test('CMS-02: product appears on public shop only when published and meets availability rules', function (): void {
    // Draft product is not visible publicly
    $this->get('/shop')->assertOk()->assertDontSee('Almond Bead Bag');
    $this->get('/shop/almond-bead-bag')->assertNotFound();

    // Publish as Founder, but linked stock item has 0 stock -> still not available publicly
    $this->actingAs($this->founder)
        ->post("/admin/catalogue/products/{$this->product->id}/publish")
        ->assertRedirect("/admin/catalogue/products/{$this->product->id}");

    $this->get('/shop')->assertOk()->assertDontSee('Almond Bead Bag');
    $this->get('/shop/almond-bead-bag')->assertNotFound();

    // Receive finished stock -> product is now visible on /shop and /shop/almond-bead-bag
    $this->inventory->receive($this->stockItem, $this->finishedStore, 4);

    $this->get('/shop')->assertOk()->assertSee('Almond Bead Bag');
    $this->get('/shop/almond-bead-bag')
        ->assertOk()
        ->assertSee('Almond Bead Bag')
        ->assertSee('BAG-ALM-01');
});

test('HTTP order flow works through admin portal', function (): void {
    $this->actingAs($this->opsManager);
    $this->inventory->receive($this->stockItem, $this->finishedStore, 6);

    $this->post('/admin/sales/orders', [
        'source' => OrderSource::WhatsApp->value,
        'product_variant_id' => $this->variant->id,
        'quantity' => 2,
        'stock_location_id' => $this->finishedStore->id,
    ])->assertRedirect();

    $order = Order::query()->latest('id')->firstOrFail();

    $this->post("/admin/sales/orders/{$order->id}/confirm")
        ->assertRedirect("/admin/sales/orders/{$order->id}");

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed);
    expect($this->inventory->availableQuantity($this->stockItem, $this->finishedStore))->toBe(4.0);
});
