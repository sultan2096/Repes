{{-- Super administrateur : vision globale, sécurité, audit --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-db.kpi :label="__('repes.dashboard.users')" :value="$d['users_active'] . '/' . $d['users_total']" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm14 10v-2a4 4 0 0 0-3-3.9M15 3.1a4 4 0 0 1 0 7.8"/>' />
        <x-db.kpi :label="__('repes.dashboard.users_2fa')" :value="$d['users_2fa']" accent="text-[#00853F]" iconbg="bg-[#00853F]/10 text-[#00853F]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-3.6 8-10V5l-8-3-8 3v7c0 6.4 8 10 8 10z"/>' />
        <x-db.kpi :label="__('repes.dashboard.audit_today')" :value="$d['audit_today']" accent="text-[#C79A00]" iconbg="bg-[#F2C300]/15 text-[#C79A00]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>' />
        <x-db.kpi :label="__('repes.dashboard.audit_week')" :value="$d['audit_week']" accent="text-[#128C8A]" iconbg="bg-[#128C8A]/10 text-[#128C8A]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7v-6"/>' />
    </dl>

    {{-- Raccourcis d'administration --}}
    <section class="flex flex-wrap gap-3">
        <a href="{{ route('admin.users.index') }}" class="r-btn-primary !py-2 text-sm">{{ __('repes.nav.users') }}</a>
        <a href="{{ route('admin.audit-logs.index') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.nav.audit') }}</a>
        <a href="{{ route('admin.content.index') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.nav.content') }}</a>
        <a href="{{ route('admin.ai.index') }}" class="r-btn-ghost !py-2 text-sm">REPES AI</a>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Répartition des utilisateurs par rôle --}}
        <x-db.card :title="__('repes.dashboard.users_by_role')">
            @if($d['users_by_role']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_users')" />
            @else
            @php $maxRole = max(1, $d['users_by_role']->max()); @endphp
            <ul class="space-y-3">
                @foreach($d['users_by_role'] as $label => $count)
                <li>
                    <div class="mb-1 flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-600">{{ $label }}</span>
                        <span class="font-bold text-slate-500">{{ $count }}</span>
                    </div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-[#0B2D4A]" style="width: {{ round($count / $maxRole * 100) }}%"></div>
                    </div>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Contenu de la plateforme --}}
        <x-db.card :title="__('repes.dashboard.platform_content')">
            <ul class="grid grid-cols-2 gap-3">
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.nav.documents') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['documents_total'] }}</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.portal.news') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['posts_total'] }}</p>
                </li>
            </ul>
        </x-db.card>
    </div>

    {{-- Journal d'audit récent --}}
    <x-db.card :title="__('repes.dashboard.recent_audit')" :action="__('repes.nav.audit')" :actionUrl="route('admin.audit-logs.index')">
        @if($d['audit_recent']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_audit')" />
        @else
        <div class="overflow-x-auto">
            <table class="r-table">
                <thead><tr><th>{{ __('repes.dashboard.audit_action') }}</th><th>{{ __('repes.dashboard.audit_user') }}</th><th>{{ __('repes.dashboard.audit_date') }}</th></tr></thead>
                <tbody>
                    @foreach($d['audit_recent'] as $log)
                    <tr>
                        <td class="font-mono text-xs font-semibold text-[#0B2D4A]">{{ $log->action }}</td>
                        <td class="text-xs text-slate-500">{{ $log->user?->name ?? '—' }}</td>
                        <td class="text-xs text-slate-400">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </x-db.card>
</div>
