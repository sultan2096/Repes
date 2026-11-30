@extends('portal.layout')
@section('content')
<h2>{{ __('repes.portal.news') }}</h2>
<div class="grid">@forelse($posts as $post)<div class="card"><h3><a href="{{ route('portal.post',$post) }}">{{ $post->localizedTitle() }}</a></h3><p class="meta">{{ $post->published_at?->format('d/m/Y') }}</p><p>{{ Str::limit(app()->getLocale()==='en' && $post->body_en ? $post->body_en : $post->body_fr, 180) }}</p></div>@empty<p>{{ __('repes.portal.no_news') }}</p>@endforelse</div>
{{ $posts->links() }}
@endsection
