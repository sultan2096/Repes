{{-- REPES AI — fenêtre flottante. Ne bloque jamais le chargement de la page. --}}
<div
    x-data="repesChatbot({
        csrf: '{{ csrf_token() }}',
        chatUrl: '{{ route('ai.chat') }}',
        statusUrl: '{{ route('ai.status') }}',
        transcribeUrl: '{{ route('ai.transcribe') }}',
        i18n: {
            welcome: @js(__('repes.portal.ai_welcome')),
            offline: @js(__('repes.portal.ai_offline')),
            micDenied: @js(__('repes.portal.ai_mic_denied')),
            throttled: @js(__('repes.portal.ai_throttled')),
        },
    })"
    class="fixed bottom-5 right-5 z-50 flex flex-col items-end gap-3 print:hidden"
>
    {{-- Fenêtre --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 scale-95"
        class="flex h-[32rem] w-[calc(100vw-2.5rem)] max-w-sm flex-col overflow-hidden rounded-[22px] bg-white shadow-2xl ring-1 ring-slate-900/10"
        role="dialog"
        aria-label="{{ __('repes.portal.ai_title') }}"
        x-cloak
    >
        {{-- En-tête --}}
        <div class="flex items-center gap-3 bg-gradient-to-r from-[#0B2D4A] to-[#128C8A] px-4 py-3 text-white">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#F2C300] text-[#0B2D4A]" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.8 15.5a4.5 4.5 0 1 1 4.4 0M12 3v2m6.4.6-1.4 1.4M21 12h-2M5 12H3m3.6-5L5.2 5.6M12 21a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2z"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <p class="font-display text-sm font-bold leading-tight">{{ __('repes.portal.ai_title') }}</p>
                <p class="flex items-center gap-1.5 text-[11px] text-white/80">
                    <span class="inline-block h-1.5 w-1.5 rounded-full" :class="available === false ? 'bg-red-400' : 'bg-emerald-400'" aria-hidden="true"></span>
                    <span x-text="available === false ? '{{ __('repes.portal.ai_offline') }}' : '{{ __('repes.portal.ai_subtitle') }}'" class="truncate"></span>
                </p>
            </div>
            <button @click="newConversation()" class="rounded-full p-1.5 transition hover:bg-white/15" title="{{ __('repes.portal.ai_new') }}" :aria-label="@js(__('repes.portal.ai_new'))">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            </button>
        </div>

        {{-- Fil de conversation --}}
        <div x-ref="thread" class="flex-1 space-y-3 overflow-y-auto bg-slate-50 px-3 py-4" aria-live="polite">
            <template x-for="(msg, i) in messages" :key="i">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div :class="msg.role === 'user'
                            ? 'max-w-[85%] rounded-2xl rounded-br-md bg-[#128C8A] px-4 py-2.5 text-sm text-white shadow'
                            : 'max-w-[90%] rounded-2xl rounded-bl-md bg-white px-4 py-2.5 text-sm text-slate-700 shadow ring-1 ring-slate-900/5'">
                        <p class="whitespace-pre-line" x-text="msg.text"></p>
                        <template x-if="msg.sources && msg.sources.length">
                            <div class="mt-2 border-t border-slate-100 pt-2">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#128C8A]">{{ __('repes.portal.ai_sources') }}</p>
                                <ul class="mt-1 space-y-1">
                                    <template x-for="(src, j) in msg.sources" :key="j">
                                        <li>
                                            <a :href="src.url" class="flex items-start gap-1.5 rounded-lg bg-[#0B2D4A]/5 px-2 py-1 text-xs font-semibold text-[#0B2D4A] transition hover:bg-[#128C8A]/15 hover:text-[#128C8A]">
                                                <svg class="mt-0.5 h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.2 10.8a4 4 0 0 1 0 5.6l-3 3a4 4 0 0 1-5.6-5.6l1.5-1.5m4.2-2.1a4 4 0 0 1 5.6 0l1.5 1.5a4 4 0 0 1 0 5.6l-1.8 1.8"/></svg>
                                                <span x-text="src.title"></span>
                                            </a>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <template x-if="msg.role === 'assistant'">
                            <button @click="speaking ? stopSpeaking() : playMessage(msg)" class="mt-1.5 flex items-center gap-1 text-[11px] font-semibold text-[#128C8A] transition hover:underline" :aria-label="speaking ? '{{ __('repes.portal.ai_stop') }}' : '{{ __('repes.portal.ai_listen') }}'">
                                <svg x-show="!speaking" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.5 8.5a5 5 0 0 1 0 7M19 5a9 9 0 0 1 0 14M4 9v6h4l5 4V5L8 9H4z"/></svg>
                                <svg x-show="speaking" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-cloak><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
                                <span x-text="speaking ? '{{ __('repes.portal.ai_stop') }}' : '{{ __('repes.portal.ai_listen') }}'"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Indicateur de génération --}}
            <div x-show="loading" class="flex justify-start" x-cloak>
                <div class="flex items-center gap-1.5 rounded-2xl rounded-bl-md bg-white px-4 py-3 shadow ring-1 ring-slate-900/5" role="status" :aria-label="@js(__('repes.portal.ai_thinking'))">
                    <span class="h-2 w-2 animate-bounce rounded-full bg-[#128C8A]" style="animation-delay:0ms"></span>
                    <span class="h-2 w-2 animate-bounce rounded-full bg-[#128C8A]" style="animation-delay:150ms"></span>
                    <span class="h-2 w-2 animate-bounce rounded-full bg-[#128C8A]" style="animation-delay:300ms"></span>
                </div>
            </div>

            {{-- Écoute vocale : onde sonore --}}
            <div x-show="listening" class="flex justify-center py-1" x-cloak>
                <div class="flex items-end gap-1 rounded-full bg-[#128C8A]/10 px-4 py-2" role="status" :aria-label="@js(__('repes.portal.ai_listening'))">
                    <template x-for="h in [8, 14, 20, 14, 8]">
                        <span class="w-1 animate-pulse rounded-full bg-[#128C8A]" :style="'height:' + h + 'px;animation-delay:' + (h * 40) + 'ms'"></span>
                    </template>
                    <span class="ml-2 text-xs font-semibold text-[#128C8A]">{{ __('repes.portal.ai_listening') }}</span>
                </div>
            </div>

            <p x-show="error" x-text="error" class="rounded-xl bg-red-50 px-3 py-2 text-center text-xs font-semibold text-red-600" x-cloak></p>
        </div>

        {{-- Saisie --}}
        <form @submit.prevent="send()" class="flex items-center gap-2 border-t border-slate-100 bg-white p-3">
            <button type="button" @click="toggleVoice()" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full transition" :class="listening ? 'bg-red-500 text-white animate-pulse' : 'bg-[#0B2D4A]/5 text-[#0B2D4A] hover:bg-[#0B2D4A]/15'" :aria-label="@js(__('repes.portal.ai_mic'))" :aria-pressed="listening.toString()">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 0 0 3-3V6a3 3 0 1 0-6 0v6a3 3 0 0 0 3 3z"/><path stroke-linecap="round" d="M19 11a7 7 0 0 1-14 0M12 18v3"/></svg>
            </button>
            <input x-ref="input" x-model="input" type="text" placeholder="{{ __('repes.portal.ai_placeholder') }}" class="h-10 flex-1 rounded-full border-slate-200 px-4 text-sm focus:border-[#128C8A] focus:ring-[#128C8A]" maxlength="1000" :disabled="available === false">
            <button type="submit" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#F2C300] text-[#0B2D4A] shadow transition hover:brightness-105 disabled:opacity-40" :disabled="!input.trim() || loading" aria-label="{{ __('repes.portal.ai_send') }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m0 0-6-6m6 6-6 6"/></svg>
            </button>
        </form>
    </div>

    {{-- Bouton flottant --}}
    <button @click="toggle()" class="flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-[#0B2D4A] to-[#128C8A] text-white shadow-xl ring-4 ring-white/60 transition hover:scale-105 focus-visible:outline-none focus-visible:ring-[#F2C300]" :aria-expanded="open.toString()" aria-label="{{ __('repes.portal.ai_title') }}">
        <svg x-show="!open" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5M21 12a9 9 0 0 1-13.2 7.9L3 21l1.1-4.8A9 9 0 1 1 21 12z"/></svg>
        <svg x-show="open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-cloak><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
</div>
