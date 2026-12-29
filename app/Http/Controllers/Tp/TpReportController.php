<?php

namespace App\Http\Controllers\Tp;

use App\Enums\TpStatus;
use App\Http\Controllers\Controller;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\TpSession;
use App\Services\Audit\ActionLogger;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TpReportController extends Controller
{
    public function create(Request $request, TpSession $tpSession): View
    {
        $this->check($request, $tpSession);

        return view('tp.report', [
            'session' => $tpSession,
            'equipment' => Equipment::where('laboratory_id', $tpSession->laboratory_id)
                ->whereNotIn('status', ['lost', 'retired'])->orderBy('name')->get(),
            'consumables' => Consumable::with('unit')->where('laboratory_id', $tpSession->laboratory_id)
                ->orderBy('name')->get(),
        ]);
    }

    /** BF-TP-06 et BF-TP-07 : le rapport marque la séance comme réalisée. */
    public function store(Request $request, TpSession $tpSession, ActionLogger $logger, StockService $stock): RedirectResponse
    {
        $this->check($request, $tpSession);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
            'equipment_ids' => ['nullable', 'array'],
            'equipment_ids.*' => ['integer', 'distinct', Rule::exists('equipment', 'id')->where('laboratory_id', $tpSession->laboratory_id)],
            'consumed' => ['nullable', 'array'],
            'consumed.*' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ], ['content.required' => 'Les observations sont obligatoires.']);

        $consumed = array_filter($data['consumed'] ?? [], fn ($quantity) => (float) $quantity > 0);

        if (Consumable::where('laboratory_id', $tpSession->laboratory_id)->whereKey(array_keys($consumed))->count() !== count($consumed)) {
            throw ValidationException::withMessages(['consumed' => 'Un consommable n’appartient pas au laboratoire de la séance.']);
        }

        DB::transaction(function () use ($request, $tpSession, $data, $consumed, $stock) {
            $tpSession->report()->create(['content' => $data['content'], 'author_id' => $request->user()->id, 'submitted_at' => now()]);
            $tpSession->equipment()->sync($data['equipment_ids'] ?? []);

            foreach ($consumed as $id => $quantity) {
                // Stock insuffisant : StockService refuse et tout le rapport est annulé.
                $stock->move((int) $id, 'usage', (float) $quantity, $tpSession->id);
                $tpSession->consumables()->attach($id, ['quantity' => (float) $quantity]);
            }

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
