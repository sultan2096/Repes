{{-- Administrateur REPES : supervision opérationnelle, contenus, ressources --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-db.kpi :label="__('repes.dashboard.activities_total')" :value="$d['activites_total']" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M4 5l7 7-7 7"/>' />
        <x-db.kpi :label="__('repes.dashboard.validations_pending')" :value="$d['validations_pending']" accent="{{ $d['validations_pending'] > 0 ? 'text-[#C79A00]' : 'text-slate-700' }}" iconbg="bg-[#F2C300]/15 text-[#C79A00]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>' />
        <x-db.kpi :label="__('repes.dashboard.activities_late')" :value="$d['activites_late']" accent="{{ $d['activites_late'] > 0 ? 'text-red-600' : 'text-slate-700' }}" iconbg="{{ $d['activites_late'] > 0 ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-500' }}" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>' />
        <x-db.kpi :label="__('repes.dashboard.users_active')" :value="$d['users_active']" accent="text-[#00853F]" iconbg="bg-[#00853F]/10 text-[#00853F]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/>' />
    </dl>

    {{-- Raccourcis opérationnels --}}
    <section class="flex flex-wrap gap-3">
        <a href="{{ route('activites.index') }}" class="r-btn-primary !py-2 text-sm">{{ __('repes.nav.activities') }}</a>
        <a href="{{ route('ptba.index') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.nav.ptba') }}</a>
        <a href="{{ route('meetings.index') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.nav.meetings') }}</a>
        <a href="{{ route('documents.index') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.nav.documents') }}</a>
        @if(auth()->user()->hasPermission('users.manage'))
            <a href="{{ route('admin.users.index') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.nav.users') }}</a>
        @endif
    </section>

    {{-- Vue opérationnelle du PTBA --}}
    <x-db.card :title="__('repes.dashboard.operational_progress')">
        @if($d['par_ptba']->isEmpty())
            <x-db.empty :message="__('repes.dashboard.no_ptba_data')" />
        @else
        <ul class="space-y-4">
            @foreach($d['par_ptba'] as $ligne)
            <li>
                <div class="mb-1 flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-600">{{ $ligne['title'] }}</span>
                    <span class="font-bold text-slate-500">{{ $ligne['rate'] }} % · {{ $ligne['activities_count'] }} {{ __('repes.dashboard.activities_count') }}</span>
                </div>
                <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#0B2D4A] to-[#128C8A]" style="width: {{ min(100, $ligne['rate']) }}%"></div>
                </div>
            </li>
            @endforeach
        </ul>
        @endif
    </x-db.card>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Avancements en attente --}}
        <x-db.card :title="__('repes.dashboard.pending_validations_list')" :action="__('repes.nav.validations')" :actionUrl="route('activites.index')">
            @if($d['avancements_pending']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_pending')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['avancements_pending'] as $av)
                <li class="flex items-center gap-3 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-700">{{ $av->activite?->title }}</p>
                        <p class="text-xs text-slate-400">{{ $av->author?->name }} · {{ $av->created_at?->diffForHumans() }}</p>
                    </div>
                    <span class="r-badge bg-[#F2C300]/15 text-[#C79A00]">{{ (int) $av->rate }} %</span>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Supervision des ressources --}}
        <x-db.card :title="__('repes.dashboard.resources_overview')">
            <ul class="grid grid-cols-2 gap-3">
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.nav.documents') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['documents_total'] }}</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.meetings_month') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['meetings_month'] }}</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.contact_unread') }}</p>
                    <p class="mt-1 font-display text-xl font-bold {{ $d['contact_unread'] > 0 ? 'text-red-600' : 'text-[#0B2D4A]' }}">{{ $d['contact_unread'] }}</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.reports_generated') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['reports_total'] }}</p>
                </li>
            </ul>
        </x-db.card>
    </div>
</div>
