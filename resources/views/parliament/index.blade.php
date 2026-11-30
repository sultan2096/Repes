<x-app-layout><x-slot name="header"><h2 class="font-semibold text-xl">Espace parlementaire</h2></x-slot>
<div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
<section class="bg-white p-4 rounded shadow"><h3 class="font-semibold">Avancement par résultat</h3>@foreach($programmes as $p)@foreach($p->resultats as $r)<div class="py-1">{{ $r->code }} — {{ $r->label }} : <strong>{{ $r->executionRate() ?? 'N/A' }} %</strong></div>@endforeach @endforeach</section>
<section class="bg-white p-4 rounded shadow"><h3 class="font-semibold">Documents parlementaires</h3>@forelse($documents as $d)<div class="py-1"><a class="text-[#128C8A]" href="{{ route('documents.download',$d) }}">{{ $d->title }}</a></div>@empty<p class="text-gray-500">Aucun document.</p>@endforelse</section>
<section class="bg-white p-4 rounded shadow"><h3 class="font-semibold">Rapports</h3>@forelse($reports as $r)<div class="py-1">{{ $r->title }}</div>@empty<p class="text-gray-500">Aucun rapport.</p>@endforelse</section>
</div></x-app-layout>
