<?php

namespace App\Services;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Events\IncidentReported;
use App\Events\IncidentStatusChanged;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every change to an incident goes through here, so the equipment status, the history
 * and the events always stay in step with the incident status.
 */
class IncidentWorkflow
{
    public function report(
        User $reporter,
        Equipment $equipment,
        IncidentType $type,
        CarbonInterface $occurredOn,
        string $description,
    ): Incident {
        return DB::transaction(function () use ($reporter, $equipment, $type, $occurredOn, $description): Incident {
            // Locking the equipment row stops two people from reporting the same equipment at once.
            $equipment = Equipment::query()->lockForUpdate()->findOrFail($equipment->id);

            if ($equipment->status === EquipmentStatus::Retired) {
                throw ValidationException::withMessages([
                    'equipment_id' => 'Ce matériel est réformé : on ne peut plus y déclarer d\'incident.',
                ]);
            }

            if ($equipment->hasActiveIncident()) {
                throw ValidationException::withMessages([
                    'equipment_id' => 'Ce matériel a déjà un incident ouvert ou en cours.',
                ]);
            }

            $incident = Incident::create([
                'equipment_id' => $equipment->id,
                'laboratory_id' => $equipment->laboratory_id,
                'reported_by' => $reporter->id,
                'type' => $type,
                'occurred_on' => $occurredOn,
                'description' => $description,
            ]);

            $equipment->status = $type->equipmentStatus();
            $equipment->save();

            $incident->updates()->create([
                'user_id' => $reporter->id,
                'to_status' => IncidentStatus::Open,
            ]);

            IncidentReported::dispatch($incident, $reporter);

            return $incident;
        });
    }

    public function start(Incident $incident, User $user, ?string $comment = null): Incident
    {
        return $this->transition($incident, $user, IncidentStatus::InProgress, $comment, allowedFrom: [IncidentStatus::Open]);
    }

    public function resolve(Incident $incident, User $user, string $resolution, EquipmentStatus $outcome): Incident
    {
        if (! in_array($outcome, EquipmentStatus::resolutionOutcomes(), true)) {
            throw ValidationException::withMessages([
                'equipment_outcome' => 'Un matériel ne peut finir qu\'en service ou réformé.',
            ]);
        }

        return $this->transition($incident, $user, IncidentStatus::Resolved, $resolution, function (Incident $incident) use ($resolution, $outcome): void {
            $incident->resolution = $resolution;
            $incident->equipment_outcome = $outcome;
            $incident->resolved_at = now();

            $incident->equipment->status = $outcome;
            $incident->equipment->save();
        });
    }

    public function close(Incident $incident, User $user, ?string $comment = null): Incident
    {
        return $this->transition($incident, $user, IncidentStatus::Closed, $comment, function (Incident $incident) use ($user): void {
            $incident->closer()->associate($user);
            $incident->closed_at = now();
        });
    }

    /**
     * The department head refuses the closure: the incident goes back to "in progress"
     * and the equipment is unavailable again.
     */
    public function reopen(Incident $incident, User $user, string $reason): Incident
    {
        return $this->transition($incident, $user, IncidentStatus::InProgress, $reason, function (Incident $incident): void {
            $incident->resolution = null;
            $incident->equipment_outcome = null;
            $incident->resolved_at = null;

            $incident->equipment->status = $incident->type->equipmentStatus();
            $incident->equipment->save();
        }, allowedFrom: [IncidentStatus::Resolved]);
    }

    public function comment(Incident $incident, User $user, string $comment): IncidentUpdate
    {
        return $incident->updates()->create([
            'user_id' => $user->id,
            'comment' => $comment,
        ]);
    }

    /**
     * @param  (callable(Incident): void)|null  $apply  extra changes saved with the new status
     * @param  list<IncidentStatus>  $allowedFrom  narrows the statuses this operation starts from;
     *                                             empty means any status allowed by the transition rules
     */
    private function transition(
        Incident $incident,
        User $user,
        IncidentStatus $to,
        ?string $comment,
        ?callable $apply = null,
        array $allowedFrom = [],
    ): Incident {
        return DB::transaction(function () use ($incident, $user, $to, $comment, $apply, $allowedFrom): Incident {
            $incident = Incident::query()->with('equipment')->lockForUpdate()->findOrFail($incident->id);
            $from = $incident->status;

            if (! $from->canTransitionTo($to) || ($allowedFrom !== [] && ! in_array($from, $allowedFrom, true))) {
                throw ValidationException::withMessages([
                    'status' => "Un incident « {$from->label()} » ne peut pas passer à « {$to->label()} ».",
                ]);
            }

            $incident->status = $to;

            if ($apply !== null) {
                $apply($incident);
            }

            $incident->save();

            $incident->updates()->create([
                'user_id' => $user->id,
                'from_status' => $from,
                'to_status' => $to,
                'comment' => $comment,
            ]);

            IncidentStatusChanged::dispatch($incident, $user, $from, $to);

            return $incident;
        });
    }
}
