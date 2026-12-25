<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function __construct(private ActionLogger $logger) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && $user->is_active && $this->hasAnyRole($user, $roles)) {
            return $next($request);
        }

        $this->logger->record('access.denied', 'access', after: [
            'route' => $request->route()?->getName() ?? $request->path(),
            'method' => $request->method(),
            'required_roles' => $roles,
        ]);

        abort(403, 'Accès refusé.');
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function hasAnyRole(User $user, array $roles): bool
    {
        foreach ($roles as $name) {
            $role = RoleName::tryFrom($name);

            if ($role !== null && $user->hasRole($role)) {
                return true;
            }
        }

        return false;
    }
}
