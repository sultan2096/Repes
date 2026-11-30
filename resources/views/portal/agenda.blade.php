@extends('portal.layout')
@section('content')
<h2>{{ __('repes.portal.agenda') }}</h2>
@forelse($upcoming as $event)<div class="card"><h3>{{ $event->localizedTitle() }}</h3><p><strong>{{ $event->starts_at->format('d/m/Y H:i') }}</strong>@if($event->ends_at) → {{ $event->ends_at->format('d/m/Y H:i') }}@endif @if($event->location)· {{ $event->location }}@endif</p>@php($desc = app()->getLocale()==='en' && $event->description_en ? $event->description_en : $event->description_fr)@if($desc)<p>{!! nl2br(e($desc)) !!}</p>@endif</div>@empty<p>{{ __('repes.portal.no_events') }}</p>@endforelse
{{ $upcoming->links() }}
@if($past->isNotEmpty())<h3>{{ __('repes.portal.past_events') }}</h3>@foreach($past as $event)<p>{{ $event->starts_at->format('d/m/Y') }} — {{ $event->localizedTitle() }}</p>@endforeach@endif
@endsection
