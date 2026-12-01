<x-app-layout>
<x-slot name="header">{{ __('repes.ui.indicators') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="r-card flex flex-wrap items-center gap-4">
        <form method="get" action="{{ route('indicateurs.index') }}" class="flex flex-wrap items-center gap-3">
            <label class="r-label" for="resultat_id">{{ __('repes.ui.result') }}</label>
            <select id="resultat_id" name="resultat_id" class="r-input">
                <option value="">{{ __('repes.ui.all') }}</option>
                @foreach($resultats as $r)<option value="{{ $r->id }}" @selected(request('resultat_id') == $r->id)>{{ $r->programme?->title }} — {{ $r->code }} : {{ $r->label }}</option>@endforeach
            </select>
            <button class="r-btn-ghost">{{ __('repes.ui.filter') }}</button>
        </form>
        @if($canManage)
        <a class="r-btn-primary ml-auto" href="{{ route('indicateurs.create') }}">{{ __('repes.ui.create') }}</a>
        @endif
    </div>

    <div class="r-card divide-y divide-slate-100 !p-0 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('repes.ui.indicator') }}</th>
                    <th class="px-4 py-3">{{ __('repes.ui.unit') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('repes.ui.baseline') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('repes.ui.target') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('repes.ui.actual') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('repes.ui.rate') }}</th>
                    <th class="px-4 py-3">{{ __('repes.ui.frequency') }}</th>
                    @if($canManage)<th class="px-4 py-3"></th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse($indicateurs as $ind)
                @php $rate = $ind->achievementRate(); @endphp
                <tr class="transition hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <span class="font-semibold text-[#0B2D4A]">{{ $ind->label }}</span>
                        <span class="block text-xs text-slate-400">{{ $ind->resultat?->programme?->title }} — {{ $ind->resultat?->code }}</span>
                    </td>
                    <td class="px-4 py-3 text-slate-500">{{ $ind->unit ?? '—' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums text-slate-500">{{ $ind->baseline ?? '—' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums font-semibold">{{ $ind->target }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $ind->actual ?? '—' }}</td>
                    <td class="px-4 py-3 text-right">
                        @if($rate === null)
                            <span class="text-slate-400">—</span>
                        @else
                            <span class="inline-flex items-center gap-2">
                                <span class="h-1.5 w-16 rounded-full bg-slate-200 overflow-hidden" aria-hidden="true">
                                    <span class="block h-full rounded-full {{ $rate >= 100 ? 'bg-[#00853F]' : ($rate >= 60 ? 'bg-[#F2C300]' : 'bg-[#B3261E]') }}" style="width: {{ min(100, $rate) }}%"></span>
                                </span>
                                <span class="tabular-nums font-semibold {{ $rate >= 100 ? 'text-[#00853F]' : ($rate >= 60 ? 'text-[#B45309]' : 'text-[#B3261E]') }}">{{ number_format($rate, 0, ',', ' ') }} %</span>
                            </span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-slate-500">{{ $ind->frequency ?? '—' }}</td>
                    @if($canManage)
                    <td class="px-4 py-3 text-right">
                        <a class="text-sm font-semibold text-[#128C8A] hover:underline" href="{{ route('indicateurs.edit', $ind) }}">{{ __('repes.ui.edit') }}</a>
                    </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $canManage ? 8 : 7 }}" class="px-4 py-10 text-center text-slate-400">{{ __('repes.ui.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $indicateurs->links() }}
</div>
</x-app-layout>
