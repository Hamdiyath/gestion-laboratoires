<?php

namespace App\Services\Registration;

use App\Enums\RoleName;
use App\Models\RegistryEntry;
use App\Models\User;
use App\Notifications\RegistrationOtpNotification;
use App\Services\Accounts\AccountService;
use App\Services\Audit\ActionLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Auto-inscription : demande du code, puis création du compte. */
class RegistrationService
{
    public const OTP_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    public const STATUS = 'Si cette adresse figure sur la liste, un code vient de lui être envoyé.';

    public const INVALID = 'Code incorrect ou expiré.';

    public function __construct(
        private ActionLogger $logger,
        private AccountService $accounts,
    ) {}

    /** Envoie un code si l'adresse est sur la liste. Ne dit jamais si elle y est. */
    public function requestCode(string $email): void
    {
        $entry = RegistryEntry::where('email', $email)->whereNull('user_id')->first();

        if ($entry === null || User::whereRaw('lower(email) = ?', [$email])->exists()) {
            return;
        }

        if ($entry->otp_sent_at?->gt(now()->subSeconds(self::RESEND_SECONDS))) {
            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $entry->forceFill(['otp_hash' => Hash::make($code), 'otp_sent_at' => now(), 'otp_attempts' => 0])->save();

        try {
            Notification::route('mail', $email)->notify(new RegistrationOtpNotification($code, self::OTP_MINUTES));
            $this->logger->record('registration.code_sent', 'auth', $entry);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Vérifie le code et crée le compte avec le rôle et les affectations de la liste. */
    public function complete(string $email, string $code, string $password): User
    {
        $user = DB::transaction(function () use ($email, $code, $password) {
            $entry = RegistryEntry::where('email', $email)->whereNull('user_id')->lockForUpdate()->first();

            if ($entry === null || $entry->otp_hash === null
                || $entry->otp_sent_at->lte(now()->subMinutes(self::OTP_MINUTES))
                || $entry->otp_attempts >= self::MAX_ATTEMPTS
                || User::whereRaw('lower(email) = ?', [$email])->exists()) {
                return null;
            }

            if (! Hash::check($code, $entry->otp_hash)) {
                // On sort sans exception pour que l'essai raté reste compté.
                $entry->increment('otp_attempts');

                return null;
            }

            $user = $this->accounts->create([
                'name' => $entry->name,
                'first_name' => $entry->first_name,
                'email' => $entry->email,
                'phone' => $entry->phone,
                'department_id' => $entry->department_id,
                'roles' => [RoleName::Teacher->value],
                'filiere_ids' => $entry->filiere_ids,
                'classe_ids' => $entry->classe_ids,
            ], User::findOrFail($entry->imported_by));

            // La personne a choisi son mot de passe : aucun changement imposé.
            $user->forceFill(['password' => $password, 'must_change_password' => false])->save();
            $entry->forceFill(['user_id' => $user->id, 'otp_hash' => null])->save();

            $this->logger->record('registration.completed', 'auth', $user, critical: true, userId: $user->id);

            return $user;
        });

        if ($user === null) {
            throw ValidationException::withMessages(['code' => self::INVALID]);
        }

        return $user;
    }
}
