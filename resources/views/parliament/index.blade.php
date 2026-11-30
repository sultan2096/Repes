<x-app-layout>
<x-slot name="header">{{ __('repes.ui.parliamentary_space') }}</x-slot>

<div class="space-y-6">
    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.progress_by_result') }}</h3>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($programmes as $p)
                @foreach($p->resultats as $r)
                @php $rate = $r->executionRate(); @endphp
                <div class="rounded-2xl border border-slate-100 p-4">
                    <p class="font-display text-sm font-bold text-[#0B2D4A]">{{ $r->code }}</p>
                    <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $r->label }}</p>
                    <div class="mt-3 flex items-center gap-2">
                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100" aria-hidden="true"><span class="block h-full rounded-full bg-[#128C8A]" style="width: {{ min(100, $rate ?? 0) }}%"></span></span>
                        <span class="font-display text-lg font-bold text-[#128C8A]">{{ $rate ?? 'N/A' }} %</span>
                    </div>
                </div>
                @endforeach
            @endforeach
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="r-card">
            <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.parliamentary_documents') }}</h3>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse($documents as $d)
                <li class="flex items-center justify-between gap-3 py-3">
                    <span class="truncate text-sm font-semibold text-slate-700">{{ $d->title }}</span>
                    <a class="r-link shrink-0 text-xs" href="{{ route('documents.download',$d) }}">{{ __('repes.ui.download') }}</a>
                </li>
                @empty
                <li class="r-empty mt-4">{{ __('repes.ui.no_documents') }}</li>
                @endforelse
            </ul>
        </div>

        <div class="r-card">
            <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.ui.reports') }}</h3>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse($reports as $r)
                <li class="py-3 text-sm font-semibold text-slate-700">{{ $r->title }}</li>
                @empty
                <li class="r-empty mt-4">{{ __('repes.ui.no_reports') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
</x-app-layout>
