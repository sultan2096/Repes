@props(['label', 'value', 'accent' => 'text-[#0B2D4A]', 'iconbg' => 'bg-[#0B2D4A]/10 text-[#0B2D4A]', 'icon' => null])
<div class="flex items-center gap-4 rounded-[18px] bg-white p-5 shadow-md transition hover:-translate-y-0.5 hover:shadow-lg">
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $iconbg }}" aria-hidden="true">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">{!! $icon ?? '<path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7v-6"/>' !!}</svg>
    </span>
    <span>
        <span class="block text-xs font-medium text-slate-500">{{ $label }}</span>
        <span class="block font-display text-2xl font-bold {{ $accent }}">{{ $value }}</span>
    </span>
</div>
