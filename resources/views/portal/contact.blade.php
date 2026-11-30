@extends('portal.layout')
@section('content')
<div class="card"><h2>{{ __('repes.portal.contact') }}</h2>
<form method="post" action="{{ route('portal.contact.send') }}">@csrf
<label>{{ __('repes.portal.contact_name') }}</label><input name="name" value="{{ old('name') }}" required>
<label>{{ __('repes.portal.contact_email') }}</label><input type="email" name="email" value="{{ old('email') }}" required>
<label>{{ __('repes.portal.contact_subject') }}</label><input name="subject" value="{{ old('subject') }}" required>
<label>Message</label><textarea name="message" rows="6" required>{{ old('message') }}</textarea>
<button class="btn">{{ __('repes.portal.contact_send') }}</button></form></div>
@endsection
