<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\Audit\ActionLogger;
use Illuminate\Support\Facades\DB;

class PasswordChangeService
{
    public function __construct(private ActionLogger $logger) {}

    public function change(User $user, string $password, string $currentSessionId): void
    {
        DB::transaction(function () use ($user, $password, $currentSessionId) {
            $wasForced = (bool) $user->must_change_password;

            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
            ])->save();

            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();

            $user->tokens()->delete();

            $this->logger->record('password.changed', 'auth', $user, after: ['forced' => $wasForced], critical: true);
        });
    }
}
