@extends('portal.layout')
@section('title', $page->localizedTitle())
@section('content')
<article class="card"><h2>{{ $page->localizedTitle() }}</h2>@php($body = app()->getLocale()==='en' && $page->body_en ? $page->body_en : $page->body_fr)<div>{!! nl2br(e($body)) !!}</div></article>
@endsection
