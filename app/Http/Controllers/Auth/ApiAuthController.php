<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use App\Services\Auth\LoginService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Connexion de l'API par jeton Sanctum. */
class ApiAuthController extends Controller
{
    private const TOKEN_HOURS = 8;

    /** Mêmes règles que la connexion web (blocage, message unique, journal). */
    public function login(Request $request, LoginService $service): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        $user = $service->attempt($data['email'], $data['password'], $request->ip());

        // Pas de jeton tant que le mot de passe imposé n'est pas changé (sur le web).
        abort_if($user->must_change_password, 403, 'Changez d\'abord votre mot de passe sur le site.');

        $expires = now()->addHours(self::TOKEN_HOURS);

        return response()->json([
            'token' => $user->createToken('api', ['*'], $expires)->plainTextToken,
            'expires_at' => $expires->toIso8601String(),
            'user' => $this->profile($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->profile($request->user()));
    }

    /** Révoque seulement le jeton utilisé. */
    public function logout(Request $request, ActionLogger $logger): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        $logger->record('logout', 'auth', userId: $request->user()->id);

        return response()->json(null, 204);
    }

    /** Données du compte renvoyées au client. */
    private function profile(User $user): array
    {
        return $user->only(['id', 'name', 'first_name', 'email', 'department_id'])
            + ['roles' => $user->roles()->pluck('roles.name')->all()];
    }
}
