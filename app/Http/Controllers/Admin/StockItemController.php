<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockItemType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStockItemRequest;
use App\Models\StockItem;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockItemController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'item_type', 'low_stock', 'status']);

        $items = StockItem::query()
            ->withStockTotals()
            ->when($filters['search'] ?? null, function ($q, string $search): void {
                $q->where(fn ($inner) => $inner->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
            })
            ->when($filters['item_type'] ?? null, fn ($q, $type) => $q->where('item_type', $type))
            ->when(($filters['status'] ?? '') === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when(! empty($filters['low_stock']), fn ($q) => $q->lowStock())
            ->orderBy('code')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.inventory.items.index', [
            'items' => $items,
            'filters' => $filters,
            'itemTypes' => StockItemType::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.items.create', [
            'itemTypes' => StockItemType::cases(),
            'currencies' => config('msems.supported_currencies'),
        ]);
    }

    public function store(StoreStockItemRequest $request): RedirectResponse
    {
        $item = StockItem::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
            'created_by' => $request->user()->id,
        ]);

        $this->auditService->record('stock_item.created', $item, after: [
            'code' => $item->code,
            'item_type' => $item->item_type->value,
            'unit' => $item->unit,
        ]);

        return redirect()
            ->route('admin.inventory.items.show', $item)
            ->with('status', "Stock item {$item->code} created.");
    }

    public function show(StockItem $item): View
    {
        $balances = $item->balances()->with('location')->get()->sortBy(fn ($b) => $b->location->name);

        $movements = $item->movements()
            ->with(['location', 'creator'])
            ->orderByDesc('id')
            ->paginate(25);

        $onHand = round((float) $balances->sum(fn ($b) => (float) $b->quantity_on_hand), 3);
        $reserved = round((float) $balances->sum(fn ($b) => (float) $b->quantity_reserved), 3);

        return view('admin.inventory.items.show', [
            'item' => $item,
            'balances' => $balances,
            'movements' => $movements,
            'onHand' => $onHand,
            'reserved' => $reserved,
            'isLow' => $item->isLowStock($onHand),
        ]);
    }

    public function edit(StockItem $item): View
    {
        return view('admin.inventory.items.edit', [
            'item' => $item,
            'itemTypes' => StockItemType::cases(),
            'currencies' => config('msems.supported_currencies'),
        ]);
    }

    public function update(StoreStockItemRequest $request, StockItem $item): RedirectResponse
    {
        $before = $item->only(['code', 'name', 'unit', 'minimum_level', 'standard_cost', 'is_active']);

        $item->update([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditService->record(
            'stock_item.updated',
            $item,
            before: $before,
            after: $item->only(['code', 'name', 'unit', 'minimum_level', 'standard_cost', 'is_active'])
        );

        return redirect()
            ->route('admin.inventory.items.show', $item)
            ->with('status', "Stock item {$item->code} updated.");
    }
}
