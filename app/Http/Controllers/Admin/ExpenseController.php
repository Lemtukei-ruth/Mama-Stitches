<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        $restricted = $request->query('restricted');

        $expenses = Expense::query()
            ->with(['category', 'recorder'])
            ->when($restricted === '1', fn ($q) => $q->where('is_restricted_project', true))
            ->when($restricted === '0', fn ($q) => $q->where('is_restricted_project', false))
            ->latest('incurred_on')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.finance.expenses.index', [
            'expenses' => $expenses,
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'currencies' => config('msems.supported_currencies'),
            'restrictedFilter' => $restricted,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedMimes = implode(',', config('msems.uploads.allowed_document_mimes', ['pdf', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('msems.uploads.max_document_kb', 10240);

        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
            'incurred_on' => ['required', 'date'],
            'is_restricted_project' => ['nullable', 'boolean'],
            'receipt' => ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('expense-receipts', 'private');
        }

        $expense = Expense::query()->create([
            'category_id' => $data['category_id'],
            'description' => $data['description'],
            'amount' => round((float) $data['amount'], 2),
            'currency' => strtoupper($data['currency']),
            'incurred_on' => $data['incurred_on'],
            'is_restricted_project' => $request->boolean('is_restricted_project'),
            'receipt_path' => $receiptPath,
            'recorded_by' => $request->user()->id,
        ]);

        $this->auditService->record('expense.recorded', $expense, after: [
            'amount' => (float) $expense->amount,
            'currency' => $expense->currency,
            'is_restricted_project' => $expense->is_restricted_project,
        ]);

        return redirect()
            ->route('admin.finance.expenses.index')
            ->with('status', 'Expense recorded.');
    }

    public function downloadReceipt(Expense $expense): StreamedResponse
    {
        abort_unless($expense->receipt_path && Storage::disk('private')->exists($expense->receipt_path), 404);

        return Storage::disk('private')->download($expense->receipt_path);
    }
}
