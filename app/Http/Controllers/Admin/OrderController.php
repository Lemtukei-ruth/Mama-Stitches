<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockLocation;
use App\Services\Inventory\InventoryException;
use App\Services\Orders\OrderException;
use App\Services\Orders\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status');

        $orders = Order::query()
            ->with('customer')
            ->withCount('items')
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.sales.orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): View
    {
        return view('admin.sales.orders.create', [
            'customers' => Customer::query()->orderBy('name')->get(),
            'variants' => ProductVariant::query()->with('product')->where('is_active', true)->orderBy('sku')->get(),
            'locations' => StockLocation::query()->where('is_active', true)->orderBy('name')->get(),
            'sources' => OrderSource::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'stock_location_id' => ['nullable', 'integer', 'exists:stock_locations,id'],
            'source' => ['required', Rule::enum(OrderSource::class)],
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'customer_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $customer = ! empty($data['customer_id']) ? Customer::query()->find($data['customer_id']) : null;
        $location = ! empty($data['stock_location_id']) ? StockLocation::query()->find($data['stock_location_id']) : null;

        try {
            $order = $this->orders->createOrder(
                lines: [[
                    'product_variant_id' => (int) $data['product_variant_id'],
                    'quantity' => $data['quantity'],
                ]],
                customer: $customer,
                source: OrderSource::from($data['source']),
                stockLocation: $location,
                discount: $data['discount'] ?? 0,
                deliveryFee: $data['delivery_fee'] ?? 0,
                customerNotes: $data['customer_notes'] ?? null
            );
        } catch (OrderException $e) {
            return back()->withInput()->withErrors(['order' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.sales.orders.show', $order)
            ->with('status', "Order {$order->order_no} created.");
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'stockLocation', 'items.variant', 'payments.recorder', 'statusHistory.actor']);

        return view('admin.sales.orders.show', [
            'order' => $order,
            'statuses' => OrderStatus::cases(),
            'paymentStatuses' => OrderPaymentStatus::cases(),
        ]);
    }

    public function confirm(Order $order): RedirectResponse
    {
        try {
            $this->orders->confirm($order);
        } catch (OrderException|InventoryException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.sales.orders.show', $order)
            ->with('status', "Order {$order->order_no} confirmed and stock reserved.");
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->orders->updateStatus($order, OrderStatus::from($data['status']), $data['reason'] ?? null);
        } catch (OrderException|InventoryException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.sales.orders.show', $order)
            ->with('status', "Order {$order->order_no} updated to ".OrderStatus::from($data['status'])->label().'.');
    }

    public function storePayment(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'channel' => ['required', 'string', 'max:60'],
            'reference' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::enum(OrderPaymentStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->orders->recordPayment(
                $order,
                $data['amount'],
                $data['channel'],
                $data['reference'] ?? null,
                OrderPaymentStatus::from($data['status']),
                $data['notes'] ?? null
            );
        } catch (OrderException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.sales.orders.show', $order)
            ->with('status', 'Payment recorded.');
    }
}
