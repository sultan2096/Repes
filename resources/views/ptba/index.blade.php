<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ __('repes.ui.ptba') }}</h2></x-slot>
<div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
@if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
<form method="post" action="{{ route('ptba.store') }}" class="bg-white p-4 rounded shadow flex gap-2 items-end">@csrf
<label>{{ __('repes.ui.programme') }}<select name="programme_id" class="border rounded p-2">@foreach($programmes as $programme)<option value="{{ $programme->id }}">{{ $programme->title }}</option>@endforeach</select></label>
<label>{{ __('repes.ui.year') }}<input type="number" name="year" value="{{ date('Y') }}" class="border rounded p-2"></label>
<button class="px-4 py-2 bg-[#0B2D4A] text-white rounded">{{ __('repes.ui.create') }}</button>
</form>
<div class="bg-white rounded shadow divide-y">@foreach($ptbas as $ptba)<a class="block p-4 hover:bg-gray-50" href="{{ route('ptba.show',$ptba) }}">{{ $ptba->programme->title }} — {{ $ptba->year }} <span class="text-sm text-gray-500">({{ $ptba->status }})</span></a>@endforeach</div>
{{ $ptbas->links() }}
</div></x-app-layout>
