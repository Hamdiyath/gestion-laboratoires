<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    private const ALLOWED = [
        'account.password.edit',
        'account.password.update',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->must_change_password || $request->routeIs(...self::ALLOWED)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Vous devez d\'abord changer votre mot de passe.');
        }

        return redirect()
            ->route('account.password.edit')
            ->with('warning', 'Vous devez choisir un nouveau mot de passe avant de continuer.');
    }
}
