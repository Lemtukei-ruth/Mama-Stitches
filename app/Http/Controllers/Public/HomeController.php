<?php

namespace App\Http\Controllers\Public;

use App\Enums\ArtisanStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\Category;
use App\Models\ContactEnquiry;
use App\Models\Order;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->limit(4)->get();
        $featuredProducts = Product::query()
            ->published()
            ->with(['category', 'variants.stockItem.balances'])
            ->orderByDesc('is_featured')
            ->latest('id')
            ->get()
            ->filter(fn (Product $p) => $p->isPubliclyAvailable())
            ->take(8)
            ->values();

        return view('public.home', [
            'businessName' => SystemSetting::getValue('business.name', 'Mama Stitches'),
            'tagline' => SystemSetting::getValue('business.tagline', 'Where Every Stitch Tells a Story'),
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
        ]);
    }

    public function ourStory(): View
    {
        return view('public.our-story');
    }

    public function ourArtisans(): View
    {
        $artisans = Artisan::query()
            ->publiclyVisible()
            ->with('skills')
            ->orderBy('public_display_name')
            ->get(['id', 'public_display_name', 'public_bio', 'public_photo_path', 'community', 'stage']);

        return view('public.artisans', compact('artisans'));
    }

    public function ourImpact(): View
    {
        $activeArtisans = Artisan::query()->where('status', ArtisanStatus::Active->value)->count();
        $communitiesReached = Artisan::query()
            ->where('status', ArtisanStatus::Active->value)
            ->whereNotNull('community')
            ->distinct('community')
            ->count('community');
        $deliveredOrders = Order::query()
            ->whereIn('status', [OrderStatus::Dispatched->value, OrderStatus::Delivered->value])
            ->count();

        return view('public.our-impact', compact('activeArtisans', 'communitiesReached', 'deliveredOrders'));
    }

    public function partnerships(): View
    {
        return view('public.partnerships');
    }

    public function journal(): View
    {
        $posts = Post::query()->published()->latest('published_at')->paginate(12);
        $categories = Category::query()->where('is_active', true)->orderBy('name')->limit(4)->get();

        return view('public.journal.index', compact('posts', 'categories'));
    }

    public function showPost(string $slug): View
    {
        $post = Post::query()->published()->where('slug', $slug)->firstOrFail();

        return view('public.journal.show', compact('post'));
    }

    public function showCmsPage(string $slug): View
    {
        $page = Page::query()->published()->where('slug', $slug)->firstOrFail();

        return view('public.cms-page', compact('page'));
    }

    public function contact(): View
    {
        return view('public.contact', [
            'contactEmail' => SystemSetting::getValue('business.contact_email', 'info@mamastitches.com'),
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        ContactEnquiry::query()->create([
            ...$data,
            'status' => 'new',
            'created_at' => now(),
        ]);

        return redirect()
            ->route('public.contact')
            ->with('status', 'Thank you for reaching out to Mama Stitches. We have received your message and will respond shortly.');
    }
}
