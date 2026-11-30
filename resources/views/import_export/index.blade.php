<x-app-layout>
<x-slot name="header">{{ __('repes.ui.import_export') }}</x-slot>

<div class="mx-auto max-w-3xl space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.export_activities') }}</h3>
        <a class="r-btn-ghost mt-4" href="{{ route('import-export.activities.export') }}">{{ __('repes.ui.download_csv') }}</a>
    </div>

    @foreach([
        ['title' => __('repes.ui.import_activities'), 'hint' => __('repes.ui.import_activities_format'), 'route' => route('import-export.activities.import')],
        ['title' => __('repes.ui.import_indicators'), 'hint' => 'CSV ou Excel : resultat_id,label,unite,cible,valeur_reelle,frequence — mise à jour si le couple (resultat_id,label) existe déjà', 'route' => route('import-export.indicateurs.import')],
        ['title' => __('repes.ui.import_parliamentarians'), 'hint' => 'CSV ou Excel : email — crée une invitation avec le rôle parlementaire (doublons ignorés)', 'route' => route('import-export.parlementaires.import')],
    ] as $block)
    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ $block['title'] }}</h3>
        <p class="mt-2 text-xs text-slate-400">{{ $block['hint'] }}</p>
        <form method="post" enctype="multipart/form-data" action="{{ $block['route'] }}" class="mt-4 flex flex-wrap items-center gap-3">
            @csrf
            <input type="file" name="file" accept=".csv,.txt,.xlsx,.xls" required class="r-input max-w-sm file:mr-4 file:rounded-full file:border-0 file:bg-[#0B2D4A] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
            <button class="r-btn-primary">{{ __('repes.ui.import') }}</button>
        </form>
    </div>
    @endforeach
</div>
</x-app-layout>
