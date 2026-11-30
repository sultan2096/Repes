<x-app-layout>
<x-slot name="header">{{ __('repes.ui.documents') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <form class="flex flex-1 flex-wrap gap-3" role="search">
            <input name="q" value="{{ request('q') }}" placeholder="{{ __('repes.ui.search_ph') }}" class="r-input max-w-xs" aria-label="{{ __('repes.ui.search') }}">
            <button class="r-btn-ghost">{{ __('repes.ui.search') }}</button>
        </form>
        <a href="{{ route('documents.create') }}" class="r-btn-primary">{{ __('repes.ui.deposit_document') }}</a>
    </div>

    <div class="r-card divide-y divide-slate-100 !p-0 overflow-hidden">
        @forelse($documents as $document)
        <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-4">
            <div class="min-w-0">
                <p class="truncate font-semibold text-[#0B2D4A]">{{ $document->title }}</p>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                    <span class="r-badge bg-[#0B2D4A]/5 text-[#0B2D4A]">{{ $document->visibility }}</span>
                    <span>v{{ $document->current_version }}</span>
                    <span>{{ $document->category }}</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <a class="r-link" href="{{ route('documents.download',$document) }}">{{ __('repes.ui.download') }}</a>
                <form method="post" action="{{ route('documents.versions.store',$document) }}" enctype="multipart/form-data" class="flex items-center gap-2 text-sm">
                    @csrf
                    <label class="r-btn-ghost !px-3 !py-1.5 cursor-pointer text-xs">
                        {{ __('repes.ui.new_version') }}
                        <input type="file" name="file" required class="sr-only" onchange="this.form.submit()">
                    </label>
                </form>
            </div>
        </div>
        @empty
        <div class="r-empty m-6">{{ __('repes.ui.no_documents') }}</div>
        @endforelse
    </div>
    {{ $documents->links() }}
</div>
</x-app-layout>
