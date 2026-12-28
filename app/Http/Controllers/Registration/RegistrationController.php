<?php

namespace App\Http\Controllers\Registration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\CompleteRegistrationRequest;
use App\Services\Registration\RegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Pages publiques d'inscription. */
class RegistrationController extends Controller
{
    /** Étape 1 : saisie de l'adresse. */
    public function create(): View
    {
        return view('registration.create');
    }

    public function sendCode(Request $request, RegistrationService $service): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $email = mb_strtolower(trim($data['email']));

        $service->requestCode($email);

        return redirect()->route('registration.verify')
            ->with('status', RegistrationService::STATUS)
            ->with('registration_email', $email);
    }

    /** Étape 2 : saisie du code et du mot de passe. */
    public function verify(): View
    {
        return view('registration.verify', ['email' => session('registration_email', old('email'))]);
    }

    public function store(CompleteRegistrationRequest $request, RegistrationService $service): RedirectResponse
    {
        $service->complete($request->input('email'), $request->input('code'), $request->input('password'));

        return redirect()->route('login')->with('status', 'Inscription terminée. Vous pouvez vous connecter.');
    }
}
