<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockItem;
use App\Services\Inventory\InventoryService;
use Illuminate\View\View;

class InventoryReportController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function index(): View
    {
        $items = StockItem::query()
            ->withStockTotals()
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $lowStock = $items->filter(fn (StockItem $item) => $item->isLowStock($item->totalOnHand()))->values();

        $valuation = $items
            ->filter(fn (StockItem $item) => $item->standard_cost !== null && $item->totalOnHand() > 0)
            ->map(fn (StockItem $item) => [
                'item' => $item,
                'on_hand' => $item->totalOnHand(),
                'value' => round($item->totalOnHand() * (float) $item->standard_cost, 2),
            ])
            ->values();

        $valuationTotals = $valuation
            ->groupBy(fn (array $row) => $row['item']->currency)
            ->map(fn ($rows) => round($rows->sum('value'), 2));

        return view('admin.inventory.reports.index', [
            'lowStock' => $lowStock,
            'valuation' => $valuation,
            'valuationTotals' => $valuationTotals,
            'discrepancies' => $this->inventory->reconcile(),
        ]);
    }
}
