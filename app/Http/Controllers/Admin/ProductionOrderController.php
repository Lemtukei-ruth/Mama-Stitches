<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtisanStatus;
use App\Enums\ProductionOrderStatus;
use App\Enums\RateBasis;
use App\Enums\StockItemType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductionOrderRequest;
use App\Models\Artisan;
use App\Models\ProductionOrder;
use App\Models\StockItem;
use App\Models\StockLocation;
use App\Services\Production\ProductionException;
use App\Services\Production\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionOrderController extends Controller
{
    public function __construct(private readonly ProductionService $production)
    {
    }

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status');

        $orders = ProductionOrder::query()
            ->with('finishedStockItem')
            ->withCount('assignments')
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.production.orders.index', [
            'orders' => $orders,
            'statuses' => ProductionOrderStatus::cases(),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): View
    {
        $finishedItems = StockItem::query()
            ->where('is_active', true)
            ->where('item_type', StockItemType::FinishedProduct->value)
            ->orderBy('code')
            ->get();

        return view('admin.production.orders.create', [
            'finishedItems' => $finishedItems,
            'suggestedOrderNo' => 'PO-'.now()->format('Ymd').'-'.str_pad((string) (ProductionOrder::query()->count() + 1), 3, '0', STR_PAD_LEFT),
        ]);
    }

    public function store(StoreProductionOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $item = StockItem::query()->findOrFail($data['finished_stock_item_id']);

        try {
            $order = $this->production->createOrder(
                orderNo: $data['order_no'],
                finishedStockItem: $item,
                targetQuantity: $data['target_quantity'],
                dueDate: $data['due_date'] ?? null,
                specifications: $data['specifications'] ?? null
            );
        } catch (ProductionException $e) {
            return back()->withInput()->withErrors(['finished_stock_item_id' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.production.orders.show', $order)
            ->with('status', "Production order {$order->order_no} created.");
    }

    public function show(ProductionOrder $order): View
    {
        $order->load([
            'finishedStockItem',
            'creator',
            'assignments.artisan',
            'assignments.materialIssues.stockItem',
            'assignments.materialIssues.location',
            'assignments.inspections.inspector',
        ]);

        return view('admin.production.orders.show', [
            'order' => $order,
            'artisans' => Artisan::query()->where('status', ArtisanStatus::Active->value)->orderBy('artisan_no')->get(),
            'materials' => StockItem::query()
                ->where('is_active', true)
                ->whereIn('item_type', [StockItemType::Material->value, StockItemType::Packaging->value])
                ->orderBy('code')
                ->get(),
            'locations' => StockLocation::query()->where('is_active', true)->orderBy('name')->get(),
            'rateBases' => RateBasis::cases(),
            'currencies' => config('msems.supported_currencies'),
        ]);
    }
}
