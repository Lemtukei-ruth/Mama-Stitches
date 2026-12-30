<?php

use App\Http\Controllers\Admin\ArtisanController;
use App\Http\Controllers\Admin\ArtisanPaymentController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CmsPageController;
use App\Http\Controllers\Admin\CmsPostController;
use App\Http\Controllers\Admin\ContactEnquiryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\FinanceSummaryController;
use App\Http\Controllers\Admin\FundedProjectController;
use App\Http\Controllers\Admin\FundingController;
use App\Http\Controllers\Admin\InventoryReportController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductionAssignmentController;
use App\Http\Controllers\Admin\ProductionOrderController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\StockItemController;
use App\Http\Controllers\Admin\StockLocationController;
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\TrainingProgrammeController;
use App\Http\Controllers\Admin\TrainingReportController;
use App\Http\Controllers\Admin\TrainingSessionController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // Phase 2: Artisans & Skills
    Route::prefix('artisans')->name('artisans.')->group(function (): void {
        Route::get('/', [ArtisanController::class, 'index'])
            ->middleware('permission:artisans.view')
            ->name('index');
        Route::get('/create', [ArtisanController::class, 'create'])
            ->middleware('permission:artisans.manage')
            ->name('create');
        Route::post('/', [ArtisanController::class, 'store'])
            ->middleware('permission:artisans.manage')
            ->name('store');
        Route::get('/{artisan}', [ArtisanController::class, 'show'])
            ->middleware('permission:artisans.view')
            ->name('show');
        Route::get('/{artisan}/edit', [ArtisanController::class, 'edit'])
            ->middleware('permission:artisans.manage')
            ->name('edit');
        Route::put('/{artisan}', [ArtisanController::class, 'update'])
            ->middleware('permission:artisans.manage')
            ->name('update');
        Route::patch('/{artisan}/stage', [ArtisanController::class, 'updateStage'])
            ->middleware('permission:artisans.manage')
            ->name('stage.update');
        Route::post('/{artisan}/skills', [ArtisanController::class, 'storeSkill'])
            ->middleware('permission:artisans.manage')
            ->name('skills.store');
        Route::delete('/{artisan}/skills/{skill}', [ArtisanController::class, 'destroySkill'])
            ->middleware('permission:artisans.manage')
            ->name('skills.destroy');
        Route::post('/{artisan}/publish-public', [ArtisanController::class, 'publishPublic'])
            ->middleware('permission:artisans.publish')
            ->name('publish-public');
        Route::post('/{artisan}/unpublish-public', [ArtisanController::class, 'unpublishPublic'])
            ->middleware('permission:artisans.publish')
            ->name('unpublish-public');
    });

    Route::prefix('skills')->name('skills.')->group(function (): void {
        Route::get('/', [SkillController::class, 'index'])
            ->middleware('permission:artisans.view')
            ->name('index');
        Route::post('/', [SkillController::class, 'store'])
            ->middleware('permission:artisans.manage')
            ->name('store');
        Route::put('/{skill}', [SkillController::class, 'update'])
            ->middleware('permission:artisans.manage')
            ->name('update');
    });

    // Phase 2: Training Management
    Route::prefix('training')->name('training.')->group(function (): void {
        Route::get('/programmes', [TrainingProgrammeController::class, 'index'])
            ->middleware('permission:training.view')
            ->name('programmes.index');
        Route::get('/programmes/create', [TrainingProgrammeController::class, 'create'])
            ->middleware('permission:training.manage')
            ->name('programmes.create');
        Route::post('/programmes', [TrainingProgrammeController::class, 'store'])
            ->middleware('permission:training.manage')
            ->name('programmes.store');
        Route::get('/programmes/{programme}', [TrainingProgrammeController::class, 'show'])
            ->middleware('permission:training.view')
            ->name('programmes.show');
        Route::get('/programmes/{programme}/edit', [TrainingProgrammeController::class, 'edit'])
            ->middleware('permission:training.manage')
            ->name('programmes.edit');
        Route::put('/programmes/{programme}', [TrainingProgrammeController::class, 'update'])
            ->middleware('permission:training.manage')
            ->name('programmes.update');

        Route::post('/programmes/{programme}/sessions', [TrainingSessionController::class, 'store'])
            ->middleware('permission:training.manage')
            ->name('sessions.store');
        Route::get('/sessions/{session}', [TrainingSessionController::class, 'show'])
            ->middleware('permission:training.view')
            ->name('sessions.show');
        Route::post('/sessions/{session}/participants', [TrainingSessionController::class, 'addParticipant'])
            ->middleware('permission:training.manage')
            ->name('sessions.participants.store');
        Route::patch('/participants/{participant}', [TrainingSessionController::class, 'updateParticipant'])
            ->middleware('permission:training.manage')
            ->name('participants.update');
        Route::post('/participants/{participant}/assessments', [TrainingSessionController::class, 'storeAssessment'])
            ->middleware('permission:training.manage')
            ->name('participants.assessments.store');
        Route::get('/assessments/{assessment}/evidence', [TrainingSessionController::class, 'downloadEvidence'])
            ->middleware('permission:training.view')
            ->name('assessments.evidence');

        Route::get('/report', [TrainingReportController::class, 'index'])
            ->middleware('permission:reports.operational')
            ->name('report');
    });

    // Phase 3: Inventory Management
    Route::prefix('inventory')->name('inventory.')->group(function (): void {
        Route::get('/items', [StockItemController::class, 'index'])
            ->middleware('permission:inventory.view')
            ->name('items.index');
        Route::get('/items/create', [StockItemController::class, 'create'])
            ->middleware('permission:inventory.manage')
            ->name('items.create');
        Route::post('/items', [StockItemController::class, 'store'])
            ->middleware('permission:inventory.manage')
            ->name('items.store');
        Route::get('/items/{item}', [StockItemController::class, 'show'])
            ->middleware('permission:inventory.view')
            ->name('items.show');
        Route::get('/items/{item}/edit', [StockItemController::class, 'edit'])
            ->middleware('permission:inventory.manage')
            ->name('items.edit');
        Route::put('/items/{item}', [StockItemController::class, 'update'])
            ->middleware('permission:inventory.manage')
            ->name('items.update');

        Route::get('/locations', [StockLocationController::class, 'index'])
            ->middleware('permission:inventory.view')
            ->name('locations.index');
        Route::post('/locations', [StockLocationController::class, 'store'])
            ->middleware('permission:inventory.manage')
            ->name('locations.store');
        Route::patch('/locations/{location}/toggle-active', [StockLocationController::class, 'toggleActive'])
            ->middleware('permission:inventory.manage')
            ->name('locations.toggle-active');

        Route::get('/movements', [StockMovementController::class, 'index'])
            ->middleware('permission:inventory.view')
            ->name('movements.index');
        Route::get('/movements/create', [StockMovementController::class, 'create'])
            ->middleware('permission:inventory.manage')
            ->name('movements.create');
        // Fine-grained authorisation (inventory.manage vs inventory.adjust) is enforced in StoreStockMovementRequest.
        Route::post('/movements', [StockMovementController::class, 'store'])
            ->middleware('permission:inventory.view')
            ->name('movements.store');

        Route::get('/reports', [InventoryReportController::class, 'index'])
            ->middleware('permission:inventory.view')
            ->name('reports.index');
    });

    // Phase 4: Production & Quality Control
    Route::prefix('production')->name('production.')->group(function (): void {
        Route::get('/orders', [ProductionOrderController::class, 'index'])
            ->middleware('permission:production.view')
            ->name('orders.index');
        Route::get('/orders/create', [ProductionOrderController::class, 'create'])
            ->middleware('permission:production.manage')
            ->name('orders.create');
        Route::post('/orders', [ProductionOrderController::class, 'store'])
            ->middleware('permission:production.manage')
            ->name('orders.store');
        Route::get('/orders/{order}', [ProductionOrderController::class, 'show'])
            ->middleware('permission:production.view')
            ->name('orders.show');

        Route::post('/orders/{order}/assignments', [ProductionAssignmentController::class, 'store'])
            ->middleware('permission:production.manage')
            ->name('assignments.store');
        Route::post('/assignments/{assignment}/materials', [ProductionAssignmentController::class, 'issueMaterial'])
            ->middleware('permission:production.manage')
            ->name('assignments.materials.store');
        Route::patch('/material-issues/{materialIssue}/reconcile', [ProductionAssignmentController::class, 'reconcileMaterial'])
            ->middleware('permission:production.manage')
            ->name('material-issues.reconcile');
        Route::post('/assignments/{assignment}/inspections', [ProductionAssignmentController::class, 'storeInspection'])
            ->middleware('permission:production.manage')
            ->name('assignments.inspections.store');
        Route::post('/inspections/{inspection}/receive', [ProductionAssignmentController::class, 'receiveAccepted'])
            ->middleware('permission:production.manage')
            ->name('inspections.receive');
    });

    // Phase 5: Product Catalogue & Sales/Orders
    Route::prefix('catalogue')->name('catalogue.')->group(function (): void {
        Route::get('/products', [ProductController::class, 'index'])
            ->middleware('permission:catalogue.view')
            ->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])
            ->middleware('permission:catalogue.manage')
            ->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])
            ->middleware('permission:catalogue.manage')
            ->name('products.store');
        Route::get('/products/{product}', [ProductController::class, 'show'])
            ->middleware('permission:catalogue.view')
            ->name('products.show');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
            ->middleware('permission:catalogue.manage')
            ->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])
            ->middleware('permission:catalogue.manage')
            ->name('products.update');
        Route::post('/products/{product}/publish', [ProductController::class, 'publish'])
            ->middleware('permission:catalogue.publish')
            ->name('products.publish');
        Route::post('/products/{product}/unpublish', [ProductController::class, 'unpublish'])
            ->middleware('permission:catalogue.publish')
            ->name('products.unpublish');
        Route::post('/products/{product}/variants', [ProductController::class, 'storeVariant'])
            ->middleware('permission:catalogue.manage')
            ->name('products.variants.store');
    });

    Route::prefix('sales')->name('sales.')->group(function (): void {
        Route::get('/customers', [CustomerController::class, 'index'])
            ->middleware('permission:orders.view')
            ->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])
            ->middleware('permission:orders.manage')
            ->name('customers.store');

        Route::get('/orders', [OrderController::class, 'index'])
            ->middleware('permission:orders.view')
            ->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])
            ->middleware('permission:orders.manage')
            ->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])
            ->middleware('permission:orders.manage')
            ->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->middleware('permission:orders.view')
            ->name('orders.show');
        Route::post('/orders/{order}/confirm', [OrderController::class, 'confirm'])
            ->middleware('permission:orders.manage')
            ->name('orders.confirm');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
            ->middleware('permission:orders.manage')
            ->name('orders.status');
        Route::post('/orders/{order}/payments', [OrderController::class, 'storePayment'])
            ->middleware('permission:orders.manage')
            ->name('orders.payments.store');
    });

    // Phase 6: Finance & Artisan Payments
    Route::prefix('finance')->name('finance.')->group(function (): void {
        Route::get('/payments', [ArtisanPaymentController::class, 'index'])
            ->middleware('permission:payments.prepare')
            ->name('payments.index');
        Route::get('/payments/create', [ArtisanPaymentController::class, 'create'])
            ->middleware('permission:payments.prepare')
            ->name('payments.create');
        Route::post('/payments', [ArtisanPaymentController::class, 'store'])
            ->middleware('permission:payments.prepare')
            ->name('payments.store');
        Route::get('/payments/{payment}', [ArtisanPaymentController::class, 'show'])
            ->middleware('permission:payments.prepare')
            ->name('payments.show');
        Route::post('/payments/{payment}/submit', [ArtisanPaymentController::class, 'submit'])
            ->middleware('permission:payments.prepare')
            ->name('payments.submit');

        // Founder-only approval, release & rejection (AUTH-02 / PAY-02)
        Route::post('/payments/{payment}/approve', [ArtisanPaymentController::class, 'approve'])
            ->middleware('permission:payments.approve')
            ->name('payments.approve');
        Route::post('/payments/{payment}/mark-paid', [ArtisanPaymentController::class, 'markPaid'])
            ->middleware('permission:payments.approve')
            ->name('payments.mark-paid');
        Route::post('/payments/{payment}/reject', [ArtisanPaymentController::class, 'reject'])
            ->middleware('permission:payments.approve')
            ->name('payments.reject');

        Route::get('/expenses', [ExpenseController::class, 'index'])
            ->middleware('permission:finance.view')
            ->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])
            ->middleware('permission:finance.manage')
            ->name('expenses.store');
        Route::get('/expenses/{expense}/receipt', [ExpenseController::class, 'downloadReceipt'])
            ->middleware('permission:finance.view')
            ->name('expenses.receipt');

        Route::get('/summary', [FinanceSummaryController::class, 'index'])
            ->middleware('permission:finance.view')
            ->name('summary');
        Route::post('/products/{product}/cost-components', [FinanceSummaryController::class, 'storeCostComponent'])
            ->middleware('permission:finance.manage')
            ->name('cost-components.store');
    });

    // Phase 7: Partnerships & Funding
    Route::prefix('partnerships')->name('partnerships.')->group(function (): void {
        Route::get('/partners', [PartnerController::class, 'index'])
            ->middleware('permission:partnerships.view')
            ->name('partners.index');
        Route::post('/partners', [PartnerController::class, 'store'])
            ->middleware('permission:partnerships.manage')
            ->name('partners.store');
        Route::get('/partners/{partner}', [PartnerController::class, 'show'])
            ->middleware('permission:partnerships.view')
            ->name('partners.show');
        Route::post('/partners/{partner}/contacts', [PartnerController::class, 'storeContact'])
            ->middleware('permission:partnerships.manage')
            ->name('partners.contacts.store');
        Route::post('/partners/{partner}/engagements', [PartnerController::class, 'storeEngagement'])
            ->middleware('permission:partnerships.manage')
            ->name('partners.engagements.store');
    });

    Route::prefix('funding')->name('funding.')->group(function (): void {
        Route::get('/opportunities', [FundingController::class, 'opportunities'])
            ->middleware('permission:partnerships.view')
            ->name('opportunities.index');
        Route::post('/opportunities', [FundingController::class, 'storeOpportunity'])
            ->middleware('permission:partnerships.manage')
            ->name('opportunities.store');

        Route::get('/applications', [FundingController::class, 'applications'])
            ->middleware('permission:partnerships.view')
            ->name('applications.index');
        Route::post('/applications', [FundingController::class, 'storeApplication'])
            ->middleware('permission:partnerships.manage')
            ->name('applications.store');
        Route::get('/applications/{application}', [FundingController::class, 'showApplication'])
            ->middleware('permission:partnerships.view')
            ->name('applications.show');
        Route::patch('/applications/{application}/status', [FundingController::class, 'updateApplicationStatus'])
            ->middleware('permission:partnerships.manage')
            ->name('applications.status');
        Route::post('/applications/{application}/documents', [FundingController::class, 'storeDocument'])
            ->middleware('permission:partnerships.manage')
            ->name('applications.documents.store');
        Route::post('/applications/{application}/budget-lines', [FundingController::class, 'storeBudgetLine'])
            ->middleware('permission:partnerships.manage')
            ->name('applications.budget-lines.store');
        Route::post('/applications/{application}/convert', [FundingController::class, 'convertToProject'])
            ->middleware('permission:partnerships.manage')
            ->name('applications.convert');

        // Private funding document download (FILE-01)
        Route::get('/documents/{document}', [FundingController::class, 'downloadDocument'])
            ->middleware('permission:documents.private.access')
            ->name('documents.download');

        Route::get('/projects', [FundedProjectController::class, 'index'])
            ->middleware('permission:partnerships.view')
            ->name('projects.index');
        Route::get('/projects/{project}', [FundedProjectController::class, 'show'])
            ->middleware('permission:partnerships.view')
            ->name('projects.show');
        Route::post('/projects/{project}/milestones', [FundedProjectController::class, 'storeMilestone'])
            ->middleware('permission:partnerships.manage')
            ->name('projects.milestones.store');
        Route::post('/projects/{project}/expenditures', [FundedProjectController::class, 'storeExpenditure'])
            ->middleware('permission:partnerships.manage')
            ->name('projects.expenditures.store');
    });

    // Phase 8: Website CMS & Contact Enquiries
    Route::prefix('cms')->name('cms.')->group(function (): void {
        Route::get('/pages', [CmsPageController::class, 'index'])
            ->middleware('permission:cms.manage')
            ->name('pages.index');
        Route::post('/pages', [CmsPageController::class, 'store'])
            ->middleware('permission:cms.manage')
            ->name('pages.store');
        Route::post('/pages/{page}/publish', [CmsPageController::class, 'publish'])
            ->middleware('permission:cms.publish')
            ->name('pages.publish');
        Route::post('/pages/{page}/unpublish', [CmsPageController::class, 'unpublish'])
            ->middleware('permission:cms.publish')
            ->name('pages.unpublish');

        Route::get('/posts', [CmsPostController::class, 'index'])
            ->middleware('permission:cms.manage')
            ->name('posts.index');
        Route::post('/posts', [CmsPostController::class, 'store'])
            ->middleware('permission:cms.manage')
            ->name('posts.store');
        Route::post('/posts/{post}/publish', [CmsPostController::class, 'publish'])
            ->middleware('permission:cms.publish')
            ->name('posts.publish');
        Route::post('/posts/{post}/unpublish', [CmsPostController::class, 'unpublish'])
            ->middleware('permission:cms.publish')
            ->name('posts.unpublish');

        Route::get('/enquiries', [ContactEnquiryController::class, 'index'])
            ->middleware('permission:cms.manage')
            ->name('enquiries.index');
        Route::patch('/enquiries/{enquiry}/status', [ContactEnquiryController::class, 'updateStatus'])
            ->middleware('permission:cms.manage')
            ->name('enquiries.status');
    });

    // Phase 1: Administration (Founder-only)
    Route::middleware('permission:users.manage')->prefix('users')->name('users.')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('toggle-active');
    });

    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware('permission:roles.manage')
        ->name('roles.index');

    Route::get('/settings', [SettingsController::class, 'edit'])
        ->middleware('permission:settings.manage')
        ->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])
        ->middleware('permission:settings.manage')
        ->name('settings.update');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit.view')
        ->name('audit-logs.index');
});
