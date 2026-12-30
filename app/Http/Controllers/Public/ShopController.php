<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categorySlug = $request->query('category');

        $products = Product::query()
            ->published()
            ->with(['category', 'variants.stockItem.balances'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($categorySlug, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $product) => $product->isPubliclyAvailable())
            ->values();

        return view('public.shop.index', [
            'products' => $products,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'search' => $search,
            'activeCategory' => $categorySlug,
        ]);
    }

    public function show(string $slug): View
    {
        $product = Product::query()
            ->published()
            ->with(['category', 'variants.stockItem.balances'])
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($product->isPubliclyAvailable(), 404);

        $relatedProducts = Product::query()
            ->published()
            ->with(['category', 'variants.stockItem.balances'])
            ->whereKeyNot($product->id)
            ->latest('id')
            ->get()
            ->filter(fn (Product $p) => $p->isPubliclyAvailable())
            ->take(4)
            ->values();

        return view('public.shop.show', compact('product', 'relatedProducts'));
    }
}
