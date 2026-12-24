<?php

namespace App\Services\Audit;

use App\Models\ActionLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class ActionLogger
{
    private const MASK = '[masqué]';

    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'temporary_password',
        'token',
        'api_key',
        'secret',
        'authorization',
    ];

    /**
     * Écrit une ligne dans le journal des actions.
     *
     * Si $critical est vrai et que l'écriture échoue, l'exception est relancée :
     * appelé dans la transaction de l'action, cela annule l'action.
     * Sinon l'échec est signalé dans les logs d'erreur et l'action continue.
     */
    public function record(
        string $action,
        string $module,
        ?Model $entity = null,
        ?array $before = null,
        ?array $after = null,
        bool $critical = false,
        ?int $userId = null,
    ): ?ActionLog {
        try {
            return ActionLog::create([
                'user_id' => $userId ?? Auth::id(),
                'action' => $action,
                'module' => $module,
                'entity_type' => $entity ? class_basename($entity) : null,
                'entity_id' => $entity?->getKey(),
                'before_values' => $before === null ? null : $this->sanitize($before),
                'after_values' => $after === null ? null : $this->sanitize($after),
                'ip_address' => request()->ip(),
                'user_agent' => $this->userAgent(),
                'request_id' => $this->requestId(),
            ]);
        } catch (Throwable $e) {
            if ($critical) {
                throw $e;
            }

            report($e);

            return null;
        }
    }

    /**
     * Remplace les valeurs sensibles par un masque, à tous les niveaux.
     */
    public function sanitize(array $values): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $clean[$key] = self::MASK;
            } elseif (is_array($value)) {
                $clean[$key] = $this->sanitize($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private function isSensitive(string $key): bool
    {
        $key = strtolower($key);

        return in_array($key, self::SENSITIVE_KEYS, true) || str_ends_with($key, '_token');
    }

    private function userAgent(): ?string
    {
        $agent = request()->userAgent();

        return $agent ? Str::limit($agent, 255, '') : null;
    }

    private function requestId(): string
    {
        $request = request();

        if (! $request->attributes->has('request_id')) {
            $request->attributes->set('request_id', (string) Str::uuid());
        }

        return $request->attributes->get('request_id');
    }
}
