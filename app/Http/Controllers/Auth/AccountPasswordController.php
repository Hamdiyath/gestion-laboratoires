<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\Auth\PasswordChangeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountPasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.change-password', [
            'forced' => (bool) $request->user()->must_change_password,
        ]);
    }

    public function update(ChangePasswordRequest $request, PasswordChangeService $service): RedirectResponse
    {
        $service->change($request->user(), $request->input('password'), $request->session()->getId());

        return redirect()->route('dashboard')->with('status', 'Votre mot de passe a été modifié.');
    }
}
