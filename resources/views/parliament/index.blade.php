<x-app-layout><x-slot name="header"><h2 class="font-semibold text-xl">{{ __('repes.ui.parliamentary_space') }}</h2></x-slot>
<div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
<section class="bg-white p-4 rounded shadow"><h3 class="font-semibold">{{ __('repes.ui.progress_by_result') }}</h3>@foreach($programmes as $p)@foreach($p->resultats as $r)<div class="py-1">{{ $r->code }} — {{ $r->label }} : <strong>{{ $r->executionRate() ?? 'N/A' }} %</strong></div>@endforeach @endforeach</section>
<section class="bg-white p-4 rounded shadow"><h3 class="font-semibold">{{ __('repes.ui.parliamentary_documents') }}</h3>@forelse($documents as $d)<div class="py-1"><a class="text-[#128C8A]" href="{{ route('documents.download',$d) }}">{{ $d->title }}</a></div>@empty<p class="text-gray-500">{{ __('repes.ui.no_documents') }}</p>@endforelse</section>
<section class="bg-white p-4 rounded shadow"><h3 class="font-semibold">{{ __('repes.ui.reports') }}</h3>@forelse($reports as $r)<div class="py-1">{{ $r->title }}</div>@empty<p class="text-gray-500">{{ __('repes.ui.no_reports') }}</p>@endforelse</section>
</div></x-app-layout>
