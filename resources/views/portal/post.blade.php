@extends('portal.layout')
@section('title', $post->localizedTitle())
@section('content')
<article class="card"><h2>{{ $post->localizedTitle() }}</h2><p class="meta">{{ $post->published_at?->format('d/m/Y') }}</p><div>{!! nl2br(e(app()->getLocale()==='en' && $post->body_en ? $post->body_en : $post->body_fr)) !!}</div></article>
<p><a href="{{ route('portal.posts') }}">← {{ __('repes.portal.news') }}</a></p>
@endsection
