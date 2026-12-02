<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\UpdateUserPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Changement de mot de passe par l'utilisateur connecté.
 * (Remplace la route de Fortify, qui supprime des jetons de réinitialisation
 * par e-mail inexistants dans cette application.)
 */
class MotDePasseController extends Controller
{
    public function update(Request $request, UpdateUserPassword $action): RedirectResponse
    {
        $action->update($request->user(), $request->only('current_password', 'password', 'password_confirmation'));
        $request->session()->regenerate();

        return redirect()->route('accueil')->with('statut', 'Mot de passe modifié.');
    }
}
