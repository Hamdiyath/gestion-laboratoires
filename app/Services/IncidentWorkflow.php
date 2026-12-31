<?php

namespace App\Services;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Events\IncidentReported;
use App\Events\IncidentStatusChanged;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place where an incident is reported, resolved or reopened. Two states
 * (RG-INC-06); intermediate steps are lines of the incident history.
 */
class IncidentWorkflow
{
    public function __construct(
        private ActionLogger $logger,
        private CodeGenerator $codes,
        private AttachmentStore $attachments,
        private AlertMailer $mailer,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $pictures
     */
    public function report(
        User $reporter,
        Equipment $equipment,
        IncidentType $type,
        CarbonInterface $occurredOn,
        string $description,
        IncidentSeverity $severity = IncidentSeverity::Medium,
        array $pictures = [],
    ): Incident {
        return DB::transaction(function () use ($reporter, $equipment, $type, $occurredOn, $description, $severity, $pictures): Incident {
            $equipment = Equipment::query()->lockForUpdate()->findOrFail($equipment->id);

            if ($equipment->status === EquipmentStatus::Retired->value) {
                throw ValidationException::withMessages([
                    'equipment_id' => 'Ce matériel est réformé : on ne peut plus y déclarer d\'incident.',
                ]);
            }

            $this->assertNoOtherUnresolved($equipment, 'equipment_id');

            $incident = Incident::create([
                'code' => $this->codes->next(CodeGenerator::INCIDENT),
                'equipment_id' => $equipment->id,
                'laboratory_id' => $equipment->laboratory_id,
                'reported_by' => $reporter->id,
                'type' => $type,
                'severity' => $severity,
                'occurred_on' => $occurredOn,
                'description' => $description,
            ]);
            $this->attachments->attach($incident, $pictures, $reporter);
            $this->applyTypeToEquipment($incident, $equipment, $reporter, 'déclaré');

            $incident->updates()->create([
                'user_id' => $reporter->id,
                'update_type' => 'status_change',
                'to_status' => IncidentStatus::Unresolved,
            ]);
            $this->logger->record('incident.reported', 'incidents', $incident, after: [
                'code' => $incident->code,
                'type' => $type->value,
                'severity' => $severity->value,
                'occurred_on' => $occurredOn->toDateString(),
                'equipment_id' => $equipment->id,
            ], userId: $reporter->id);
            IncidentReported::dispatch($incident, $reporter);
            $this->mailer->incidentReported($incident, $reporter);

            return $incident;
        });
    }

    /**
     * BF-INC-05 and BF-INC-07: the outcome decides whether the equipment comes back or is retired.
     */
    public function resolve(Incident $incident, User $user, string $resolution, EquipmentStatus $outcome): Incident
    {
        if (! in_array($outcome, EquipmentStatus::resolutionOutcomes(), true)) {
            throw ValidationException::withMessages([
                'equipment_outcome' => 'Un matériel ne peut finir qu\'en service ou réformé.',
            ]);
        }

        return $this->transition($incident, $user, IncidentStatus::Resolved, 'status_change', $resolution, function (Incident $incident) use ($resolution, $outcome, $user): void {
            $incident->forceFill([
                'resolution' => $resolution,
                'equipment_outcome' => $outcome,
                'resolved_at' => now(),
                'resolved_by' => $user->id,
            ]);
            $this->changeEquipmentStatus($incident->equipment, $outcome, $user, "Incident {$incident->code} résolu");
        });
    }

    /**
     * BF-INC-06: the problem is back. The former resolution stays in the history.
     */
    public function reopen(Incident $incident, User $user, string $reason): Incident
    {
        return $this->transition($incident, $user, IncidentStatus::Unresolved, 'reopening', $reason, function (Incident $incident) use ($user, $reason): void {
            $this->assertNoOtherUnresolved($incident->equipment, 'status', $incident->id);
            $incident->forceFill([
                'resolution' => null,
                'equipment_outcome' => null,
                'resolved_at' => null,
                'resolved_by' => null,
                'reopened_at' => now(),
                'reopen_reason' => $reason,
            ]);
            $this->applyTypeToEquipment($incident, $incident->equipment, $user, 'rouvert');
        });
    }

    /**
     * BF-INC-04: a comment or an intermediate action, without any change of state.
     */
    public function comment(Incident $incident, User $user, string $comment, bool $isAction = false): IncidentUpdate
    {
        $update = $incident->updates()->create([
            'user_id' => $user->id,
            'update_type' => $isAction ? 'action' : 'comment',
            'comment' => $comment,
        ]);
        $this->logger->record($isAction ? 'incident.action_added' : 'incident.commented', 'incidents', $incident, userId: $user->id);

        return $update;
    }

    /**
     * RG-INC-05: one unresolved incident per equipment; new facts go to the existing one.
     */
    private function assertNoOtherUnresolved(Equipment $equipment, string $field, ?int $exceptIncidentId = null): void
    {
        $existing = Incident::query()
            ->where('equipment_id', $equipment->id)
            ->unresolved()
            ->when($exceptIncidentId, fn ($query, int $id) => $query->whereKeyNot($id))
            ->first();

        if ($existing !== null) {
            throw ValidationException::withMessages([
                $field => "Ce matériel a déjà un incident non résolu ({$existing->code}). Ajoutez un commentaire à cet incident.",
            ]);
        }
    }

    private function applyTypeToEquipment(Incident $incident, Equipment $equipment, User $user, string $verb): void
    {
        $status = $incident->type->equipmentStatus();

        if ($status !== null) {
            $this->changeEquipmentStatus($equipment, $status, $user, "Incident {$incident->code} {$verb}");
        }
    }

    private function changeEquipmentStatus(Equipment $equipment, EquipmentStatus $to, User $user, string $reason): void
    {
        $from = (string) $equipment->status;

        if ($from === $to->value) {
            return;
        }

        $equipment->update(['status' => $to->value]);
        $this->logger->record('status_changed', 'inventory', $equipment,
            before: ['status' => $from],
            after: ['status' => $to->value, 'reason' => $reason],
            userId: $user->id,
        );
    }

    /**
     * @param  callable(Incident): void  $apply
     */
    private function transition(Incident $incident, User $user, IncidentStatus $to, string $updateType, string $comment, callable $apply): Incident
    {
        return DB::transaction(function () use ($incident, $user, $to, $updateType, $comment, $apply): Incident {
            $incident = Incident::query()->with('equipment')->lockForUpdate()->findOrFail($incident->id);
            $from = $incident->status;

            if ($from === $to) {
                throw ValidationException::withMessages(['status' => "Cet incident est déjà « {$to->label()} »."]);
            }

            $apply($incident);
            $incident->forceFill(['status' => $to])->save();
            $incident->updates()->create([
                'user_id' => $user->id,
                'update_type' => $updateType,
                'from_status' => $from,
                'to_status' => $to,
                'comment' => $comment,
            ]);
            $this->logger->record('incident.status_changed', 'incidents', $incident,
                before: ['status' => $from->value],
                after: ['status' => $to->value],
                userId: $user->id,
            );
            IncidentStatusChanged::dispatch($incident, $user, $from, $to);

            return $incident;
        });
    }
}
