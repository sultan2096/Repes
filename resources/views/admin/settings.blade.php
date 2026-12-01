<x-app-layout>
<x-slot name="header">{{ __('repes.settings.title') }}</x-slot>

<div class="space-y-6">
    {{-- État des services --}}
    <x-db.card :title="__('repes.settings.health_title')">
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-100">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">PHP / Laravel</dt>
                <dd class="mt-1 font-display text-lg font-bold text-[#0B2D4A]">{{ $health['php'] }} / {{ $health['laravel'] }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-100">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('repes.settings.environment') }}</dt>
                <dd class="mt-1 font-display text-lg font-bold text-[#0B2D4A]">{{ $health['env'] }}</dd>
                <dd class="mt-1 text-xs {{ $health['debug_ok'] ? 'text-[#00853F]' : 'font-bold text-red-600' }}">{{ $health['debug'] }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-100">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('repes.settings.database') }}</dt>
                <dd class="mt-1 flex items-center gap-2 text-sm font-semibold {{ $health['db']['ok'] ? 'text-[#00853F]' : 'text-red-600' }}">
                    <span class="h-2 w-2 rounded-full {{ $health['db']['ok'] ? 'bg-[#00853F]' : 'bg-red-500' }}"></span>
                    {{ $health['db']['ok'] ? __('repes.settings.db_online') : __('repes.settings.db_offline') }}
                </dd>
                <dd class="mt-1 truncate text-xs text-slate-500">{{ $health['db']['detail'] }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-100">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">REPES AI</dt>
                <dd class="mt-1 flex items-center gap-2 text-sm font-semibold {{ $health['ai']['ok'] ? 'text-[#00853F]' : 'text-red-600' }}">
                    <span class="h-2 w-2 rounded-full {{ $health['ai']['ok'] ? 'bg-[#00853F]' : 'bg-red-500' }}"></span>
                    {{ $health['ai']['detail'] }}
                </dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-100">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Cache / Session / Queue</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-700">{{ $health['cache'] }} · {{ $health['session'] }} · {{ $health['queue'] }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-100">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('repes.settings.locale') }}</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-700">{{ strtoupper($health['locale']) }}</dd>
            </div>
        </dl>
    </x-db.card>

    {{-- Fonctionnalités actives --}}
    <x-db.card :title="__('repes.settings.features_title')" >
        <p class="mb-4 text-sm text-slate-500">{{ __('repes.settings.features_intro') }}</p>
        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($features as $flag => $enabled)
            <li class="flex items-center justify-between rounded-xl px-4 py-3 ring-1 {{ $enabled ? 'bg-[#00853F]/5 ring-[#00853F]/15' : 'bg-slate-50 ring-slate-100' }}">
                <span class="font-mono text-xs font-semibold text-slate-600">{{ $flag }}</span>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $enabled ? 'bg-[#00853F]/10 text-[#00853F]' : 'bg-slate-200 text-slate-500' }}">
                    {{ $enabled ? __('repes.settings.feature_on') : __('repes.settings.feature_off') }}
                </span>
            </li>
            @endforeach
        </ul>
    </x-db.card>

    {{-- Informations d'exploitation --}}
    <x-db.card :title="__('repes.settings.ops_title')">
        <ul class="space-y-3 text-sm text-slate-600">
            <li class="flex gap-3"><span class="mt-0.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#128C8A]"></span>{{ __('repes.settings.ops_flags') }}</li>
            <li class="flex gap-3"><span class="mt-0.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#128C8A]"></span>{{ __('repes.settings.ops_backups') }} <a href="{{ route('admin.backups.index') }}" class="font-semibold text-[#128C8A] hover:underline">{{ __('repes.nav.backups') }}</a></li>
            <li class="flex gap-3"><span class="mt-0.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#128C8A]"></span>{{ __('repes.settings.ops_audit') }} <a href="{{ route('admin.audit-logs.index') }}" class="font-semibold text-[#128C8A] hover:underline">{{ __('repes.nav.audit') }}</a></li>
        </ul>
    </x-db.card>
</div>

</x-app-layout>
