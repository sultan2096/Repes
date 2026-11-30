<x-app-layout>
<x-slot name="header">{{ __('repes.ui.notifications') }}</x-slot>

<div class="mx-auto max-w-3xl space-y-4">
    <div class="flex justify-end">
        <form method="post" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="r-btn-ghost !px-4 !py-2 text-xs">{{ __('repes.ui.mark_all_read') }}</button>
        </form>
    </div>

    <div class="r-card divide-y divide-slate-100 !p-0 overflow-hidden">
        @forelse($notifications as $n)
        <a href="{{ $n->data['url'] ?? '#' }}" class="flex items-start gap-4 px-6 py-4 transition hover:bg-slate-50">
            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $n->read_at ? 'bg-slate-200' : 'bg-[#F2C300]' }}" aria-hidden="true"></span>
            <span class="min-w-0">
                <span class="block text-sm {{ $n->read_at ? 'text-slate-600' : 'font-bold text-[#0B2D4A]' }}">{{ $n->data['message'] }}</span>
                <span class="mt-1 block text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</span>
            </span>
        </a>
        @empty
        <div class="r-empty m-6">{{ __('repes.ui.no_notifications') }}</div>
        @endforelse
    </div>
    {{ $notifications->links() }}
</div>
</x-app-layout>
