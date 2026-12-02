<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users' => User::with('role')->latest()->paginate(20),
            'invitations' => Invitation::with('role')->whereNull('accepted_at')->latest()->paginate(10),
        ]);
    }

    public function create()
    {
        return view('admin.users.create', ['roles' => Role::orderBy('label')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['required', Rule::exists('roles', 'id')],
        ]);

        Invitation::where('email', mb_strtolower($data['email']))
            ->whereNull('accepted_at')
            ->update(['expires_at' => now()]);

        [$invitation, $token] = Invitation::issue($data['email'], $data['role_id'], $request->user()->id);

        Notification::route('mail', $data['email'])->notify(new UserInvitationNotification($token));
        AuditLogger::record('user.invited', $invitation, ['email' => $data['email'], 'role_id' => $data['role_id']]);

        // Lien affiché dans l'interface : indispensable tant que le SMTP n'est pas configuré,
        // et utile ensuite comme canal de secours (copie manuelle, WhatsApp…).
        $invitationUrl = route('register', ['token' => $token]);

        return redirect()->route('admin.users.index')
            ->with('status', 'Invitation créée. Elle expire dans 72 heures.')
            ->with('invitation_url', $invitationUrl)
            ->with('invitation_email', $data['email']);
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'user' => $user->load('role', 'extraPermissions'),
            'roles' => Role::orderBy('label')->get(),
            'permissions' => Permission::orderBy('module')->orderBy('code')->get()->groupBy('module'),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'active' => ['boolean'],
            'locale' => ['required', Rule::in(['fr', 'en'])],
            'permissions' => ['array'],
            'permissions.*' => [Rule::exists('permissions', 'id')],
        ]);

        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403);
        }

        $user->update([
            'name' => $data['name'],
            'role_id' => $data['role_id'],
            'active' => $request->boolean('active'),
            'locale' => $data['locale'],
        ]);
        $user->extraPermissions()->sync($data['permissions'] ?? []);

        AuditLogger::record('user.updated', $user, ['role_id' => $data['role_id'], 'active' => $request->boolean('active')]);

        return redirect()->route('admin.users.index')->with('status', 'Utilisateur mis à jour.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Vous ne pouvez pas désactiver votre propre compte.');

        $user->forceFill(['active' => false])->save();
        $user->delete();
        AuditLogger::record('user.soft_deleted', $user);

        return back()->with('status', 'Compte désactivé et placé en corbeille.');
    }

    public function forceDestroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Vous ne pouvez pas supprimer votre propre compte.');

        // Protection du dernier super administrateur actif
        if ($user->role?->code === 'super_admin') {
            $otherSuperAdmins = User::where('id', '!=', $user->id)
                ->whereHas('role', fn ($q) => $q->where('code', 'super_admin'))
                ->where('active', true)
                ->count();
            abort_if($otherSuperAdmins === 0, 422, 'Impossible de supprimer le dernier super administrateur actif.');
        }

        try {
            $email = $user->email;
            $user->forceDelete();
            AuditLogger::record('user.deleted_permanently', null, ['email' => $email]);
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withErrors('Suppression impossible : ce compte est lié à des données (activités, documents…). Désactivez-le plutôt.');
        }

        return back()->with('status', 'Compte supprimé définitivement.');
    }

    public function resetTwoFactor(User $user)
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogger::record('user.two_factor_reset_by_admin', $user);

        return back()->with('status', 'Double authentification réinitialisée.');
    }
}
