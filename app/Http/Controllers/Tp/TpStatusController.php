<?php

namespace App\Http\Controllers\Tp;

use App\Enums\TpStatus;
use App\Http\Controllers\Controller;
use App\Models\TpSession;
use App\Services\Audit\ActionLogger;
use App\Services\Auth\AccessScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TpStatusController extends Controller
{
    public function __construct(private AccessScope $scope, private ActionLogger $logger) {}

    /** BF-TP-05 : validation par le chef de département ou de laboratoire. */
    public function approve(Request $request, TpSession $tpSession): RedirectResponse
    {
        $user = $request->user();

        abort_unless(in_array((int) $tpSession->laboratory_id, $this->scope->laboratoryIds($user), true), 404);
        abort_unless($tpSession->status === TpStatus::Planned, 409, 'Seule une séance programmée peut être validée.');

        $tpSession->update([
            'status' => TpStatus::Approved,
            'validated_by' => $user->id,
            'validated_at' => now(),
        ]);

        $this->logger->record('tp.approved', 'tp', after: ['code' => $tpSession->code]);

        return back()->with('status', "Séance {$tpSession->code} validée.");
    }

    /** BF-TP-04 et RG-TP-10 : annulation avec motif obligatoire. */
    public function cancel(Request $request, TpSession $tpSession): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            (int) $tpSession->teacher_id === $user->id
                || in_array((int) $tpSession->laboratory_id, $this->scope->laboratoryIds($user), true),
            404
        );
        abort_unless(
            in_array($tpSession->status, [TpStatus::Planned, TpStatus::Approved], true),
            409,
            'Cette séance ne peut plus être annulée.'
        );

        $data = $request->validate(
            ['cancelled_reason' => ['required', 'string', 'max:500']],
            ['cancelled_reason.required' => 'Le motif d’annulation est obligatoire.']
        );

        $tpSession->update(['status' => TpStatus::Cancelled, ...$data]);

        $this->logger->record('tp.cancelled', 'tp', after: ['code' => $tpSession->code, ...$data]);

        return back()->with('status', "Séance {$tpSession->code} annulée.");
    }
}
