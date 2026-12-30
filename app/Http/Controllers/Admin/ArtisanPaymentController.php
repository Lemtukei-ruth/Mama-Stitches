<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtisanPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\ArtisanPayment;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArtisanPaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments)
    {
    }

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status');

        $payments = ArtisanPayment::query()
            ->with(['artisan', 'preparer', 'approver'])
            ->withCount('lines')
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.finance.payments.index', [
            'payments' => $payments,
            'statuses' => ArtisanPaymentStatus::cases(),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(Request $request): View
    {
        $artisans = Artisan::query()->orderBy('artisan_no')->get();
        $selectedArtisan = $request->integer('artisan_id')
            ? Artisan::query()->find($request->integer('artisan_id'))
            : null;

        $unpaidInspections = $selectedArtisan
            ? $this->payments->unpaidAcceptedInspections($selectedArtisan)
            : collect();

        return view('admin.finance.payments.create', [
            'artisans' => $artisans,
            'selectedArtisan' => $selectedArtisan,
            'unpaidInspections' => $unpaidInspections,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'artisan_id' => ['required', 'integer', 'exists:artisans,id'],
            'inspection_ids' => ['required', 'array', 'min:1'],
            'inspection_ids.*' => ['integer', 'exists:quality_inspections,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $artisan = Artisan::query()->findOrFail($data['artisan_id']);

        try {
            $payment = $this->payments->preparePayment($artisan, $data['inspection_ids'], $data['notes'] ?? null);
        } catch (PaymentException $e) {
            return back()->withInput()->withErrors(['inspection_ids' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.finance.payments.show', $payment)
            ->with('status', "Payment {$payment->payment_no} prepared for {$artisan->full_name}.");
    }

    public function show(ArtisanPayment $payment): View
    {
        $payment->load(['artisan', 'preparer', 'approver', 'lines.assignment.order.finishedStockItem', 'lines.inspection']);

        return view('admin.finance.payments.show', compact('payment'));
    }

    public function submit(ArtisanPayment $payment): RedirectResponse
    {
        try {
            $this->payments->submitForApproval($payment);
        } catch (PaymentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.finance.payments.show', $payment)
            ->with('status', "Payment {$payment->payment_no} submitted for Founder approval.");
    }

    public function approve(Request $request, ArtisanPayment $payment): RedirectResponse
    {
        try {
            $this->payments->approve($payment, $request->user());
        } catch (PaymentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.finance.payments.show', $payment)
            ->with('status', "Payment {$payment->payment_no} approved.");
    }

    public function markPaid(Request $request, ArtisanPayment $payment): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'string', 'max:60'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->payments->markPaid($payment, $data['channel'], $data['reference'] ?? null, $data['notes'] ?? null);
        } catch (PaymentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.finance.payments.show', $payment)
            ->with('status', "Payment {$payment->payment_no} marked as paid.");
    }

    public function reject(Request $request, ArtisanPayment $payment): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->payments->reject($payment, $data['reason'], $request->user());
        } catch (PaymentException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.finance.payments.show', $payment)
            ->with('status', "Payment {$payment->payment_no} rejected.");
    }
}
