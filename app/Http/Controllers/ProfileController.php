<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Jetstream\Contracts\DeletesUsers;

/**
 * Actions du profil utilisateur autonome (hors Fortify) :
 * déconnexion des autres sessions et suppression de compte.
 * Remplace les anciens composants Livewire par des formulaires simples.
 */
class ProfileController extends Controller
{
    public function destroySessions(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => __('repes.profile.password_incorrect'),
        ]);

        Auth::guard('web')->logoutOtherDevices($request->input('password'));

        if (config('session.driver') === 'database') {
            DB::table('sessions')
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('status', 'sessions-logged-out');
    }

    public function destroyAccount(Request $request, DeletesUsers $deleter)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => __('repes.profile.password_incorrect'),
        ]);

        $user = $request->user();
        Auth::guard('web')->logout();
        $deleter->delete($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
