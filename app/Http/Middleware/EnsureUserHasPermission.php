<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission($permission)) {
            if ($user) {
                $this->auditService->record(
                    action: 'auth.denied',
                    metadata: [
                        'permission' => $permission,
                        'method' => $request->method(),
                        'path' => $request->path(),
                    ],
                    actor: $user
                );
            }

            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
