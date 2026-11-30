@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'rounded-xl border-slate-300 text-sm shadow-sm focus:border-[#128C8A] focus:ring-[#128C8A]']) !!}>
