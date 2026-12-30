<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RateBasis;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductionAssignmentRequest;
use App\Http\Requests\Admin\StoreQualityInspectionRequest;
use App\Models\Artisan;
use App\Models\MaterialIssue;
use App\Models\ProductionAssignment;
use App\Models\ProductionOrder;
use App\Models\QualityInspection;
use App\Models\StockItem;
use App\Models\StockLocation;
use App\Services\Inventory\InventoryException;
use App\Services\Production\ProductionException;
use App\Services\Production\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductionAssignmentController extends Controller
{
    public function __construct(private readonly ProductionService $production)
    {
    }

    public function store(StoreProductionAssignmentRequest $request, ProductionOrder $order): RedirectResponse
    {
        $data = $request->validated();
        $artisan = Artisan::query()->findOrFail($data['artisan_id']);

        try {
            $this->production->assignArtisan(
                order: $order,
                artisan: $artisan,
                assignedQuantity: $data['assigned_quantity'],
                agreedRate: $data['agreed_rate'],
                currency: $data['currency'],
                rateBasis: RateBasis::from($data['rate_basis']),
                notes: $data['notes'] ?? null
            );
        } catch (ProductionException $e) {
            return back()->withInput()->withErrors(['artisan_id' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.production.orders.show', $order)
            ->with('status', "Artisan {$artisan->artisan_no} assigned to {$order->order_no}.");
    }

    public function issueMaterial(Request $request, ProductionAssignment $assignment): RedirectResponse
    {
        $data = $request->validate([
            'stock_item_id' => ['required', 'integer', 'exists:stock_items,id'],
            'stock_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $material = StockItem::query()->findOrFail($data['stock_item_id']);
        $location = StockLocation::query()->findOrFail($data['stock_location_id']);

        try {
            $this->production->issueMaterial($assignment, $material, $location, $data['quantity'], $data['notes'] ?? null);
        } catch (ProductionException|InventoryException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.production.orders.show', $assignment->production_order_id)
            ->with('status', "Issued {$data['quantity']} {$material->unit} of {$material->code}.");
    }

    public function reconcileMaterial(Request $request, MaterialIssue $materialIssue): RedirectResponse
    {
        $data = $request->validate([
            'return_increment' => ['nullable', 'numeric', 'min:0'],
            'consumed_quantity' => ['required', 'numeric', 'min:0'],
            'wasted_quantity' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->production->reconcileMaterial(
                $materialIssue,
                $data['return_increment'] ?? 0,
                $data['consumed_quantity'],
                $data['wasted_quantity'],
                $data['notes'] ?? null
            );
        } catch (ProductionException|InventoryException $e) {
            return back()->withInput()->withErrors(['consumed_quantity' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.production.orders.show', $materialIssue->assignment->production_order_id)
            ->with('status', 'Material usage reconciled.');
    }

    public function storeInspection(StoreQualityInspectionRequest $request, ProductionAssignment $assignment): RedirectResponse
    {
        $data = $request->validated();

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $evidencePath = $request->file('evidence')->store('quality-inspections', 'private');
        }

        try {
            $this->production->recordInspection(
                assignment: $assignment,
                submittedQuantity: $data['submitted_quantity'],
                acceptedQuantity: $data['accepted_quantity'],
                rejectedQuantity: $data['rejected_quantity'],
                reworkQuantity: $data['rework_quantity'] ?? 0,
                notes: $data['notes'] ?? null,
                evidencePath: $evidencePath
            );
        } catch (ProductionException $e) {
            return back()->withInput()->withErrors(['submitted_quantity' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.production.orders.show', $assignment->production_order_id)
            ->with('status', 'Quality inspection recorded.');
    }

    public function receiveAccepted(Request $request, QualityInspection $inspection): RedirectResponse
    {
        $data = $request->validate([
            'stock_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $location = StockLocation::query()->findOrFail($data['stock_location_id']);

        try {
            $this->production->receiveAcceptedOutput($inspection, $location, $data['notes'] ?? null);
        } catch (ProductionException|InventoryException $e) {
            return back()->withErrors(['inspection' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.production.orders.show', $inspection->assignment->production_order_id)
            ->with('status', 'Accepted production units received into finished-goods stock.');
    }
}
