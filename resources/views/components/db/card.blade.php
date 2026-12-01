@props(['title', 'action' => null, 'actionUrl' => null])
<section class="rounded-[18px] bg-white p-6 shadow-md">
    <div class="flex items-center justify-between gap-3">
        <h2 class="font-display text-base font-bold text-[#0B2D4A]">{{ $title }}</h2>
        @if($action && $actionUrl)<a href="{{ $actionUrl }}" class="r-link text-xs">{{ $action }} →</a>@endif
    </div>
    <div class="mt-4">{{ $slot }}</div>
</section>
