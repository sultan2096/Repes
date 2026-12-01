{{-- Communication : calendrier éditorial, contenus, visibilité --}}
<div class="space-y-6">
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-db.kpi :label="__('repes.dashboard.posts_published')" :value="$d['posts_published']" accent="text-[#00853F]" iconbg="bg-[#00853F]/10 text-[#00853F]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10l6 6v8a2 2 0 0 1-2 2z"/>' />
        <x-db.kpi :label="__('repes.dashboard.posts_draft')" :value="$d['posts_draft']" accent="text-[#C79A00]" iconbg="bg-[#F2C300]/15 text-[#C79A00]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>' />
        <x-db.kpi :label="__('repes.dashboard.events_upcoming')" :value="$d['events_count']" accent="text-[#128C8A]" iconbg="bg-[#128C8A]/10 text-[#128C8A]" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/>' />
        <x-db.kpi :label="__('repes.dashboard.contact_unread')" :value="$d['contact_unread']" accent="{{ $d['contact_unread'] > 0 ? 'text-red-600' : 'text-slate-700' }}" iconbg="{{ $d['contact_unread'] > 0 ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-500' }}" icon='<path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M4 6h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1z"/>' />
    </dl>

    {{-- Raccourcis de production de contenu --}}
    <section class="flex flex-wrap gap-3">
        <a href="{{ route('admin.content.index') }}" class="r-btn-primary !py-2 text-sm">{{ __('repes.dashboard.write_news') }}</a>
        <a href="{{ route('admin.content.index') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.dashboard.manage_agenda') }}</a>
        <a href="{{ route('documents.create') }}" class="r-btn-ghost !py-2 text-sm">{{ __('repes.dashboard.publish_document') }}</a>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Calendrier éditorial --}}
        <x-db.card :title="__('repes.dashboard.editorial_calendar')">
            @if($d['events_upcoming']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_events')" />
            @else
            <ul class="space-y-2">
                @foreach($d['events_upcoming'] as $event)
                <li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3">
                    <time class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl {{ $event->is_published ? 'bg-[#128C8A]' : 'bg-slate-400' }} text-white" datetime="{{ $event->starts_at?->toDateString() }}">
                        <span class="font-display text-sm font-bold leading-none">{{ $event->starts_at?->format('d') }}</span>
                        <span class="text-[9px] uppercase">{{ $event->starts_at?->format('M') }}</span>
                    </time>
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $event->title_fr }}</p>
                        <p class="text-xs text-slate-400">{{ $event->location }}</p>
                    </div>
                    @unless($event->is_published)<x-status-badge status="draft" />@endunless
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>

        {{-- Dernières actualités --}}
        <x-db.card :title="__('repes.dashboard.recent_posts')" :action="__('repes.nav.content')" :actionUrl="route('admin.content.index')">
            @if($d['posts_recent']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_posts')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['posts_recent'] as $post)
                <li class="flex items-center gap-3 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $post->title_fr }}</p>
                        <p class="text-xs text-slate-400">{{ $post->published_at?->format('d/m/Y') ?? '—' }}</p>
                    </div>
                    <x-status-badge :status="$post->status" />
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Visibilité et canaux --}}
        <x-db.card :title="__('repes.dashboard.visibility_channels')">
            <ul class="grid grid-cols-2 gap-3">
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.social_networks') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['social_active'] }}/{{ $d['social_total'] }}</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.hero_slides') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['hero_count'] }}</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.gallery_photos') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['gallery_count'] }}</p>
                </li>
                <li class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ __('repes.dashboard.public_documents') }}</p>
                    <p class="mt-1 font-display text-xl font-bold text-[#0B2D4A]">{{ $d['documents_public'] }}</p>
                </li>
            </ul>
        </x-db.card>

        {{-- Messages de contact --}}
        <x-db.card :title="__('repes.dashboard.contact_messages')">
            @if($d['contact_recent']->isEmpty())
                <x-db.empty :message="__('repes.dashboard.no_messages')" />
            @else
            <ul class="divide-y divide-slate-100">
                @foreach($d['contact_recent'] as $message)
                <li class="flex items-center gap-3 py-3">
                    @if(is_null($message->read_at))<span class="h-2 w-2 shrink-0 rounded-full bg-red-500" aria-label="{{ __('repes.dashboard.unread') }}"></span>@endif
                    <div class="min-w-0 flex-1">
                        <p class="min-w-0 text-sm font-semibold text-slate-700">{{ $message->subject ?: $message->name }}</p>
                        <p class="text-xs text-slate-400">{{ $message->email }} · {{ $message->created_at?->diffForHumans() }}</p>
                    </div>
                </li>
                @endforeach
            </ul>
            @endif
        </x-db.card>
    </div>
</div>
