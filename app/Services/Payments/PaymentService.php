<?php

namespace App\Services\Payments;

use App\Enums\ArtisanPaymentStatus;
use App\Models\Artisan;
use App\Models\ArtisanPayment;
use App\Models\ArtisanPaymentLine;
use App\Models\QualityInspection;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    /**
     * Find accepted inspections for an artisan that have not yet been included in any payment line.
     *
     * @return Collection<int, QualityInspection>
     */
    public function unpaidAcceptedInspections(Artisan $artisan): Collection
    {
        return QualityInspection::query()
            ->with(['assignment.order.finishedStockItem'])
            ->where('accepted_quantity', '>', 0)
            ->whereHas('assignment', fn ($q) => $q->where('artisan_id', $artisan->id))
            ->whereDoesntHave('paymentLine')
            ->orderBy('inspected_at')
            ->get();
    }

    /**
     * Prepare an artisan payment record strictly from accepted quality inspections (PAY-01).
     *
     * @param  array<int, int>  $inspectionIds
     */
    public function preparePayment(Artisan $artisan, array $inspectionIds, ?string $notes = null): ArtisanPayment
    {
        $ids = array_values(array_unique(array_map('intval', $inspectionIds)));
        if ($ids === []) {
            throw new PaymentException('Select at least one accepted quality inspection to prepare a payment.');
        }

        return DB::transaction(function () use ($artisan, $ids, $notes): ArtisanPayment {
            $inspections = QualityInspection::query()
                ->with('assignment')
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get();

            if ($inspections->count() !== count($ids)) {
                throw new PaymentException('One or more selected quality inspections could not be found.');
            }

            $currency = null;
            $preparedLines = [];
            $totalAmount = 0.0;

            foreach ($inspections as $inspection) {
                $assignment = $inspection->assignment;

                if (! $assignment || $assignment->artisan_id !== $artisan->id) {
                    throw new PaymentException("Inspection #{$inspection->id} does not belong to artisan {$artisan->artisan_no}.");
                }

                if ((float) $inspection->accepted_quantity <= 0) {
                    throw new PaymentException("Inspection #{$inspection->id} has no accepted units eligible for payment.");
                }

                if (ArtisanPaymentLine::query()->where('quality_inspection_id', $inspection->id)->exists()) {
                    throw new PaymentException("Inspection #{$inspection->id} has already been included in an artisan payment.");
                }

                if ($currency === null) {
                    $currency = $assignment->currency;
                } elseif ($currency !== $assignment->currency) {
                    throw new PaymentException('All inspections in a single payment batch must share the same currency.');
                }

                $lineAmount = $inspection->calculatedPayableAmount();
                $totalAmount = round($totalAmount + $lineAmount, 2);

                $preparedLines[] = [
                    'production_assignment_id' => $assignment->id,
                    'quality_inspection_id' => $inspection->id,
                    'accepted_quantity' => $inspection->accepted_quantity,
                    'agreed_rate' => $assignment->agreed_rate,
                    'line_amount' => $lineAmount,
                ];
            }

            $payment = ArtisanPayment::query()->create([
                'payment_no' => $this->generatePaymentNo(),
                'artisan_id' => $artisan->id,
                'amount' => $totalAmount,
                'currency' => $currency ?? config('msems.default_currency', 'KES'),
                'status' => ArtisanPaymentStatus::Prepared,
                'prepared_by' => Auth::id(),
                'notes' => $notes,
            ]);

            foreach ($preparedLines as $line) {
                $payment->lines()->create($line);
            }

            $this->auditService->record('payment.prepared', $payment, after: [
                'payment_no' => $payment->payment_no,
                'artisan_no' => $artisan->artisan_no,
                'amount' => $totalAmount,
                'currency' => $payment->currency,
                'inspection_ids' => $ids,
            ]);

            return $payment->fresh(['lines', 'artisan']);
        });
    }

    public function submitForApproval(ArtisanPayment $payment): ArtisanPayment
    {
        return DB::transaction(function () use ($payment): ArtisanPayment {
            /** @var ArtisanPayment $locked */
            $locked = ArtisanPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status !== ArtisanPaymentStatus::Prepared) {
                throw new PaymentException('Only prepared payments can be submitted for approval.');
            }

            $locked->update(['status' => ArtisanPaymentStatus::Submitted]);

            $this->auditService->record('payment.submitted', $locked, after: ['status' => ArtisanPaymentStatus::Submitted->value]);

            return $locked->fresh();
        });
    }

    /**
     * Founder-only approval. Blocks duplicate approval and verifies line total integrity (PAY-02).
     */
    public function approve(ArtisanPayment $payment, User $approver): ArtisanPayment
    {
        if (! $approver->hasPermission('payments.approve')) {
            $this->auditService->record('payment.approval_denied', $payment, metadata: ['user_id' => $approver->id], actor: $approver);
            throw new PaymentException('You do not have permission to approve artisan payments.');
        }

        return DB::transaction(function () use ($payment, $approver): ArtisanPayment {
            /** @var ArtisanPayment $locked */
            $locked = ArtisanPayment::query()->with('lines')->lockForUpdate()->findOrFail($payment->id);

            if (! in_array($locked->status, [ArtisanPaymentStatus::Prepared, ArtisanPaymentStatus::Submitted], true)) {
                throw new PaymentException("Payment {$locked->payment_no} cannot be approved (current status: {$locked->status->label()}).");
            }

            $linesTotal = round((float) $locked->lines->sum(fn (ArtisanPaymentLine $l) => (float) $l->line_amount), 2);
            if ($locked->lines->isEmpty() || abs($linesTotal - (float) $locked->amount) > 0.005) {
                throw new PaymentException('Payment amount does not match its approved inspection lines.');
            }

            $locked->update([
                'status' => ArtisanPaymentStatus::Approved,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $this->auditService->record('payment.approved', $locked, after: [
                'payment_no' => $locked->payment_no,
                'amount' => (float) $locked->amount,
                'currency' => $locked->currency,
                'approved_by' => $approver->id,
            ], actor: $approver);

            return $locked->fresh();
        });
    }

    public function markPaid(ArtisanPayment $payment, string $channel, ?string $reference, ?string $notes = null): ArtisanPayment
    {
        $trimmedChannel = trim($channel);
        if ($trimmedChannel === '') {
            throw new PaymentException('Payment channel is required to release payment.');
        }

        return DB::transaction(function () use ($payment, $trimmedChannel, $reference, $notes): ArtisanPayment {
            /** @var ArtisanPayment $locked */
            $locked = ArtisanPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status !== ArtisanPaymentStatus::Approved) {
                throw new PaymentException('Only Founder-approved payments can be marked as paid.');
            }

            $locked->update([
                'status' => ArtisanPaymentStatus::Paid,
                'paid_at' => now(),
                'channel' => $trimmedChannel,
                'reference' => $reference ? trim($reference) : null,
                'notes' => $notes ?? $locked->notes,
            ]);

            $this->auditService->record('payment.paid', $locked, after: [
                'payment_no' => $locked->payment_no,
                'channel' => $locked->channel,
                'reference' => $locked->reference,
                'paid_at' => $locked->paid_at->toDateTimeString(),
            ]);

            return $locked->fresh();
        });
    }

    public function reject(ArtisanPayment $payment, string $reason, User $actor): ArtisanPayment
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new PaymentException('A reason is required to reject an artisan payment.');
        }

        return DB::transaction(function () use ($payment, $trimmedReason, $actor): ArtisanPayment {
            /** @var ArtisanPayment $locked */
            $locked = ArtisanPayment::query()->with('lines')->lockForUpdate()->findOrFail($payment->id);

            if (! in_array($locked->status, [ArtisanPaymentStatus::Prepared, ArtisanPaymentStatus::Submitted], true)) {
                throw new PaymentException('Only prepared or submitted payments can be rejected.');
            }

            $snapshot = $locked->lines->map(fn (ArtisanPaymentLine $l) => $l->only(['quality_inspection_id', 'accepted_quantity', 'line_amount']))->all();

            // Release inspection lines so corrected payment batches can be prepared cleanly.
            $locked->lines()->delete();

            $locked->update([
                'status' => ArtisanPaymentStatus::Rejected,
                'notes' => $trimmedReason,
            ]);

            $this->auditService->record('payment.rejected', $locked, before: ['lines' => $snapshot], metadata: ['reason' => $trimmedReason], actor: $actor);

            return $locked->fresh();
        });
    }

    private function generatePaymentNo(): string
    {
        $prefix = 'PAY-'.now()->format('Ymd').'-';
        $count = ArtisanPayment::query()->where('payment_no', 'like', $prefix.'%')->count() + 1;

        return $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
