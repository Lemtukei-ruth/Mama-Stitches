<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CmsPostController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $posts = Post::query()->with('author')->latest('id')->paginate(20);

        return view('admin.cms.posts.index', compact('posts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'unique:posts,slug'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['title']);
        if (Post::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $post = Post::query()->create([
            ...$data,
            'slug' => $slug,
            'status' => ContentStatus::Draft,
            'author_id' => $request->user()->id,
        ]);

        $this->auditService->record('cms.post_created', $post, after: ['slug' => $post->slug]);

        return redirect()
            ->route('admin.cms.posts.index')
            ->with('status', "Journal story \"{$post->title}\" created as Draft.");
    }

    public function publish(Post $post): RedirectResponse
    {
        $post->update([
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        $this->auditService->record('cms.post_published', $post, after: ['slug' => $post->slug]);

        return redirect()
            ->route('admin.cms.posts.index')
            ->with('status', "Journal story \"{$post->title}\" published.");
    }

    public function unpublish(Post $post): RedirectResponse
    {
        $post->update(['status' => ContentStatus::Draft]);
        $this->auditService->record('cms.post_unpublished', $post, after: ['slug' => $post->slug]);

        return redirect()
            ->route('admin.cms.posts.index')
            ->with('status', "Journal story \"{$post->title}\" returned to Draft.");
    }
}
