<x-app-layout>
<x-slot name="header">REPES AI</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    {{-- État du service --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">État du service</h3>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Service</p>
                <p class="mt-1 font-semibold {{ $health ? 'text-emerald-600' : 'text-red-500' }}">{{ $health ? 'En ligne' : 'Hors ligne' }}</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Moteur actif</p>
                <p class="mt-1 font-semibold text-slate-700">{{ $health['engine'] ?? '—' }}</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Passages indexés</p>
                <p class="mt-1 font-semibold text-slate-700">{{ $health['chunks'] ?? '—' }}</p>
            </div>
        </div>
        @if($stats)
        <div class="mt-4 grid gap-4 sm:grid-cols-4">
            <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Requêtes</p><p class="mt-1 font-semibold text-slate-700">{{ $stats['queries'] }}</p></div>
            <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Réponses</p><p class="mt-1 font-semibold text-slate-700">{{ $stats['answers'] }}</p></div>
            <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Sans réponse</p><p class="mt-1 font-semibold text-slate-700">{{ $stats['no_answer'] }}</p></div>
            <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Erreurs</p><p class="mt-1 font-semibold text-slate-700">{{ $stats['errors'] }}</p></div>
        </div>
        @endif
    </section>

    {{-- Configuration --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">Configuration</h3>
        <form method="post" action="{{ route('admin.ai.update') }}" class="mt-4 grid max-w-xl gap-4">
            @csrf @method('PATCH')
            <label class="flex items-center gap-3 text-sm font-semibold text-slate-700">
                <input type="checkbox" name="enabled" value="1" @checked($settings['enabled'] === 'true') class="rounded border-slate-300 text-[#128C8A] focus:ring-[#128C8A]">
                Activer REPES AI sur le portail public
            </label>
            <div class="r-field">
                <label class="r-label" for="engine">Moteur IA</label>
                <select id="engine" name="engine" class="r-input">
                    <option value="extractive" @selected($settings['engine'] === 'extractive')>Extractif local (repli, sans LLM — toujours disponible)</option>
                    <option value="ollama" @selected($settings['engine'] === 'ollama')>Ollama (moteur local, nécessite le service Ollama)</option>
                    <option value="external" @selected($settings['engine'] === 'external')>API externe (configurée côté serveur uniquement)</option>
                </select>
                <p class="mt-1 text-xs text-slate-400">Le moteur réel est défini par la variable d'environnement du service — ce choix documente la configuration attendue.</p>
            </div>
            <div class="r-field">
                <label class="r-label" for="rate_limit">Limite de requêtes / minute / visiteur</label>
                <input id="rate_limit" type="number" name="rate_limit" value="{{ $settings['rate_limit'] }}" min="1" max="120" class="r-input max-w-32">
            </div>
            <div><button class="r-btn-primary">Enregistrer</button></div>
        </form>
    </section>

    {{-- Indexation --}}
    <section class="r-card">
        <h3 class="font-display text-lg font-bold text-[#0B2D4A]">Base documentaire publique</h3>
        <p class="mt-2 text-sm text-slate-500">Le corpus est reconstruit uniquement à partir des contenus publics publiés : actualités, pages, événements, documents publics, principes, programme, partenaires. Les documents internes, parlementaires et financiers ne sont jamais indexés.</p>
        <form method="post" action="{{ route('admin.ai.reindex') }}" class="mt-4">
            @csrf
            <button class="r-btn-accent">Relancer l'indexation</button>
        </form>
    </section>
</div>
</x-app-layout>
