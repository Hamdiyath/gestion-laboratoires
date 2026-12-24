<?php

namespace App\Services\Auth;

use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginService
{
    public const GENERIC_ERROR = 'Identifiants incorrects.';

    public function __construct(private ActionLogger $logger) {}

    public function attempt(string $email, string $password, ?string $ip): User
    {
        $email = mb_strtolower(trim($email));

        $user = User::whereRaw('lower(email) = ?', [$email])->first();

        $passwordOk = $user
            ? Hash::check($password, $user->password)
            : $this->spendTime();

        $reason = match (true) {
            $user === null => 'unknown_account',
            ! $passwordOk => 'wrong_password',
            ! $user->is_active => 'inactive_account',
            default => null,
        };

        LoginAttempt::create([
            'email' => $email,
            'ip_address' => $ip ?? 'inconnue',
            'successful' => $reason === null,
        ]);

        if ($reason !== null) {
            $this->logger->record('login.failed', 'auth', after: ['reason' => $reason], userId: $user?->id);

            throw ValidationException::withMessages(['email' => self::GENERIC_ERROR]);
        }

        $user->forceFill([
            'last_login_at' => now(),
            'failed_login_attempts' => 0,
        ])->save();

        $this->logger->record('login.success', 'auth', $user, userId: $user->id);

        return $user;
    }

    /**
     * Même coût de calcul qu'une vraie vérification, pour ne pas révéler
     * par le temps de réponse qu'une adresse n'existe pas.
     */
    private function spendTime(): bool
    {
        Hash::make(Str::random(16));

        return false;
    }
}
