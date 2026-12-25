<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\NewPasswordRequest;
use App\Services\Auth\PasswordLinkService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        $invitation = $request->route('flow') === 'invitation';

        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email'),
            'title' => $invitation ? 'Activer votre compte' : 'Choisir un nouveau mot de passe',
            'action' => $invitation ? route('invitation.store') : route('password.update'),
        ]);
    }

    public function store(NewPasswordRequest $request, PasswordLinkService $service): RedirectResponse
    {
        $broker = $request->route('flow') === 'invitation'
            ? PasswordLinkService::INVITATION_BROKER
            : PasswordLinkService::RESET_BROKER;

        $service->resetPassword(
            $broker,
            $request->input('email'),
            $request->input('token'),
            $request->input('password'),
        );

        return redirect()->route('login')->with('status', 'Votre mot de passe est enregistré. Vous pouvez vous connecter.');
    }
}
