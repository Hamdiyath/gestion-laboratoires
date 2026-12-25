<?php

namespace App\Services\Auth;

use App\Models\LoginAttempt;
use Illuminate\Support\Carbon;

class LoginLockout
{
    public const MAX_FAILURES = 5;

    public const WINDOW_MINUTES = 30;

    public const ACCOUNT_ALERT_THRESHOLD = 20;

    /**
     * Secondes restantes avant la fin du blocage du couple (e-mail, adresse réseau).
     * Retourne 0 si le couple n'est pas bloqué.
     */
    public function secondsRemaining(string $email, string $ip): int
    {
        $failures = LoginAttempt::query()
            ->where('email', $email)
            ->where('ip_address', $ip)
            ->where('successful', false)
            ->where('created_at', '>', now()->subMinutes(self::WINDOW_MINUTES));

        $lastSuccess = LoginAttempt::query()
            ->where('email', $email)
            ->where('ip_address', $ip)
            ->where('successful', true)
            ->max('created_at');

        if ($lastSuccess !== null) {
            $failures->where('created_at', '>', $lastSuccess);
        }

        if ($failures->count() < self::MAX_FAILURES) {
            return 0;
        }

        $until = Carbon::parse($failures->max('created_at'))->addMinutes(self::WINDOW_MINUTES);

        return max(0, $until->getTimestamp() - now()->getTimestamp());
    }

    /**
     * Échecs récents sur une adresse e-mail, toutes adresses réseau confondues.
     */
    public function accountFailures(string $email): int
    {
        return LoginAttempt::query()
            ->where('email', $email)
            ->where('successful', false)
            ->where('created_at', '>', now()->subMinutes(self::WINDOW_MINUTES))
            ->count();
    }

    /**
     * Lève le blocage d'une adresse e-mail après une réinitialisation réussie :
     * seules les tentatives échouées de la fenêtre en cours sont retirées.
     * Le journal des actions (action_logs) garde la trace de ces échecs.
     */
    public function forget(string $email): void
    {
        LoginAttempt::query()
            ->where('email', mb_strtolower($email))
            ->where('successful', false)
            ->where('created_at', '>', now()->subMinutes(self::WINDOW_MINUTES))
            ->delete();
    }
}
