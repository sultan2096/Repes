<x-app-layout>
<x-slot name="header">{{ __('repes.nav.dashboard') }}</x-slot>

@php
    $view = 'dashboards.' . str_replace('_', '-', $roleData['role']);
@endphp

@if(view()->exists($view))
    @include($view, ['d' => $roleData])
@else
    @include('dashboards.agent', ['d' => $roleData])
@endif

</x-app-layout>
