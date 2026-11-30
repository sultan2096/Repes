@props(['url' => null, 'title' => null])
@php
    $shareUrl = urlencode($url ?? url()->current());
    $shareTitle = urlencode($title ?? __('repes.portal_title'));
@endphp
<div class="flex flex-wrap items-center gap-3" aria-label="{{ __('repes.portal.share') }}">
    <span class="text-sm font-semibold text-slate-500">{{ __('repes.portal.share') }}</span>
    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#0B2D4A]/5 text-[#0B2D4A] transition hover:bg-[#0B2D4A] hover:text-white focus-visible:ring-2 focus-visible:ring-[#F2C300]" aria-label="{{ __('repes.portal.share') }} — Facebook"><x-social-icon network="facebook" class="h-4 w-4" /></a>
    <a href="https://x.com/intent/post?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener noreferrer" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#0B2D4A]/5 text-[#0B2D4A] transition hover:bg-[#0B2D4A] hover:text-white focus-visible:ring-2 focus-visible:ring-[#F2C300]" aria-label="{{ __('repes.portal.share') }} — X"><x-social-icon network="x" class="h-4 w-4" /></a>
    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#0B2D4A]/5 text-[#0B2D4A] transition hover:bg-[#0B2D4A] hover:text-white focus-visible:ring-2 focus-visible:ring-[#F2C300]" aria-label="{{ __('repes.portal.share') }} — LinkedIn"><x-social-icon network="linkedin" class="h-4 w-4" /></a>
</div>
