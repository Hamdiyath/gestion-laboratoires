<?php

namespace App\Http\Controllers\Tp;

use App\Enums\TpStatus;
use App\Http\Controllers\Controller;
use App\Models\TpSession;
use App\Services\Audit\ActionLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TpReportController extends Controller
{
    public function create(Request $request, TpSession $tpSession): View
    {
        $this->check($request, $tpSession);

        return view('tp.report', ['session' => $tpSession]);
    }

    /** BF-TP-06 et BF-TP-07 : le rapport marque la séance comme réalisée. */
    public function store(Request $request, TpSession $tpSession, ActionLogger $logger): RedirectResponse
    {
        $this->check($request, $tpSession);

        $data = $request->validate(
            ['content' => ['required', 'string', 'max:5000']],
            ['content.required' => 'Les observations sont obligatoires.']
        );

        DB::transaction(function () use ($request, $tpSession, $data) {
            $tpSession->report()->create([...$data, 'author_id' => $request->user()->id, 'submitted_at' => now()]);
            $tpSession->update(['status' => TpStatus::Completed]);
        });

        $logger->record('tp.report_submitted', 'tp', after: ['code' => $tpSession->code]);

        return redirect()->route('tp-sessions.history')->with('status', "Rapport de {$tpSession->code} enregistré.");
    }

    private function check(Request $request, TpSession $tpSession): void
    {
        abort_unless((int) $tpSession->teacher_id === $request->user()->id, 404);
        abort_unless($tpSession->status === TpStatus::Approved, 409, 'Seule une séance validée peut recevoir un rapport.');
        abort_if($tpSession->date->toDateString() > now('Africa/Porto-Novo')->toDateString(), 409, 'La séance n’a pas encore eu lieu.');
    }
}
