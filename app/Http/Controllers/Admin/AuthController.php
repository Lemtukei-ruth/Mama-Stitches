<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($request->throttleKey(), 60);

            $this->auditService->record(
                action: 'auth.login_failed',
                metadata: ['email' => $request->input('email')]
            );

            return back()
                ->withErrors(['email' => 'The provided credentials do not match our records.'])
                ->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $this->auditService->record(
                action: 'auth.login_inactive',
                entity: $user,
                actor: $user
            );

            return back()
                ->withErrors(['email' => 'This account is inactive. Please contact the Founder.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($request->throttleKey());
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        $this->auditService->record(
            action: 'auth.login',
            entity: $user,
            actor: $user
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $this->auditService->record(
                action: 'auth.logout',
                entity: $user,
                actor: $user
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
