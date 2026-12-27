<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Models\User;
use App\Notifications\IncidentReportedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

use function Illuminate\Support\defer;

class AlertMailer
{
    public function incidentReported(Incident $incident, User $reporter): void
    {
        $incident->loadMissing(['equipment', 'laboratory']);
        $recipients = $this->managersOf($incident->laboratory, $reporter);

        if ($recipients->isEmpty()) {
            return;
        }

        $notification = new IncidentReportedNotification(
            "Incident {$incident->code} : {$incident->equipment->name}",
            [
                trim($reporter->first_name.' '.$reporter->name).' a déclaré un incident ('.$incident->type->label().') au '.$incident->laboratory->name.'.',
                "Matériel : {$incident->equipment->name} ({$incident->equipment->inventory_code}).",
                $incident->description,
            ],
            'Voir l’incident',
            route('incidents.show', $incident),
        );

        DB::afterCommit(fn () => defer(fn () => Notification::send($recipients, $notification))->always());
    }

    /**
     * @return Collection<int, User>
     */
    private function managersOf(Laboratory $laboratory, User $except): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereKeyNot($except->id)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query
                    ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.name', RoleName::LaboratoryHead->value))
                    ->whereHas('laboratories', fn (Builder $labs) => $labs->whereKey($laboratory->id)))
                ->orWhere(fn (Builder $query) => $query
                    ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.name', RoleName::DepartmentHead->value))
                    ->where('department_id', $laboratory->department_id)))
            ->get();
    }
}
