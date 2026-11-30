@extends('portal.layout')
@section('content')
<h2>{{ __('repes.portal.partners') }}</h2>
<div class="grid">@forelse($partners as $partner)<div class="card"><h3>{{ $partner->organization ?: $partner->name }}</h3>@if($partner->organization)<p>{{ $partner->name }}</p>@endif</div>@empty<p>{{ __('repes.portal.no_partners') }}</p>@endforelse</div>
@endsection
