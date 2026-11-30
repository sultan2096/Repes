<x-app-layout><x-slot name="header"><h2 class="font-semibold text-xl">{{ __('repes.ui.deposit_document') }}</h2></x-slot>
<div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8"><form method="post" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="bg-white p-6 rounded shadow grid gap-4">@csrf
@if($errors->any())<div class="p-3 bg-red-100 rounded">{{ $errors->first() }}</div>@endif
<label>{{ __('repes.ui.title') }}<input name="title" class="w-full border rounded p-2" required></label><label>{{ __('repes.ui.category') }}<input name="category" class="w-full border rounded p-2"></label>
<label>{{ __('repes.ui.visibility') }}<select name="visibility" class="w-full border rounded p-2"><option value="internal">{{ __('repes.ui.internal') }}</option><option value="parliamentary">{{ __('repes.ui.parliamentary') }}</option><option value="public">{{ __('repes.ui.public_f') }}</option></select></label>
<label>{{ __('repes.ui.file') }}<input type="file" name="file" class="w-full border rounded p-2" required></label><button class="px-4 py-2 bg-[#0B2D4A] text-white rounded">{{ __('repes.ui.deposit') }}</button></form></div></x-app-layout>
