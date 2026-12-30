<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStockMovementRequest;
use App\Models\StockItem;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Services\Inventory\InventoryException;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['stock_item_id', 'stock_location_id', 'movement_type', 'date_from', 'date_to']);

        $movements = StockMovement::query()
            ->with(['item', 'location', 'creator'])
            ->filter($filters)
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.inventory.movements.index', [
            'movements' => $movements,
            'filters' => $filters,
            'items' => StockItem::query()->orderBy('code')->get(['id', 'code', 'name']),
            'locations' => StockLocation::query()->orderBy('name')->get(['id', 'name']),
            'movementTypes' => MovementType::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.inventory.movements.create', [
            'items' => StockItem::query()->where('is_active', true)->orderBy('code')->get(),
            'locations' => StockLocation::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedItemId' => $request->integer('stock_item_id') ?: null,
            'selectedOperation' => in_array($request->query('operation'), StoreStockMovementRequest::OPERATIONS, true)
                ? $request->query('operation')
                : 'receipt',
        ]);
    }

    public function store(StoreStockMovementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $item = StockItem::query()->findOrFail($data['stock_item_id']);
        $location = StockLocation::query()->findOrFail($data['stock_location_id']);
        $quantity = $data['quantity'];
        $reason = $data['reason'] ?? null;

        try {
            match ($data['operation']) {
                'receipt' => $this->inventory->receive($item, $location, $quantity, $data['unit_cost'] ?? null, $reason),
                'issue' => $this->inventory->issue($item, $location, $quantity, $reason),
                'return' => $this->inventory->returnToStock($item, $location, $quantity, $reason),
                'wastage' => $this->inventory->recordWastage($item, $location, $quantity, $reason),
                'adjustment' => $this->inventory->adjust($item, $location, $data['adjustment_direction'], $quantity, $reason),
                'transfer' => $this->inventory->transfer(
                    $item,
                    $location,
                    StockLocation::query()->findOrFail($data['destination_location_id']),
                    $quantity,
                    $reason
                ),
            };
        } catch (InventoryException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.inventory.items.show', $item)
            ->with('status', 'Stock movement posted successfully.');
    }
}
