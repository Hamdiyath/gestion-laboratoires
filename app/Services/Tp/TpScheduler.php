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
     * Les droits du demandeur sont à vérifier avant l'appel.
     */
    public function schedule(array $data, int $authorId): TpSession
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

        return DB::transaction(function () use ($data, $authorId, $date, $start, $end) {
            // Le verrou sur le laboratoire empêche deux programmations simultanées.
            Laboratory::whereKey($data['laboratory_id'])->lockForUpdate()->firstOrFail();

            // RG-TP-02 : pas de chevauchement dans un même laboratoire
            $overlap = TpSession::where('laboratory_id', $data['laboratory_id'])
                ->whereDate('date', $date)
                ->where('status', '!=', TpStatus::Cancelled->value)
                ->where('start_time', '<', $end->format('H:i:s'))
                ->where('end_time', '>', $start->format('H:i:s'))
                ->exists();

            if ($overlap) {
                $this->fail('start_time', 'Le laboratoire est déjà occupé sur ce créneau.');
            }

            $session = TpSession::create([
                ...$data,
                'date' => $date,
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
                'code' => (string) Str::uuid(),
                'status' => TpStatus::Planned,
                'created_by' => $authorId,
            ]);

            $session->update(['code' => sprintf('TP-%s-%04d', substr($date, 0, 4), $session->id)]);

            return $session;
        });
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
