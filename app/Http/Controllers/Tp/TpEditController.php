<?php

namespace App\Http\Controllers\Tp;

use App\Enums\TpStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tp\StoreTpSessionRequest;
use App\Models\Classe;
use App\Models\Laboratory;
use App\Models\TpSession;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use App\Services\Auth\AccessScope;
use App\Services\Tp\PlannableResources;
use App\Services\Tp\TpScheduler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TpEditController extends Controller
{
    public function __construct(private AccessScope $scope) {}

    /** BF-TP-04 */
    public function edit(Request $request, TpSession $tpSession): View
    {
        $this->checkEditable($request->user(), $tpSession);

        return $this->form($request->user(), $tpSession, true);
    }

    /** BF-TP-11 : formulaire prérempli, la disponibilité est recontrôlée à l'enregistrement. */
    public function duplicate(Request $request, TpSession $tpSession): View
    {
        abort_unless((int) $tpSession->teacher_id === $request->user()->id, 404);

        return $this->form($request->user(), $tpSession, false);
    }

    public function update(StoreTpSessionRequest $request, TpSession $tpSession, TpScheduler $scheduler, ActionLogger $logger): RedirectResponse
    {
        $user = $request->user();
        $this->checkEditable($user, $tpSession);
        $data = $request->sessionData();

        abort_unless(in_array((int) $data['classe_id'], $this->scope->classeIds($user), true), 404);
        abort_unless(Laboratory::whereKey($data['laboratory_id'])
            ->where('department_id', $user->department_id)->where('is_active', true)->exists(), 404);

        $scheduler->schedule(
            [...$data, 'filiere_id' => Classe::findOrFail($data['classe_id'])->filiere_id],
            $user->id,
            $tpSession
        );
        $request->syncPlanned($tpSession);

        $logger->record('tp.updated', 'tp', after: ['code' => $tpSession->code]);

        return redirect()->route('tp-sessions.index')->with('status', "Séance {$tpSession->code} modifiée.");
    }

    private function form(User $user, TpSession $session, bool $editing): View
    {
        $laboratories = Laboratory::where('department_id', $user->department_id)
            ->where('is_active', true)->orderBy('name')->get();

        return view('tp.create', [
            'session' => $session,
            'editing' => $editing,
            'laboratories' => $laboratories,
            'classes' => Classe::whereIn('id', $this->scope->classeIds($user))
                ->where('is_active', true)->orderBy('name')->get(),
        ] + PlannableResources::forForm($laboratories->modelKeys()));
    }

    private function checkEditable(User $user, TpSession $session): void
    {
        abort_unless((int) $session->teacher_id === $user->id, 404);
        abort_unless(
            in_array($session->status, [TpStatus::Planned, TpStatus::Approved], true),
            409,
            'Cette séance ne peut plus être modifiée.'
        );
    }
}
