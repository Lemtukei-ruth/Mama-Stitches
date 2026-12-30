<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        ReferenceDataSeeder::class,
    ]);
});

test('AUTH-01: unauthenticated visitor cannot access admin dashboard or protected routes', function (): void {
    $this->get('/admin/dashboard')
        ->assertRedirect('/admin/login');

    $this->get('/admin/users')
        ->assertRedirect('/admin/login');

    $this->get('/admin/settings')
        ->assertRedirect('/admin/login');

    $this->get('/admin/audit-logs')
        ->assertRedirect('/admin/login');
});

test('founder can sign in, access dashboard, and sign out with audit logs recorded', function (): void {
    $founderRole = Role::query()->where('slug', Role::FOUNDER)->firstOrFail();
    $founder = User::factory()->create([
        'email' => 'founder@mamastitches.test',
        'password' => 'SecretPass123',
    ]);
    $founder->roles()->attach($founderRole);

    $this->post('/admin/login', [
        'email' => 'founder@mamastitches.test',
        'password' => 'SecretPass123',
    ])->assertRedirect('/admin/dashboard');

    $this->assertAuthenticatedAs($founder);
    expect($founder->fresh()->last_login_at)->not->toBeNull();
    expect(AuditLog::query()->where('action', 'auth.login')->where('actor_id', $founder->id)->exists())->toBeTrue();

    $this->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Overview Dashboard')
        ->assertSee('KES');

    $this->post('/admin/logout')
        ->assertRedirect('/admin/login');

    $this->assertGuest();
    expect(AuditLog::query()->where('action', 'auth.logout')->where('actor_id', $founder->id)->exists())->toBeTrue();
});

test('inactive user cannot log into MSEMS', function (): void {
    $opsRole = Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail();
    $inactiveUser = User::factory()->inactive()->create([
        'email' => 'inactive@mamastitches.test',
        'password' => 'SecretPass123',
    ]);
    $inactiveUser->roles()->attach($opsRole);

    $this->post('/admin/login', [
        'email' => 'inactive@mamastitches.test',
        'password' => 'SecretPass123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(AuditLog::query()->where('action', 'auth.login_inactive')->exists())->toBeTrue();
});

test('AUTH-02: operations manager is denied Founder-only administration actions and attempt is logged', function (): void {
    $opsRole = Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail();
    $opsUser = User::factory()->create();
    $opsUser->roles()->attach($opsRole);

    $this->actingAs($opsUser)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Overview Dashboard');

    $this->actingAs($opsUser)
        ->get('/admin/users')
        ->assertForbidden();

    $this->actingAs($opsUser)
        ->put('/admin/settings', [
            'business_name' => 'Tampered Name',
            'business_tagline' => 'Tampered',
            'business_contact_email' => 'bad@example.com',
            'currency_default' => 'USD',
            'orders_public_mode' => 'checkout',
        ])
        ->assertForbidden();

    expect(SystemSetting::getValue('business.name'))->toBe('Mama Stitches');
    expect(SystemSetting::getValue('currency.default'))->toBe('KES');
    expect(
        AuditLog::query()
            ->where('action', 'auth.denied')
            ->where('actor_id', $opsUser->id)
            ->count()
    )->toBeGreaterThanOrEqual(2);
});

test('founder can manage users and system settings with audit trail', function (): void {
    $founderRole = Role::query()->where('slug', Role::FOUNDER)->firstOrFail();
    $opsRole = Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail();

    $founder = User::factory()->create();
    $founder->roles()->attach($founderRole);

    $this->actingAs($founder)
        ->post('/admin/users', [
            'name' => 'Field Operations Lead',
            'email' => 'field@mamastitches.test',
            'password' => 'StrongPass1',
            'password_confirmation' => 'StrongPass1',
            'role_id' => $opsRole->id,
            'is_active' => '1',
        ])
        ->assertRedirect('/admin/users');

    $created = User::query()->where('email', 'field@mamastitches.test')->first();
    expect($created)->not->toBeNull();
    expect($created->hasRole(Role::OPERATIONS_MANAGER))->toBeTrue();
    expect(AuditLog::query()->where('action', 'user.created')->where('entity_id', $created->id)->exists())->toBeTrue();

    $this->actingAs($founder)
        ->put('/admin/settings', [
            'business_name' => 'Mama Stitches',
            'business_tagline' => 'Handcrafted with purpose.',
            'business_contact_email' => 'hello@mamastitches.com',
            'currency_default' => 'KES',
            'stock_reserve_on_order_confirm' => '1',
            'stock_allow_negative_stock' => '0',
            'orders_public_mode' => 'whatsapp',
        ])
        ->assertRedirect('/admin/settings');

    expect(SystemSetting::getValue('orders.public_mode'))->toBe('whatsapp');
    expect(AuditLog::query()->where('action', 'settings.updated')->exists())->toBeTrue();
});

test('public website pages load without authentication', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('Mama Stitches');

    foreach (['our-story', 'our-artisans', 'shop', 'our-impact', 'partnerships', 'journal', 'contact'] as $slug) {
        $this->get("/{$slug}")->assertOk();
    }
});
