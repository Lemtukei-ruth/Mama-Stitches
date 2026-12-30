<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Enums\StockItemType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockItem;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $products = Product::query()
            ->with(['category', 'variants.stockItem.balances'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.catalogue.products.index', [
            'products' => $products,
            'statuses' => ProductStatus::cases(),
            'search' => $search,
            'statusFilter' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.catalogue.products.create', [
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'currencies' => config('msems.supported_currencies'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'unique:products,slug'],
            'description' => ['nullable', 'string', 'max:5000'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']);
        if (Product::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $product = Product::query()->create([
            ...$data,
            'slug' => $slug,
            'status' => ProductStatus::Draft,
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $this->auditService->record('product.created', $product, after: ['name' => $product->name, 'slug' => $product->slug]);

        return redirect()
            ->route('admin.catalogue.products.show', $product)
            ->with('status', "Product \"{$product->name}\" created as Draft.");
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'variants.stockItem.balances']);

        $finishedStockItems = StockItem::query()
            ->where('is_active', true)
            ->where('item_type', StockItemType::FinishedProduct->value)
            ->orderBy('code')
            ->get();

        return view('admin.catalogue.products.show', [
            'product' => $product,
            'finishedStockItems' => $finishedStockItems,
            'currencies' => config('msems.supported_currencies'),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('admin.catalogue.products.edit', [
            'product' => $product,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'currencies' => config('msems.supported_currencies'),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('products', 'slug')->ignore($product->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $product->update([
            ...$data,
            'slug' => Str::slug($data['slug']),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $this->auditService->record('product.updated', $product, after: ['name' => $product->name, 'base_price' => (float) $product->base_price]);

        return redirect()
            ->route('admin.catalogue.products.show', $product)
            ->with('status', "Product \"{$product->name}\" updated.");
    }

    public function publish(Product $product): RedirectResponse
    {
        if ($product->variants()->where('is_active', true)->doesntExist()) {
            return redirect()
                ->route('admin.catalogue.products.show', $product)
                ->withErrors(['variants' => 'Add at least one active variant before publishing a product.']);
        }

        $product->update(['status' => ProductStatus::Published]);
        $this->auditService->record('product.published', $product);

        return redirect()
            ->route('admin.catalogue.products.show', $product)
            ->with('status', "Product \"{$product->name}\" published.");
    }

    public function unpublish(Product $product): RedirectResponse
    {
        $product->update(['status' => ProductStatus::Draft]);
        $this->auditService->record('product.unpublished', $product);

        return redirect()
            ->route('admin.catalogue.products.show', $product)
            ->with('status', "Product \"{$product->name}\" returned to Draft.");
    }

    public function storeVariant(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:80', 'unique:product_variants,sku'],
            'variant_name' => ['nullable', 'string', 'max:120'],
            'stock_item_id' => ['nullable', 'integer', 'exists:stock_items,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'sku' => strtoupper(trim($data['sku'])),
            'variant_name' => $data['variant_name'] ?? null,
            'stock_item_id' => $data['stock_item_id'] ?? null,
            'price' => $data['price'],
            'compare_at_price' => $data['compare_at_price'] ?? null,
            'currency' => $data['currency'],
            'is_active' => true,
        ]);

        if ($variant->stock_item_id) {
            StockItem::query()->where('id', $variant->stock_item_id)->update(['product_variant_id' => $variant->id]);
        }

        $this->auditService->record('product.variant_created', $variant, after: ['sku' => $variant->sku, 'price' => (float) $variant->price]);

        return redirect()
            ->route('admin.catalogue.products.show', $product)
            ->with('status', "Variant {$variant->sku} added.");
    }
}
