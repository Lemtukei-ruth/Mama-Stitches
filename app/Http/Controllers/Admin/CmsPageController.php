<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CmsPageController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $pages = Page::query()->with('author')->latest('id')->paginate(20);

        return view('admin.cms.pages.index', compact('pages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'unique:pages,slug'],
            'body' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['title']);
        if (Page::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $page = Page::query()->create([
            ...$data,
            'slug' => $slug,
            'status' => ContentStatus::Draft,
            'author_id' => $request->user()->id,
        ]);

        $this->auditService->record('cms.page_created', $page, after: ['slug' => $page->slug, 'status' => $page->status->value]);

        return redirect()
            ->route('admin.cms.pages.index')
            ->with('status', "Page \"{$page->title}\" created as Draft.");
    }

    public function publish(Page $page): RedirectResponse
    {
        $page->update([
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        $this->auditService->record('cms.page_published', $page, after: ['slug' => $page->slug]);

        return redirect()
            ->route('admin.cms.pages.index')
            ->with('status', "Page \"{$page->title}\" published.");
    }

    public function unpublish(Page $page): RedirectResponse
    {
        $page->update(['status' => ContentStatus::Draft]);
        $this->auditService->record('cms.page_unpublished', $page, after: ['slug' => $page->slug]);

        return redirect()
            ->route('admin.cms.pages.index')
            ->with('status', "Page \"{$page->title}\" returned to Draft.");
    }
}
