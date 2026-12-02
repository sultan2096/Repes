<x-app-layout>
<x-slot name="header">{{ __('repes.ui.users_invitations') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="rounded-xl bg-[#E31B23]/10 px-4 py-3 text-sm font-semibold text-[#E31B23]" role="alert">{{ $errors->first() }}</div>@endif

    @if(session('invitation_url'))
    <div class="rounded-2xl border-2 border-[#F2C300] bg-[#F2C300]/10 p-5" role="alert">
        <p class="font-semibold text-[#0B2D4A]">Lien d'invitation pour {{ session('invitation_email') }}</p>
        <p class="mt-1 text-sm text-slate-600">Copiez ce lien et transmettez-le à l'utilisateur (WhatsApp, SMS, e-mail manuel…) — il est valable 72 heures et ne s'affiche qu'une seule fois.</p>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <input type="text" readonly value="{{ session('invitation_url') }}" onclick="this.select()" class="w-full max-w-2xl rounded-xl border-slate-200 bg-white px-3 py-2 font-mono text-xs shadow-sm">
        </div>
    </div>
    @endif

    <div class="flex justify-end">
        <a href="{{ route('admin.users.create') }}" class="r-btn-primary">{{ __('repes.ui.invite_user') }}</a>
    </div>

    <div class="r-card !p-0 overflow-x-auto">
        <div class="px-6 pt-5">
            <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.accounts') }}</h3>
        </div>
        <table class="r-table mt-4">
            <thead><tr>
                <th>{{ __('repes.ui.name') }}</th><th>{{ __('repes.ui.email') }}</th><th>{{ __('repes.ui.role') }}</th><th>{{ __('repes.ui.two_factor') }}</th><th>{{ __('repes.ui.status') }}</th><th>{{ __('repes.ui.actions') }}</th>
            </tr></thead>
            <tbody>
                @foreach($users as $user)
                <tr>
                    <td class="font-semibold text-slate-700">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td><span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A]">{{ $user->role?->label ?? '—' }}</span></td>
                    <td>{{ $user->hasConfirmedTwoFactor() ? '✓' : '—' }}</td>
                    <td>
                        @if($user->active)<span class="r-badge bg-emerald-100 text-emerald-700">{{ __('repes.partners.active') }}</span>
                        @else<span class="r-badge bg-[#E31B23]/10 text-[#E31B23]">{{ __('repes.partners.inactive') }}</span>@endif
                    </td>
                    <td>
                        <div class="flex flex-wrap gap-3 text-xs font-semibold">
                            <a class="r-link" href="{{ route('admin.users.edit', $user) }}">{{ __('repes.ui.edit') }}</a>
                            @if($user->hasConfirmedTwoFactor())
                            <form method="POST" action="{{ route('admin.users.reset-2fa', $user) }}" data-confirm="Réinitialiser la 2FA ?">
                                @csrf @method('PATCH')
                                <button class="text-amber-600 hover:underline">{{ __('repes.ui.reset_2fa') }}</button>
                            </form>
                            @endif
                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Désactiver ce compte ?">
                                @csrf @method('DELETE')
                                <button class="text-[#E31B23] hover:underline">{{ __('repes.ui.deactivate') }}</button>
                            </form>
                            @if($user->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.force-destroy', $user) }}" data-confirm="SUPPRESSION DÉFINITIVE : le compte et son accès seront effacés sans retour possible. Confirmer ?">
                                @csrf @method('DELETE')
                                <button class="font-bold text-[#E31B23] hover:underline">{{ __('repes.ui.delete') }}</button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-6 py-4">{{ $users->links() }}</div>
    </div>

    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.pending_invitations') }}</h3>
        <ul class="mt-4 divide-y divide-slate-100 text-sm">
            @forelse($invitations as $invitation)
            <li class="flex flex-wrap items-center gap-3 py-3">
                <span class="font-semibold text-slate-700">{{ $invitation->email }}</span>
                <span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A]">{{ $invitation->role->label }}</span>
                <span class="text-xs text-slate-400">expire le {{ $invitation->expires_at->format('d/m/Y H:i') }}</span>
            </li>
            @empty
            <li class="r-empty mt-4">{{ __('repes.ui.no_pending_invitations') }}</li>
            @endforelse
        </ul>
    </div>
</div>
</x-app-layout>
