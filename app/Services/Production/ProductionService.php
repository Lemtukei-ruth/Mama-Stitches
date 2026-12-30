<?php

namespace App\Services\Production;

use App\Enums\ArtisanStatus;
use App\Enums\MovementType;
use App\Enums\ProductionAssignmentStatus;
use App\Enums\ProductionOrderStatus;
use App\Enums\QualityInspectionOutcome;
use App\Enums\RateBasis;
use App\Enums\StockItemType;
use App\Models\Artisan;
use App\Models\MaterialIssue;
use App\Models\ProductionAssignment;
use App\Models\ProductionOrder;
use App\Models\QualityInspection;
use App\Models\StockItem;
use App\Models\StockLocation;
use App\Services\AuditService;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    private const PRECISION = 3;

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditService $auditService
    ) {
    }

    public function createOrder(
        string $orderNo,
        StockItem $finishedStockItem,
        float|string $targetQuantity,
        ?string $dueDate = null,
        ?string $specifications = null
    ): ProductionOrder {
        if ($finishedStockItem->item_type !== StockItemType::FinishedProduct) {
            throw new ProductionException('Production orders must target a Finished Product stock item.');
        }

        if (! $finishedStockItem->is_active) {
            throw new ProductionException("Stock item {$finishedStockItem->code} is inactive.");
        }

        $qty = $this->positiveQty($targetQuantity, 'Target quantity');

        $order = ProductionOrder::query()->create([
            'order_no' => strtoupper(trim($orderNo)),
            'finished_stock_item_id' => $finishedStockItem->id,
            'target_quantity' => $qty,
            'due_date' => $dueDate,
            'specifications' => $specifications,
            'status' => ProductionOrderStatus::Draft,
            'created_by' => Auth::id(),
        ]);

        $this->auditService->record('production.order_created', $order, after: [
            'order_no' => $order->order_no,
            'stock_item_code' => $finishedStockItem->code,
            'target_quantity' => $qty,
        ]);

        return $order;
    }

    public function assignArtisan(
        ProductionOrder $order,
        Artisan $artisan,
        float|string $assignedQuantity,
        float|string $agreedRate,
        string $currency,
        RateBasis $rateBasis = RateBasis::PerPiece,
        ?string $notes = null
    ): ProductionAssignment {
        if (in_array($order->status, [ProductionOrderStatus::Completed, ProductionOrderStatus::Cancelled], true)) {
            throw new ProductionException('Cannot assign artisans to a completed or cancelled production order.');
        }

        if ($artisan->status !== ArtisanStatus::Active) {
            throw new ProductionException("Artisan {$artisan->artisan_no} is not active.");
        }

        $qty = $this->positiveQty($assignedQuantity, 'Assigned quantity');
        $rate = round((float) $agreedRate, 2);
        if ($rate < 0) {
            throw new ProductionException('Agreed rate cannot be negative.');
        }

        return DB::transaction(function () use ($order, $artisan, $qty, $rate, $currency, $rateBasis, $notes): ProductionAssignment {
            $assignment = ProductionAssignment::query()->create([
                'production_order_id' => $order->id,
                'artisan_id' => $artisan->id,
                'assigned_quantity' => $qty,
                'agreed_rate' => $rate,
                'currency' => strtoupper(trim($currency)),
                'rate_basis' => $rateBasis,
                'status' => ProductionAssignmentStatus::Assigned,
                'assigned_at' => now(),
                'notes' => $notes,
            ]);

            if ($order->status === ProductionOrderStatus::Draft) {
                $order->update(['status' => ProductionOrderStatus::Assigned]);
            }

            $this->auditService->record('production.artisan_assigned', $assignment, after: [
                'order_no' => $order->order_no,
                'artisan_no' => $artisan->artisan_no,
                'assigned_quantity' => $qty,
                'agreed_rate' => $rate,
                'currency' => $assignment->currency,
            ]);

            return $assignment;
        });
    }

    public function issueMaterial(
        ProductionAssignment $assignment,
        StockItem $material,
        StockLocation $fromLocation,
        float|string $quantity,
        ?string $notes = null
    ): MaterialIssue {
        if ($assignment->status === ProductionAssignmentStatus::Cancelled) {
            throw new ProductionException('Cannot issue materials to a cancelled assignment.');
        }

        if ($material->item_type === StockItemType::FinishedProduct) {
            throw new ProductionException('Only raw materials or packaging can be issued for production.');
        }

        $qty = $this->positiveQty($quantity, 'Issued quantity');

        return DB::transaction(function () use ($assignment, $material, $fromLocation, $qty, $notes): MaterialIssue {
            $movement = $this->inventory->issue(
                $material,
                $fromLocation,
                $qty,
                $notes ?: "Issued for production order {$assignment->order->order_no}",
                $assignment
            );

            $issue = MaterialIssue::query()->create([
                'production_assignment_id' => $assignment->id,
                'stock_item_id' => $material->id,
                'stock_location_id' => $fromLocation->id,
                'issued_quantity' => $qty,
                'issue_movement_id' => $movement->id,
                'notes' => $notes,
            ]);

            if ($assignment->status === ProductionAssignmentStatus::Assigned) {
                $assignment->update(['status' => ProductionAssignmentStatus::InProgress]);
            }

            if (in_array($assignment->order->status, [ProductionOrderStatus::Draft, ProductionOrderStatus::Assigned], true)) {
                $assignment->order->update(['status' => ProductionOrderStatus::InProgress]);
            }

            $this->auditService->record('production.material_issued', $issue, after: [
                'assignment_id' => $assignment->id,
                'item_code' => $material->code,
                'issued_quantity' => $qty,
                'movement_id' => $movement->id,
            ]);

            return $issue;
        });
    }

    public function reconcileMaterial(
        MaterialIssue $issue,
        float|string $returnIncrement,
        float|string $consumedTotal,
        float|string $wastedTotal,
        ?string $notes = null
    ): MaterialIssue {
        $returnAdd = round((float) $returnIncrement, self::PRECISION);
        $consumed = round((float) $consumedTotal, self::PRECISION);
        $wasted = round((float) $wastedTotal, self::PRECISION);

        if ($returnAdd < 0 || $consumed < 0 || $wasted < 0) {
            throw new ProductionException('Material reconciliation quantities cannot be negative.');
        }

        return DB::transaction(function () use ($issue, $returnAdd, $consumed, $wasted, $notes): MaterialIssue {
            /** @var MaterialIssue $locked */
            $locked = MaterialIssue::query()->lockForUpdate()->findOrFail($issue->id);

            $newReturned = round((float) $locked->returned_quantity + $returnAdd, self::PRECISION);
            $accounted = round($newReturned + $consumed + $wasted, self::PRECISION);

            if (round($accounted - (float) $locked->issued_quantity, self::PRECISION) > 0) {
                throw new ProductionException('Returned + consumed + wasted quantities cannot exceed issued quantity.');
            }

            $returnMovementId = $locked->return_movement_id;
            if ($returnAdd > 0) {
                $returnMovement = $this->inventory->returnToStock(
                    $locked->stockItem,
                    $locked->location,
                    $returnAdd,
                    $notes ?: "Unused material returned from assignment #{$locked->production_assignment_id}",
                    $locked->assignment
                );
                $returnMovementId = $returnMovement->id;
            }

            $locked->update([
                'returned_quantity' => $newReturned,
                'consumed_quantity' => $consumed,
                'wasted_quantity' => $wasted,
                'return_movement_id' => $returnMovementId,
                'notes' => $notes ?? $locked->notes,
            ]);

            $this->auditService->record('production.material_reconciled', $locked, after: [
                'returned_quantity' => $newReturned,
                'consumed_quantity' => $consumed,
                'wasted_quantity' => $wasted,
            ]);

            return $locked;
        });
    }

    public function recordInspection(
        ProductionAssignment $assignment,
        float|string $submittedQuantity,
        float|string $acceptedQuantity,
        float|string $rejectedQuantity,
        float|string $reworkQuantity = 0,
        ?string $notes = null,
        ?string $evidencePath = null
    ): QualityInspection {
        if ($assignment->status === ProductionAssignmentStatus::Cancelled) {
            throw new ProductionException('Cannot inspect a cancelled production assignment.');
        }

        $submitted = $this->positiveQty($submittedQuantity, 'Submitted quantity');
        $accepted = round((float) $acceptedQuantity, self::PRECISION);
        $rejected = round((float) $rejectedQuantity, self::PRECISION);
        $rework = round((float) $reworkQuantity, self::PRECISION);

        if ($accepted < 0 || $rejected < 0 || $rework < 0) {
            throw new ProductionException('Inspection quantities cannot be negative.');
        }

        $total = round($accepted + $rejected + $rework, self::PRECISION);
        if (abs($total - $submitted) > 0.0005) {
            throw new ProductionException(
                'Accepted, rejected and rework quantities must reconcile exactly to the submitted quantity.'
            );
        }

        $trimmedNotes = $notes !== null ? trim($notes) : null;
        if (($rejected > 0 || $rework > 0) && ($trimmedNotes === null || $trimmedNotes === '')) {
            throw new ProductionException('Inspection notes/reason are required when units are rejected or sent for rework.');
        }

        $outcome = match (true) {
            $accepted === $submitted => QualityInspectionOutcome::Accepted,
            $accepted > 0 => QualityInspectionOutcome::Partial,
            default => QualityInspectionOutcome::Rejected,
        };

        return DB::transaction(function () use (
            $assignment,
            $submitted,
            $accepted,
            $rejected,
            $rework,
            $outcome,
            $trimmedNotes,
            $evidencePath
        ): QualityInspection {
            $inspection = QualityInspection::query()->create([
                'production_assignment_id' => $assignment->id,
                'submitted_quantity' => $submitted,
                'accepted_quantity' => $accepted,
                'rejected_quantity' => $rejected,
                'rework_quantity' => $rework,
                'outcome' => $outcome,
                'inspected_by' => Auth::id(),
                'inspected_at' => now(),
                'notes' => $trimmedNotes,
                'evidence_path' => $evidencePath,
            ]);

            if ($assignment->status !== ProductionAssignmentStatus::Completed) {
                $assignment->update(['status' => ProductionAssignmentStatus::Submitted]);
            }

            $this->auditService->record('production.inspection_recorded', $inspection, after: [
                'assignment_id' => $assignment->id,
                'submitted_quantity' => $submitted,
                'accepted_quantity' => $accepted,
                'rejected_quantity' => $rejected,
                'rework_quantity' => $rework,
                'outcome' => $outcome->value,
            ]);

            return $inspection;
        });
    }

    /**
     * Receive ONLY accepted output into saleable finished-goods stock, once only (PROD-02 & PROD-03).
     */
    public function receiveAcceptedOutput(
        QualityInspection $inspection,
        StockLocation $finishedGoodsLocation,
        ?string $notes = null
    ): QualityInspection {
        return DB::transaction(function () use ($inspection, $finishedGoodsLocation, $notes): QualityInspection {
            /** @var QualityInspection $locked */
            $locked = QualityInspection::query()
                ->with(['assignment.order.finishedStockItem'])
                ->lockForUpdate()
                ->findOrFail($inspection->id);

            if ($locked->isReceivedToStock()) {
                throw new ProductionException('Accepted units from this inspection have already been received into finished stock.');
            }

            $accepted = round((float) $locked->accepted_quantity, self::PRECISION);
            if ($accepted <= 0) {
                throw new ProductionException('Rejected or rework units cannot be received into saleable finished stock.');
            }

            $order = $locked->assignment->order;
            $finishedItem = $order->finishedStockItem;

            $movement = $this->inventory->record(
                type: MovementType::ProductionReceipt,
                item: $finishedItem,
                location: $finishedGoodsLocation,
                quantity: $accepted,
                reason: $notes ?: "Accepted production receipt from order {$order->order_no} (inspection #{$locked->id})",
                reference: $locked
            );

            $locked->update([
                'received_to_stock_at' => now(),
                'receipt_movement_id' => $movement->id,
            ]);

            $assignment = $locked->assignment;
            if ($assignment->totalAccepted() >= (float) $assignment->assigned_quantity) {
                $assignment->update([
                    'status' => ProductionAssignmentStatus::Completed,
                    'completed_at' => now(),
                ]);
            }

            if ($order->totalAccepted() >= (float) $order->target_quantity) {
                $order->update(['status' => ProductionOrderStatus::Completed]);
            }

            $this->auditService->record('production.accepted_received', $locked, after: [
                'order_no' => $order->order_no,
                'accepted_quantity' => $accepted,
                'receipt_movement_id' => $movement->id,
                'payable_amount' => $locked->calculatedPayableAmount(),
                'currency' => $assignment->currency,
            ]);

            return $locked->fresh();
        });
    }

    private function positiveQty(float|string $value, string $label): float
    {
        $qty = round((float) $value, self::PRECISION);
        if ($qty <= 0) {
            throw new ProductionException("{$label} must be greater than zero.");
        }

        return $qty;
    }
}
