<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtisanPaymentStatus;
use App\Enums\CostComponentType;
use App\Enums\OrderPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\ArtisanPayment;
use App\Models\Expense;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\ProductCostComponent;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceSummaryController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $salesCollected = OrderPayment::query()
            ->where('status', OrderPaymentStatus::Confirmed->value)
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        $artisanPaid = ArtisanPayment::query()
            ->where('status', ArtisanPaymentStatus::Paid->value)
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        $artisanObligations = ArtisanPayment::query()
            ->whereIn('status', [ArtisanPaymentStatus::Prepared->value, ArtisanPaymentStatus::Submitted->value, ArtisanPaymentStatus::Approved->value])
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        $enterpriseExpenses = Expense::query()
            ->where('is_restricted_project', false)
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        $restrictedExpenses = Expense::query()
            ->where('is_restricted_project', true)
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        $products = Product::query()
            ->with('costComponents')
            ->orderBy('name')
            ->get();

        return view('admin.finance.summary', [
            'salesCollected' => $salesCollected,
            'artisanPaid' => $artisanPaid,
            'artisanObligations' => $artisanObligations,
            'enterpriseExpenses' => $enterpriseExpenses,
            'restrictedExpenses' => $restrictedExpenses,
            'products' => $products,
            'componentTypes' => CostComponentType::cases(),
            'currencies' => config('msems.supported_currencies'),
        ]);
    }

    public function storeCostComponent(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'component_type' => ['required', Rule::enum(CostComponentType::class)],
            'description' => ['required', 'string', 'max:200'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
        ]);

        $totalCost = round((float) $data['quantity'] * (float) $data['unit_cost'], 2);

        $component = ProductCostComponent::query()->create([
            'product_id' => $product->id,
            'component_type' => $data['component_type'],
            'description' => $data['description'],
            'quantity' => $data['quantity'],
            'unit_cost' => $data['unit_cost'],
            'total_cost' => $totalCost,
            'currency' => strtoupper($data['currency']),
        ]);

        $this->auditService->record('finance.cost_component_added', $component, after: [
            'product_id' => $product->id,
            'total_cost' => $totalCost,
            'currency' => $component->currency,
        ]);

        return redirect()
            ->route('admin.finance.summary')
            ->with('status', "Cost component added to {$product->name}.");
    }
}
