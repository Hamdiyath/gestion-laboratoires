<?php

namespace App\Services\Reports;

use App\Enums\RoleName;
use App\Models\Laboratory;
use App\Models\TpSession;
use App\Models\User;
use App\Services\Auth\AccessScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportScope
{
    public function __construct(private AccessScope $scope) {}

    public function laboratories(User $user): Collection
    {
        return Laboratory::whereIn('id', $this->scope->laboratoryIds($user))->orderBy('name')->get();
    }

    /** Laboratoires du compte, réduits à celui choisi. Un laboratoire hors périmètre ne donne rien. */
    public function labIds(User $user, mixed $selected = null): array
    {
        $ids = $this->scope->laboratoryIds($user);

        return $selected ? array_values(array_intersect($ids, [(int) $selected])) : $ids;
    }

    /** Mêmes droits que le planning des TP. */
    public function sessions(User $user, mixed $laboratory = null): Builder
    {
        return TpSession::query()
            ->where(function (Builder $query) use ($user) {
                $query->whereIn('laboratory_id', $this->scope->laboratoryIds($user));

                if ($user->hasRole(RoleName::Teacher)) {
                    $query->orWhere('teacher_id', $user->id);
                }

                if ($user->hasRole(RoleName::ClassHead)) {
                    $query->orWhereIn('classe_id', $this->scope->classeIds($user));
                }
            })
            ->when($laboratory, fn (Builder $query) => $query->where('laboratory_id', $laboratory));
    }
}
