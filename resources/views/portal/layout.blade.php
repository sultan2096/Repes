<!doctype html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title', __('repes.portal_title'))</title><style>body{font-family:Inter,Arial,sans-serif;margin:0;background:#f6f8fa;color:#123}header{background:#0B2D4A;color:white;padding:20px 8vw}header a{color:white;text-decoration:none}nav{display:flex;flex-wrap:wrap;gap:14px;margin-top:10px;font-size:.95em}main{max-width:1050px;margin:auto;padding:24px}.card{background:white;margin:14px 0;padding:18px;border-radius:10px;box-shadow:0 1px 4px #0002}a{color:#128C8A}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}.btn{display:inline-block;background:#128C8A;color:white;padding:8px 16px;border-radius:6px;border:0;text-decoration:none;cursor:pointer}input,textarea{width:100%;padding:8px;margin:4px 0 12px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box}.flash{background:#e6f7e6;border:1px solid #8c8;padding:10px;border-radius:6px}footer{text-align:center;color:#678;padding:20px;font-size:.85em}img.gal{width:100%;border-radius:8px}</style></head><body><header><h1 style="margin:0"><a href="{{ route('portal.index') }}">{{ __('repes.portal_title') }}</a></h1><nav>
<a href="{{ route('portal.index') }}">{{ __('repes.portal.home') }}</a>
<a href="{{ route('portal.index') }}#programmes">{{ __('repes.portal.programme') }}</a>
<a href="{{ route('portal.page','repes') }}">REPES</a>
<a href="{{ route('portal.partners') }}">{{ __('repes.portal.partners') }}</a>
<a href="{{ route('portal.page','principes') }}">{{ __('repes.portal.principles') }}</a>
<a href="{{ route('portal.posts') }}">{{ __('repes.portal.news') }}</a>
<a href="{{ route('portal.publications') }}">{{ __('repes.portal.publications') }}</a>
<a href="{{ route('portal.agenda') }}">{{ __('repes.portal.agenda') }}</a>
<a href="{{ route('portal.gallery') }}">{{ __('repes.portal.gallery') }}</a>
<a href="{{ route('portal.contact') }}">{{ __('repes.portal.contact') }}</a>
<form method="get" action="{{ route('portal.search') }}" style="margin-left:auto;display:inline"><input name="q" placeholder="{{ __('repes.portal.search_placeholder') }}" style="width:150px;padding:4px;margin:0;border-radius:4px;border:0"></form><span>{{ __('repes.language') }} : <a href="/lang/fr">FR</a> / <a href="/lang/en">EN</a></span></nav></header><main>
@if(session('status'))<p class="flash">{{ session('status') }}</p>@endif
@yield('content')
</main><footer>REPES DIGITAL — {{ date('Y') }}</footer></body></html>
