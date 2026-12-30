<?php

use App\Enums\ArtisanPaymentStatus;
use App\Enums\ArtisanStage;
use App\Enums\CostComponentType;
use App\Enums\RateBasis;
use App\Enums\StockItemType;
use App\Models\Artisan;
use App\Models\ArtisanPayment;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockItem;
use App\Models\User;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use App\Services\Production\ProductionService;
use Database\Seeders\ExpenseCategorySeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StockLocationSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        ReferenceDataSeeder::class,
        StockLocationSeeder::class,
        ExpenseCategorySeeder::class,
    ]);

    $this->founder = User::factory()->create();
    $this->founder->roles()->attach(Role::query()->where('slug', Role::FOUNDER)->firstOrFail());

    $this->opsManager = User::factory()->create();
    $this->opsManager->roles()->attach(Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail());

    $this->artisan = Artisan::factory()->create(['stage' => ArtisanStage::Supplier]);
    $this->finishedItem = StockItem::factory()->create([
        'code' => 'FG-LALEYO-01',
        'name' => 'Laleyo Bead Bag',
        'item_type' => StockItemType::FinishedProduct,
    ]);

    $this->production = app(ProductionService::class);
    $this->payments = app(PaymentService::class);
});

test('PAY-01: artisan payable is calculated from accepted quantity x agreed rate and prevents duplicate inclusion of an inspection', function (): void {
    $this->actingAs($this->opsManager);
    $order = $this->production->createOrder('PO-PAY-01', $this->finishedItem, 10);
    $assignment = $this->production->assignArtisan($order, $this->artisan, 10, 850.50, 'KES', RateBasis::PerPiece);

    // 6 accepted, 2 rejected (rejected units must NOT be paid)
    $inspection = $this->production->recordInspection($assignment, 8, 6, 2, 0, '2 beads cracked');

    $payment = $this->payments->preparePayment($this->artisan, [$inspection->id], 'Batch 1');

    expect((float) $payment->amount)->toBe(5103.0); // 6 * 850.50
    expect($payment->currency)->toBe('KES');
    expect($payment->status)->toBe(ArtisanPaymentStatus::Prepared);
    expect($payment->lines)->toHaveCount(1);

    // Including the same inspection in another payment must fail
    expect(fn () => $this->payments->preparePayment($this->artisan, [$inspection->id]))
        ->toThrow(PaymentException::class);
});

test('PAY-02 & AUTH-02: operations manager cannot approve payment and Founder cannot approve twice', function (): void {
    $this->actingAs($this->opsManager);
    $order = $this->production->createOrder('PO-PAY-02', $this->finishedItem, 5);
    $assignment = $this->production->assignArtisan($order, $this->artisan, 5, 1000, 'KES', RateBasis::PerPiece);
    $inspection = $this->production->recordInspection($assignment, 5, 5, 0, 0);

    $payment = $this->payments->preparePayment($this->artisan, [$inspection->id]);
    $this->payments->submitForApproval($payment);

    // Operations Manager attempting approval via HTTP is blocked (403) and logged
    $this->actingAs($this->opsManager)
        ->post("/admin/finance/payments/{$payment->id}/approve")
        ->assertForbidden();

    expect($payment->fresh()->status)->toBe(ArtisanPaymentStatus::Submitted);
    expect(AuditLog::query()->where('action', 'auth.denied')->where('actor_id', $this->opsManager->id)->exists())->toBeTrue();

    // Founder approves once
    $this->actingAs($this->founder)
        ->post("/admin/finance/payments/{$payment->id}/approve")
        ->assertRedirect("/admin/finance/payments/{$payment->id}");

    expect($payment->fresh()->status)->toBe(ArtisanPaymentStatus::Approved);
    expect($payment->fresh()->approved_by)->toBe($this->founder->id);

    // Second approval attempt is blocked (PAY-02)
    expect(fn () => $this->payments->approve($payment->fresh(), $this->founder))
        ->toThrow(PaymentException::class);

    // Founder marks payment released via M-Pesa
    $this->actingAs($this->founder)
        ->post("/admin/finance/payments/{$payment->id}/mark-paid", [
            'channel' => 'mpesa',
            'reference' => 'MPESA-QWE987',
        ])
        ->assertRedirect("/admin/finance/payments/{$payment->id}");

    $paid = $payment->fresh();
    expect($paid->status)->toBe(ArtisanPaymentStatus::Paid);
    expect($paid->reference)->toBe('MPESA-QWE987');
    expect($paid->paid_at)->not->toBeNull();
});

test('rejecting a submitted payment requires reason and frees inspection for re-preparation', function (): void {
    $this->actingAs($this->opsManager);
    $order = $this->production->createOrder('PO-PAY-03', $this->finishedItem, 4);
    $assignment = $this->production->assignArtisan($order, $this->artisan, 4, 900, 'KES');
    $inspection = $this->production->recordInspection($assignment, 4, 4, 0, 0);

    $payment = $this->payments->preparePayment($this->artisan, [$inspection->id]);
    $this->payments->reject($payment, 'Rate verification needed', $this->founder);

    expect($payment->fresh()->status)->toBe(ArtisanPaymentStatus::Rejected);
    expect($this->payments->unpaidAcceptedInspections($this->artisan)->pluck('id')->all())->toContain($inspection->id);
});

test('expenses separate enterprise and restricted funds, store receipts privately, and product costing calculates margin', function (): void {
    Storage::fake('private');

    $category = ExpenseCategory::query()->firstOrFail();
    $receipt = UploadedFile::fake()->create('receipt.pdf', 80, 'application/pdf');

    // Operations Manager cannot view/manage Founder-level expenses
    $this->actingAs($this->opsManager)
        ->get('/admin/finance/expenses')
        ->assertForbidden();

    // Founder records a restricted project expense with a private receipt
    $this->actingAs($this->founder)
        ->post('/admin/finance/expenses', [
            'category_id' => $category->id,
            'description' => 'Beadwork starter kits for Turkana cohort',
            'amount' => 14500,
            'currency' => 'KES',
            'incurred_on' => '2026-03-10',
            'is_restricted_project' => '1',
            'receipt' => $receipt,
        ])
        ->assertRedirect('/admin/finance/expenses');

    $expense = Expense::query()->latest('id')->firstOrFail();
    expect($expense->is_restricted_project)->toBeTrue();
    Storage::disk('private')->assertExists($expense->receipt_path);

    // Unauthenticated visitor cannot download private receipt
    auth()->logout();
    $this->get("/admin/finance/expenses/{$expense->id}/receipt")->assertRedirect('/admin/login');

    // Founder can download receipt and add product cost components
    $this->actingAs($this->founder)
        ->get("/admin/finance/expenses/{$expense->id}/receipt")
        ->assertOk();

    $product = Product::factory()->create(['name' => 'Chepkite Bead Bag', 'base_price' => 2500]);
    $this->actingAs($this->founder)
        ->post("/admin/finance/products/{$product->id}/cost-components", [
            'component_type' => CostComponentType::Material->value,
            'description' => 'Pearl beads & fishing line',
            'quantity' => 2,
            'unit_cost' => 350,
            'currency' => 'KES',
        ])
        ->assertRedirect('/admin/finance/summary');

    expect($product->fresh()->totalUnitCost())->toBe(700.0);

    $this->actingAs($this->founder)
        ->get('/admin/finance/summary')
        ->assertOk()
        ->assertSee('Chepkite Bead Bag')
        ->assertSee('1,800.00');
});
