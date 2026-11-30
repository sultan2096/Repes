@extends('portal.layout')
@section('content')
<div class="card"><form method="get" action="{{ route('portal.search') }}"><input name="q" value="{{ $query }}" placeholder="{{ __('repes.portal.search_placeholder') }}" autofocus><button class="btn">{{ __('repes.common.search') }}</button></form></div>
@if($query !== '')
<section class="card"><h2>{{ __('repes.documents') }}</h2>@forelse($results['documents'] as $d)<p>{{ $d->title }} ({{ $d->category }})</p>@empty<p>{{ __('repes.portal.no_results') }}</p>@endforelse</section>
<section class="card"><h2>{{ __('repes.portal.news') }}</h2>@forelse($results['posts'] as $post)<p><a href="{{ route('portal.post',$post) }}">{{ $post->localizedTitle() }}</a></p>@empty<p>{{ __('repes.portal.no_results') }}</p>@endforelse</section>
@endif
@endsection
