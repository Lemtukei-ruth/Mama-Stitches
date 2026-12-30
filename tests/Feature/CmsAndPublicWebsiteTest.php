<?php

use App\Models\ContactEnquiry;
use App\Models\Page;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        ReferenceDataSeeder::class,
        CategorySeeder::class,
    ]);

    $this->founder = User::factory()->create();
    $this->founder->roles()->attach(Role::query()->where('slug', Role::FOUNDER)->firstOrFail());

    $this->opsManager = User::factory()->create();
    $this->opsManager->roles()->attach(Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail());
});

test('CMS-01: draft CMS pages and draft journal posts are not publicly accessible until published by Founder', function (): void {
    // Operations Manager cannot manage CMS pages
    $this->actingAs($this->opsManager)
        ->get('/admin/cms/pages')
        ->assertForbidden();

    // Founder creates a draft page and draft journal post
    $this->actingAs($this->founder)
        ->post('/admin/cms/pages', [
            'title' => 'Wholesale Guidelines',
            'slug' => 'wholesale-guidelines',
            'body' => 'Minimum order quantities for international stockists.',
        ])
        ->assertRedirect('/admin/cms/pages');

    $page = Page::query()->where('slug', 'wholesale-guidelines')->firstOrFail();

    $this->actingAs($this->founder)
        ->post('/admin/cms/posts', [
            'title' => 'Pokot Beadwork Training Cohort',
            'slug' => 'pokot-beadwork-training-cohort',
            'excerpt' => 'Highlights from our recent cohort.',
            'body' => 'Twenty women completed practical quality finishing.',
        ])
        ->assertRedirect('/admin/cms/posts');

    $post = Post::query()->where('slug', 'pokot-beadwork-training-cohort')->firstOrFail();

    // Draft content returns 404 to public visitors (CMS-01)
    auth()->logout();
    $this->get('/pages/wholesale-guidelines')->assertNotFound();
    $this->get('/journal/pokot-beadwork-training-cohort')->assertNotFound();
    $this->get('/journal')->assertOk()->assertDontSee('Pokot Beadwork Training Cohort');

    // Founder publishes both -> now visible publicly
    $this->actingAs($this->founder)
        ->post("/admin/cms/pages/{$page->id}/publish")
        ->assertRedirect('/admin/cms/pages');

    $this->actingAs($this->founder)
        ->post("/admin/cms/posts/{$post->id}/publish")
        ->assertRedirect('/admin/cms/posts');

    auth()->logout();
    $this->get('/pages/wholesale-guidelines')
        ->assertOk()
        ->assertSee('Wholesale Guidelines');

    $this->get('/journal')
        ->assertOk()
        ->assertSee('Pokot Beadwork Training Cohort');

    $this->get('/journal/pokot-beadwork-training-cohort')
        ->assertOk()
        ->assertSee('Twenty women completed practical quality finishing.');
});

test('public contact form captures enquiries and founder can update status in MSEMS', function (): void {
    $this->post('/contact', [
        'name' => 'Faith Chebet',
        'email' => 'faith@example.com',
        'phone' => '+254712345678',
        'subject' => 'Wholesale Bead Bags',
        'message' => 'Interested in ordering 20 Almond Bead Bags.',
    ])->assertRedirect('/contact');

    $enquiry = ContactEnquiry::query()->where('email', 'faith@example.com')->firstOrFail();
    expect($enquiry->status)->toBe('new');

    $this->actingAs($this->founder)
        ->get('/admin/cms/enquiries')
        ->assertOk()
        ->assertSee('Faith Chebet')
        ->assertSee('Wholesale Bead Bags');

    $this->actingAs($this->founder)
        ->patch("/admin/cms/enquiries/{$enquiry->id}/status", [
            'status' => 'in_progress',
        ])
        ->assertRedirect('/admin/cms/enquiries');

    expect($enquiry->fresh()->status)->toBe('in_progress');
});

test('all refreshed public website pages render without authentication', function (): void {
    foreach (['/', '/our-story', '/our-artisans', '/shop', '/our-impact', '/partnerships', '/journal', '/contact'] as $url) {
        $this->get($url)->assertOk();
    }
});
