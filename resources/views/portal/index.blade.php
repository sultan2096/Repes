@extends('portal.layout')
@section('content')
<section class="card"><h2>{{ __('repes.portal.welcome') }}</h2><p>{{ __('repes.portal.intro') }}</p></section>
<section class="card" id="programmes"><h2>{{ __('repes.programmes') }}</h2>@foreach($programmes as $programme)<h3>{{ $programme->title }}</h3>@foreach($programme->resultats as $r)<p>{{ $r->code }} — {{ $r->label }} : {{ $r->executionRate() ?? 'N/A' }} %</p>@endforeach@endforeach</section>
@if($posts->isNotEmpty())<section class="card"><h2>{{ __('repes.portal.news') }}</h2><div class="grid">@foreach($posts as $post)<div><h3><a href="{{ route('portal.post',$post) }}">{{ $post->localizedTitle() }}</a></h3><p>{{ Str::limit(app()->getLocale()==='en' && $post->body_en ? $post->body_en : $post->body_fr, 140) }}</p></div>@endforeach</div><p><a href="{{ route('portal.posts') }}">{{ __('repes.portal.all_news') }}</a></p></section>@endif
@if($events->isNotEmpty())<section class="card"><h2>{{ __('repes.portal.agenda') }}</h2>@foreach($events as $event)<p><strong>{{ $event->starts_at->format('d/m/Y') }}</strong> — {{ $event->localizedTitle() }}@if($event->location) · {{ $event->location }}@endif</p>@endforeach<p><a href="{{ route('portal.agenda') }}">{{ __('repes.portal.all_events') }}</a></p></section>@endif
@endsection
