<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Rights from section 3 of the work-split document: everyone may report and follow incidents
 * in their scope, lab technicians and administrators handle them, the department head
 * validates (or refuses) the closure.
 */
class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Incidents of other laboratories answer 404 so their existence is not revealed.
     */
    public function view(User $user, Incident $incident): Response
    {
        return $user->canAccess($incident->laboratory)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Whether the equipment belongs to the user's scope is checked by the request validation.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Take charge of an incident and mark it as resolved.
     */
    public function handle(User $user, Incident $incident): bool
    {
        return $user->isAdmin() || $user->worksIn($incident->laboratory);
    }

    /**
     * Validate the closure of a resolved incident, or send it back to "in progress".
     */
    public function review(User $user, Incident $incident): bool
    {
        return $user->isAdmin() || $user->headsDepartmentOf($incident->laboratory);
    }

    public function comment(User $user, Incident $incident): bool
    {
        return $user->canAccess($incident->laboratory);
    }
}
