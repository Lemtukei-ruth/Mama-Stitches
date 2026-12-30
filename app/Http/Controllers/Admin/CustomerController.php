<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $customers = Customer::query()
            ->withCount('orders')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.sales.customers.index', compact('customers', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'delivery_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $customer = Customer::query()->create($data);
        $this->auditService->record('customer.created', $customer, after: ['name' => $customer->name]);

        return redirect()
            ->route('admin.sales.customers.index')
            ->with('status', "Customer {$customer->name} added.");
    }
}
