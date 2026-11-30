@extends('portal.layout')
@section('content')
<section class="card"><h2>{{ __('repes.documents') }}</h2>@forelse($documents as $d)<p>{{ $d->title }} ({{ $d->category }})</p>@empty<p>{{ __('repes.portal.no_documents') }}</p>@endforelse{{ $documents->links() }}</section>
<section class="card"><h2>{{ __('repes.reports') }}</h2>@forelse($reports as $r)<p>{{ $r->title }} — {{ $r->generated_at?->format('d/m/Y') }}</p>@empty<p>{{ __('repes.portal.no_reports') }}</p>@endforelse</section>
@endsection
