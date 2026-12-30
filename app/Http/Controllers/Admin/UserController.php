<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $users = User::query()
            ->with('roles')
            ->orderBy('name')
            ->paginate(config('msems.pagination.default', 20));

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::query()->orderBy('name')->get();

        return view('admin.users.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::query()->create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->lower()->toString(),
            'password' => $request->string('password')->toString(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $user->roles()->sync([$request->integer('role_id')]);

        $this->auditService->record(
            action: 'user.created',
            entity: $user,
            after: [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role_id' => $request->integer('role_id'),
            ]
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->name} created successfully.");
    }

    public function edit(User $user): View
    {
        $user->load('roles');
        $roles = Role::query()->orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'role_ids' => $user->roles()->pluck('roles.id')->all(),
        ];

        $isActive = $request->boolean('is_active', true);

        if ($user->is($request->user()) && ! $isActive) {
            return back()
                ->withErrors(['is_active' => 'You cannot deactivate your own account.'])
                ->withInput();
        }

        $data = [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->lower()->toString(),
            'is_active' => $isActive,
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->string('password')->toString();
        }

        $user->update($data);
        $user->roles()->sync([$request->integer('role_id')]);

        $this->auditService->record(
            action: 'user.updated',
            entity: $user,
            before: $before,
            after: [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role_ids' => [$request->integer('role_id')],
            ]
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->name} updated successfully.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $before = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);

        $this->auditService->record(
            action: $user->is_active ? 'user.activated' : 'user.deactivated',
            entity: $user,
            before: $before,
            after: ['is_active' => $user->is_active]
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->name} has been ".($user->is_active ? 'activated' : 'deactivated').'.');
    }
}
