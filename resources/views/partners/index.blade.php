<x-app-layout><x-slot name="header"><h2 class="font-semibold text-xl">{{ __('repes.partners.title') }}</h2></x-slot>
<div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">@if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
@if($errors->any())<div class="p-3 bg-red-100 rounded">{{ $errors->first() }}</div>@endif
@if(auth()->user()->hasPermission('partners.manage'))<div class="bg-white p-4 rounded shadow"><h3 class="font-semibold">{{ __('repes.partners.add') }}</h3>
<form method="post" action="{{ route('partners.store') }}" class="flex flex-wrap gap-2 items-end">@csrf
<input name="name" placeholder="{{ __('repes.partners.name') }}" class="border rounded p-2" required>
<input name="organization" placeholder="{{ __('repes.partners.organization') }}" class="border rounded p-2">
<input type="email" name="email" placeholder="Email" class="border rounded p-2">
<button class="px-3 py-2 bg-[#0B2D4A] text-white rounded">{{ __('repes.common.create') }}</button></form></div>@endif
@foreach($partners as $partner)<div class="bg-white p-4 rounded shadow"><div class="flex justify-between"><div><strong>{{ $partner->organization ?: $partner->name }}</strong>@if($partner->organization) — {{ $partner->name }}@endif @unless($partner->active)<span class="text-red-600 text-sm">({{ __('repes.partners.inactive') }})</span>@endunless<br>@if($partner->email)<span class="text-sm text-gray-500">{{ $partner->email }}</span>@endif</div>
@if(auth()->user()->hasPermission('partners.manage'))<form method="post" action="{{ route('partners.update',$partner) }}" class="text-sm flex gap-1 items-start">@csrf @method('patch')
<input type="hidden" name="name" value="{{ $partner->name }}"><input type="hidden" name="organization" value="{{ $partner->organization }}"><input type="hidden" name="email" value="{{ $partner->email }}">
<label class="text-xs"><input type="checkbox" name="active" value="1" @checked($partner->active) onchange="this.form.submit()"> {{ __('repes.partners.active') }}</label></form>@endif</div>
<h4 class="font-semibold text-sm mt-3">{{ __('repes.partners.contacts') }}</h4>
@foreach($partner->contacts as $contact)<div class="text-sm flex justify-between border-t py-1"><span>{{ $contact->name }}@if($contact->function) — {{ $contact->function }}@endif @if($contact->email)· {{ $contact->email }}@endif @if($contact->phone)· {{ $contact->phone }}@endif</span>
@if(auth()->user()->hasPermission('partners.manage'))<form method="post" action="{{ route('partners.contacts.destroy',$contact) }}">@csrf @method('delete')<button class="text-red-600 text-xs">{{ __('repes.common.delete') }}</button></form>@endif</div>@endforeach
@if(auth()->user()->hasPermission('partners.manage'))<form method="post" action="{{ route('partners.contacts.store',$partner) }}" class="flex flex-wrap gap-2 items-end mt-2">@csrf
<input name="name" placeholder="{{ __('repes.partners.contact_name') }}" class="border rounded p-1 text-sm" required>
<input name="function" placeholder="{{ __('repes.partners.contact_function') }}" class="border rounded p-1 text-sm">
<input type="email" name="email" placeholder="Email" class="border rounded p-1 text-sm">
<input name="phone" placeholder="{{ __('repes.partners.contact_phone') }}" class="border rounded p-1 text-sm">
<button class="px-2 py-1 border rounded text-sm">{{ __('repes.partners.add_contact') }}</button></form>@endif</div>@endforeach
{{ $partners->links() }}</div></x-app-layout>
