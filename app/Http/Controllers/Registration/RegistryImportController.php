<?php

namespace App\Http\Controllers\Registration;

use App\Http\Controllers\Controller;
use App\Services\Registration\RegistryImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Import de la liste officielle par l'administrateur. */
class RegistryImportController extends Controller
{
    public function create(): View
    {
        return view('admin.registry.import', ['columns' => RegistryImportService::COLUMNS]);
    }

    public function store(Request $request, RegistryImportService $service): RedirectResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'extensions:xlsx', 'max:2048']],
            [
                'file.extensions' => 'Le fichier doit être au format .xlsx.',
                'file.max' => 'Le fichier ne doit pas dépasser 2 Mo.',
            ],
        );

        $result = $service->import($request->file('file')->getRealPath(), $request->user());

        $message = $result['created'].' personne(s) ajoutée(s), '.$result['updated'].' mise(s) à jour.';

        if ($result['mail_failures'] > 0) {
            $message .= ' '.$result['mail_failures'].' e-mail(s) non envoyé(s).';
        }

        return back()->with('status', $message);
    }
}
