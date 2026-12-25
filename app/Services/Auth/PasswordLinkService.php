<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Notifications\AccountInvitationNotification;
use App\Services\Audit\ActionLogger;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use LogicException;

class PasswordLinkService
{
    public const RESET_BROKER = 'users';

    public const INVITATION_BROKER = 'invitations';

    public const REQUEST_STATUS = 'Si ce compte existe, un e-mail vient de lui être envoyé.';

    public const INVALID_LINK = 'Ce lien est invalide ou a expiré.';

    public function __construct(
        private ActionLogger $logger,
        private LoginLockout $lockout,
    ) {}

    /**
     * Demande de lien « mot de passe oublié ». La réponse donnée à l'utilisateur
     * est la même que le compte existe ou non ; seule la raison est journalisée.
     */
    public function requestReset(string $email): void
    {
        $user = $this->findUser($email);

        $result = match (true) {
            $user === null => 'unknown_account',
            ! $user->is_active => 'inactive_account',
            default => null,
        };

        if ($result === null) {
            $status = Password::broker(self::RESET_BROKER)->sendResetLink(['email' => $user->email]);
            $result = $status === Password::RESET_LINK_SENT ? 'sent' : 'throttled';
        }

        $this->logger->record('password.reset_requested', 'auth', after: ['result' => $result], userId: $user?->id);
    }

    /**
     * Invitation d'un compte tout juste créé (appelée par la gestion des comptes, M2).
     */
    public function sendInvitation(User $user): void
    {
        if (! $user->is_active) {
            throw new LogicException('Impossible d\'inviter un compte désactivé.');
        }

        /** @var PasswordBroker $broker */
        $broker = Password::broker(self::INVITATION_BROKER);
        $token = $broker->createToken($user);

        $user->notify(new AccountInvitationNotification($token));

        $this->logger->record('account.invited', 'users', $user);
    }

    public function resetPassword(string $brokerName, string $email, string $token, string $password): User
    {
        /** @var PasswordBroker $broker */
        $broker = Password::broker($brokerName);
        $user = $this->findUser($email);

        if ($user === null || ! $user->is_active || ! $broker->tokenExists($user, $token)) {
            throw ValidationException::withMessages(['email' => self::INVALID_LINK]);
        }

        // Contrôle fait seulement après la vérification du lien : sinon on
        // pourrait deviner un mot de passe en testant la règle « différent de l'ancien ».
        if (Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => 'Le nouveau mot de passe doit être différent de l\'ancien.']);
        }

        DB::transaction(function () use ($broker, $brokerName, $user, $token, $password) {
            $status = $broker->reset(
                ['email' => $user->email, 'password' => $password, 'token' => $token],
                function (User $account, string $newPassword) {
                    $account->forceFill([
                        'password' => $newPassword,
                        'must_change_password' => false,
                        'failed_login_attempts' => 0,
                        'locked_until' => null,
                    ])->save();
                },
            );

            if ($status !== Password::PASSWORD_RESET) {
                throw ValidationException::withMessages(['email' => self::INVALID_LINK]);
            }

            DB::table('sessions')->where('user_id', $user->id)->delete();
            $this->lockout->forget($user->email);

            $this->logger->record(
                'password.reset',
                'auth',
                $user,
                after: ['flow' => $brokerName === self::INVITATION_BROKER ? 'invitation' : 'reset'],
                critical: true,
                userId: $user->id,
            );
        });

        return $user;
    }

    private function findUser(string $email): ?User
    {
        return User::whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])->first();
    }
}
