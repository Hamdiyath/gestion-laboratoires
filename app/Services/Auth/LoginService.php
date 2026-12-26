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

    public function __construct(
        private ActionLogger $logger,
        private LoginLockout $lockout,
    ) {}

    public function attempt(string $email, string $password, ?string $ip): User
    {
        $email = mb_strtolower(trim($email));
        $ip = $ip ?? 'inconnue';

        $user = User::whereRaw('lower(email) = ?', [$email])->first();

        $remaining = $this->lockout->secondsRemaining($email, $ip);

        if ($remaining > 0) {
            $this->logger->record('login.blocked', 'auth', after: ['seconds_remaining' => $remaining], userId: $user?->id);

            throw ValidationException::withMessages(['email' => $this->blockedMessage($remaining)]);
        }

        $passwordOk = $user
            ? Hash::check($password, $user->password)
            : $this->spendTime();

        $reason = match (true) {
            $user === null => 'unknown_account',
            ! $passwordOk => 'wrong_password',
            ! $user->is_active => 'inactive_account',
            default => null,
        };

        $this->recordAttempt($email, $ip, $reason === null);

        if ($reason !== null) {
            $this->logger->record('login.failed', 'auth', after: ['reason' => $reason], userId: $user?->id);

            if ($this->lockout->accountFailures($email) === LoginLockout::ACCOUNT_ALERT_THRESHOLD) {
                $this->logger->record('login.suspicious', 'auth', after: [
                    'failures' => LoginLockout::ACCOUNT_ALERT_THRESHOLD,
                    'window_minutes' => LoginLockout::WINDOW_MINUTES,
                ], userId: $user?->id);
            }

            throw ValidationException::withMessages(['email' => self::GENERIC_ERROR]);
        }

        $user->forceFill([
            'last_login_at' => now(),
            'failed_login_attempts' => 0,
        ])->save();

        $this->logger->record('login.success', 'auth', $user, userId: $user->id);

        return $user;
    }

    private function recordAttempt(string $email, string $ip, bool $successful): void
    {
        (new LoginAttempt)->forceFill([
            'email' => $email,
            'ip_address' => $ip,
            'successful' => $successful,
            'created_at' => now(),
        ])->save();
    }

    private function blockedMessage(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return 'Trop de tentatives. Réessayez dans '.$minutes.' '.($minutes > 1 ? 'minutes' : 'minute').'.';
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
