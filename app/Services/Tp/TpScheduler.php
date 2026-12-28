<?php

namespace App\Services\Tp;

use App\Enums\TpStatus;
use App\Models\Classe;
use App\Models\Laboratory;
use App\Models\TpSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TpScheduler
{
    /**
     * Crée une séance, ou modifie celle qui est fournie.
     * Les droits du demandeur sont à vérifier avant l'appel.
     */
    public function schedule(array $data, int $authorId, ?TpSession $session = null): TpSession
    {
        $start = Carbon::parse($data['start_time']);
        $end = Carbon::parse($data['end_time']);
        $date = Carbon::parse($data['date'])->toDateString();

        // RG-TP-05 : au moins trente minutes
        if ($end->lessThan($start->copy()->addMinutes(30))) {
            $this->fail('end_time', 'La séance doit durer au moins trente minutes.');
        }

        // RG-TP-06 : date du jour ou date future
        if ($date < now('Africa/Porto-Novo')->toDateString()) {
            $this->fail('date', 'La date ne peut pas être passée.');
        }

        if (! Classe::whereKey($data['classe_id'])->where('filiere_id', $data['filiere_id'])->exists()) {
            $this->fail('classe_id', 'Cette classe n’appartient pas à la filière choisie.');
        }

        return DB::transaction(function () use ($data, $authorId, $date, $start, $end, $session) {
            // Le verrou sur le laboratoire empêche deux programmations simultanées.
            Laboratory::whereKey($data['laboratory_id'])->lockForUpdate()->firstOrFail();

            // RG-TP-02 : pas de chevauchement dans un même laboratoire
            $overlap = TpSession::where('laboratory_id', $data['laboratory_id'])
                ->when($session, fn ($query) => $query->whereKeyNot($session->id))
                ->whereDate('date', $date)
                ->where('status', '!=', TpStatus::Cancelled->value)
                ->where('start_time', '<', $end->format('H:i:s'))
                ->where('end_time', '>', $start->format('H:i:s'))
                ->exists();

            if ($overlap) {
                $this->fail('start_time', 'Le laboratoire est déjà occupé sur ce créneau.');
            }

            $values = [
                ...$data,
                'date' => $date,
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
            ];

            if ($session) {
                // Une séance modifiée doit être validée de nouveau.
                $session->update([...$values, 'status' => TpStatus::Planned, 'validated_by' => null, 'validated_at' => null]);

                return $session;
            }

            $created = TpSession::create([
                ...$values,
                'code' => (string) Str::uuid(),
                'status' => TpStatus::Planned,
                'created_by' => $authorId,
            ]);

            $created->update(['code' => sprintf('TP-%s-%04d', substr($date, 0, 4), $created->id)]);

            return $created;
        });
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
