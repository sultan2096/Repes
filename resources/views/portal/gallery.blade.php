@extends('portal.layout')
@section('content')
<h2>{{ __('repes.portal.gallery') }}</h2>
<div class="grid">@forelse($items as $item)<div class="card"><img class="gal" loading="lazy" src="{{ asset('storage/'.$item->image_path) }}" alt="{{ $item->localizedTitle() }}">@if($item->title_fr)<p>{{ $item->localizedTitle() }}</p>@endif</div>@empty<p>{{ __('repes.portal.no_photos') }}</p>@endforelse</div>
@endsection
