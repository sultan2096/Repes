{{-- REPES AI — fenêtre flottante immersive. Ne bloque jamais le chargement de la page. --}}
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
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-6 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-6 scale-95"
        class="ai-window relative flex h-[32rem] w-[calc(100vw-2.5rem)] max-w-sm flex-col overflow-hidden rounded-[22px] shadow-2xl"
        role="dialog"
        aria-label="{{ __('repes.portal.ai_title') }}"
        x-cloak
    >
        {{-- Diaporama d'arrière-plan — Ken Burns + fondu flouté (rotation pilotée par repesChatbot) --}}
        <div class="ai-slideshow" aria-hidden="true">
            <div class="ai-slide ai-slide-kenburns-a" :class="{ 'ai-active': slide === 0, 'ai-leaving': slide === 1 }">
                <img src="{{ asset('assets/repes/ai-media/slide-1.jpg') }}" alt="" loading="lazy">
            </div>
            <div class="ai-slide ai-slide-kenburns-b" :class="{ 'ai-active': slide === 1, 'ai-leaving': slide === 2 }">
                <img src="{{ asset('assets/repes/ai-media/slide-2.jpg') }}" alt="" loading="lazy">
            </div>
            <div class="ai-slide ai-slide-kenburns-a" :class="{ 'ai-active': slide === 2, 'ai-leaving': slide === 3 }">
                <img src="{{ asset('assets/repes/ai-media/slide-3.jpg') }}" alt="" loading="lazy">
            </div>
            <div class="ai-slide ai-slide-kenburns-b" :class="{ 'ai-active': slide === 3, 'ai-leaving': slide === 4 }">
                <img src="{{ asset('assets/repes/ai-media/slide-4.jpg') }}" alt="" loading="lazy">
            </div>
            <div class="ai-slide ai-slide-kenburns-a" :class="{ 'ai-active': slide === 4, 'ai-leaving': slide === 5 }">
                <img src="{{ asset('assets/repes/ai-media/slide-5.jpg') }}" alt="" loading="lazy">
            </div>
            <div class="ai-slide" :class="{ 'ai-active': slide === 5, 'ai-leaving': slide === 0 }">
                <video class="ai-slide-video" src="{{ asset('assets/repes/ai-media/ambiance.mp4') }}" muted loop playsinline preload="metadata"></video>
            </div>
            {{-- Voile de lisibilité au-dessus du diaporama --}}
            <div class="ai-slideshow-veil"></div>
            {{-- Lueur d'ambiance animée --}}
            <div class="ai-glow ai-glow-1"></div>
            <div class="ai-glow ai-glow-2"></div>
            {{-- Particules flottantes --}}
            <div class="ai-particles">
                <span class="ai-particle" style="--x:8%;  --d:11s; --t:0s;   --s:3px"></span>
                <span class="ai-particle" style="--x:18%; --d:14s; --t:-4s;  --s:2px"></span>
                <span class="ai-particle" style="--x:29%; --d:12s; --t:-7s;  --s:4px"></span>
                <span class="ai-particle" style="--x:41%; --d:15s; --t:-2s;  --s:2px"></span>
                <span class="ai-particle" style="--x:52%; --d:10s; --t:-5s;  --s:3px"></span>
                <span class="ai-particle" style="--x:63%; --d:13s; --t:-8s;  --s:2px"></span>
                <span class="ai-particle" style="--x:74%; --d:11s; --t:-3s;  --s:4px"></span>
                <span class="ai-particle" style="--x:85%; --d:14s; --t:-6s;  --s:2px"></span>
                <span class="ai-particle" style="--x:93%; --d:12s; --t:-9s;  --s:3px"></span>
            </div>
        </div>

        {{-- Bordure lumineuse animée --}}
        <div class="ai-border-glow" aria-hidden="true"></div>

        {{-- Contenu au-dessus du fond --}}
        <div class="relative z-10 flex min-h-0 flex-1 flex-col">
            {{-- En-tête — verre dépoli --}}
            <div class="ai-enter ai-enter-1 flex items-center gap-3 border-b border-white/20 bg-gradient-to-r from-[#0B2D4A]/80 to-[#128C8A]/80 px-4 py-3 text-white backdrop-blur-xl">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#F2C300] text-[#0B2D4A] shadow-lg shadow-[#F2C300]/30" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.8 15.5a4.5 4.5 0 1 1 4.4 0M12 3v2m6.4.6-1.4 1.4M21 12h-2M5 12H3m3.6-5L5.2 5.6M12 21a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-display text-sm font-bold leading-tight drop-shadow">{{ __('repes.portal.ai_title') }}</p>
                    <p class="flex items-center gap-1.5 text-[11px] text-white/85">
                        <span class="inline-block h-1.5 w-1.5 rounded-full" :class="available === false ? 'bg-red-400' : 'bg-emerald-400'" aria-hidden="true"></span>
                        <span x-text="available === false ? '{{ __('repes.portal.ai_offline') }}' : '{{ __('repes.portal.ai_subtitle') }}'" class="truncate"></span>
                    </p>
                </div>
                <button @click="newConversation()" class="ai-btn-icon rounded-full p-1.5 transition-all duration-300 hover:rotate-90 hover:bg-white/20" title="{{ __('repes.portal.ai_new') }}" :aria-label="@js(__('repes.portal.ai_new'))">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </button>
            </div>

            {{-- Fil de conversation — verre dépoli translucide --}}
            <div x-ref="thread" class="ai-enter ai-enter-2 flex-1 space-y-3 overflow-y-auto px-3 py-4 backdrop-blur-md" aria-live="polite" style="background: rgba(248, 250, 252, 0.45)">
                <template x-for="(msg, i) in messages" :key="i">
                    <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'" class="ai-msg">
                        <div :class="msg.role === 'user'
                                ? 'max-w-[85%] rounded-2xl rounded-br-md bg-[#128C8A]/90 px-4 py-2.5 text-sm text-white shadow-lg backdrop-blur-sm'
                                : 'max-w-[90%] rounded-2xl rounded-bl-md bg-white/75 px-4 py-2.5 text-sm text-slate-700 shadow-lg ring-1 ring-white/60 backdrop-blur-md'">
                            <p class="whitespace-pre-line" x-text="msg.text"></p>
                            <template x-if="msg.sources && msg.sources.length">
                                <div class="mt-2 border-t border-slate-200/60 pt-2">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#128C8A]">{{ __('repes.portal.ai_sources') }}</p>
                                    <ul class="mt-1 space-y-1">
                                        <template x-for="(src, j) in msg.sources" :key="j">
                                            <li>
                                                <a :href="src.url" class="flex items-start gap-1.5 rounded-lg bg-[#0B2D4A]/5 px-2 py-1 text-xs font-semibold text-[#0B2D4A] transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#128C8A]/15 hover:text-[#128C8A] hover:shadow-md">
                                                    <svg class="mt-0.5 h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.2 10.8a4 4 0 0 1 0 5.6l-3 3a4 4 0 0 1-5.6-5.6l1.5-1.5m4.2-2.1a4 4 0 0 1 5.6 0l1.5 1.5a4 4 0 0 1 0 5.6l-1.8 1.8"/></svg>
                                                    <span x-text="src.title"></span>
                                                </a>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </template>
                            <template x-if="msg.role === 'assistant'">
                                <button @click="speaking ? stopSpeaking() : playMessage(msg)" class="mt-1.5 flex items-center gap-1 text-[11px] font-semibold text-[#128C8A] transition-all duration-300 hover:scale-105 hover:underline" :aria-label="speaking ? '{{ __('repes.portal.ai_stop') }}' : '{{ __('repes.portal.ai_listen') }}'">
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
                    <div class="flex items-center gap-1.5 rounded-2xl rounded-bl-md bg-white/80 px-4 py-3 shadow-lg ring-1 ring-white/60 backdrop-blur-md" role="status" :aria-label="@js(__('repes.portal.ai_thinking'))">
                        <span class="h-2 w-2 animate-bounce rounded-full bg-[#128C8A]" style="animation-delay:0ms"></span>
                        <span class="h-2 w-2 animate-bounce rounded-full bg-[#128C8A]" style="animation-delay:150ms"></span>
                        <span class="h-2 w-2 animate-bounce rounded-full bg-[#128C8A]" style="animation-delay:300ms"></span>
                    </div>
                </div>

                {{-- Écoute vocale : onde sonore --}}
                <div x-show="listening" class="flex justify-center py-1" x-cloak>
                    <div class="flex items-end gap-1 rounded-full bg-[#128C8A]/15 px-4 py-2 backdrop-blur-sm" role="status" :aria-label="@js(__('repes.portal.ai_listening'))">
                        <template x-for="h in [8, 14, 20, 14, 8]">
                            <span class="w-1 animate-pulse rounded-full bg-[#128C8A]" :style="'height:' + h + 'px;animation-delay:' + (h * 40) + 'ms'"></span>
                        </template>
                        <span class="ml-2 text-xs font-semibold text-[#128C8A]">{{ __('repes.portal.ai_listening') }}</span>
                    </div>
                </div>

                <p x-show="error" x-text="error" class="rounded-xl bg-red-50/85 px-3 py-2 text-center text-xs font-semibold text-red-600 backdrop-blur-sm" x-cloak></p>
            </div>

            {{-- Saisie — verre dépoli --}}
            <form @submit.prevent="send()" class="ai-enter ai-enter-3 flex items-center gap-2 border-t border-white/30 bg-white/60 p-3 backdrop-blur-xl">
                <button type="button" @click="toggleVoice()" class="ai-btn-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-full transition-all duration-300 hover:scale-110" :class="listening ? 'bg-red-500 text-white animate-pulse shadow-lg shadow-red-500/40' : 'bg-[#0B2D4A]/5 text-[#0B2D4A] hover:bg-[#0B2D4A]/15 hover:shadow-md'" :aria-label="@js(__('repes.portal.ai_mic'))" :aria-pressed="listening.toString()">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 0 0 3-3V6a3 3 0 1 0-6 0v6a3 3 0 0 0 3 3z"/><path stroke-linecap="round" d="M19 11a7 7 0 0 1-14 0M12 18v3"/></svg>
                </button>
                <input x-ref="input" x-model="input" type="text" placeholder="{{ __('repes.portal.ai_placeholder') }}" class="ai-input h-10 flex-1 rounded-full border-white/50 bg-white/70 px-4 text-sm backdrop-blur-sm transition-all duration-300 focus:border-[#128C8A] focus:bg-white/90 focus:shadow-lg focus:shadow-[#128C8A]/20 focus:ring-[#128C8A]" maxlength="1000" :disabled="available === false">
                <button type="submit" class="ai-btn-send flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#F2C300] text-[#0B2D4A] shadow-md transition-all duration-300 hover:scale-110 hover:shadow-lg hover:shadow-[#F2C300]/50 hover:brightness-105 active:scale-95 disabled:opacity-40 disabled:hover:scale-100" :disabled="!input.trim() || loading" aria-label="{{ __('repes.portal.ai_send') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m0 0-6-6m6 6-6 6"/></svg>
                </button>
            </form>
        </div>
    </div>

    {{-- Bouton flottant --}}
    <button @click="toggle()" class="ai-fab flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-[#0B2D4A] to-[#128C8A] text-white shadow-xl ring-4 ring-white/60 transition-all duration-300 hover:scale-110 hover:shadow-2xl hover:shadow-[#128C8A]/40 focus-visible:outline-none focus-visible:ring-[#F2C300] active:scale-95" :aria-expanded="open.toString()" aria-label="{{ __('repes.portal.ai_title') }}">
        <svg x-show="!open" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5M21 12a9 9 0 0 1-13.2 7.9L3 21l1.1-4.8A9 9 0 1 1 21 12z"/></svg>
        <svg x-show="open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-cloak><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
</div>

<style>
/* ---- REPES AI — habillage immersif : toutes les animations n'utilisent que transform/opacity/filter ---- */

/* Diaporama d'arrière-plan */
.ai-slideshow { position: absolute; inset: 0; overflow: hidden; z-index: 0; background: linear-gradient(160deg, #0B2D4A 0%, #128C8A 100%); }
.ai-slide { position: absolute; inset: 0; opacity: 0; transition: opacity 1.6s ease-in-out, filter 1.6s ease-in-out; filter: blur(6px); pointer-events: none; }
.ai-slide img, .ai-slide video { width: 100%; height: 100%; object-fit: cover; }
.ai-slide.ai-active { opacity: 0.55; filter: blur(0); z-index: 1; }
.ai-slide.ai-leaving { opacity: 0; z-index: 0; }

/* Ken Burns — zoom lent alterné pendant l'affichage (7 s par slide) */
.ai-slide-kenburns-a.ai-active img { animation: ai-kenburns-a 8s ease-out forwards; }
.ai-slide-kenburns-b.ai-active img { animation: ai-kenburns-b 8s ease-out forwards; }
@keyframes ai-kenburns-a { from { transform: scale(1) translate(0, 0); } to { transform: scale(1.14) translate(-1.5%, -1%); } }
@keyframes ai-kenburns-b { from { transform: scale(1.14) translate(1.5%, 1%); } to { transform: scale(1) translate(0, 0); } }

/* Voile de lisibilité */
.ai-slideshow-veil { position: absolute; inset: 0; z-index: 2; background: linear-gradient(180deg, rgba(11,45,74,0.25) 0%, rgba(255,255,255,0.35) 45%, rgba(255,255,255,0.55) 100%); }

/* Lueurs d'ambiance flottantes */
.ai-glow { position: absolute; z-index: 2; border-radius: 9999px; filter: blur(40px); opacity: 0.35; pointer-events: none; }
.ai-glow-1 { width: 180px; height: 180px; background: #128C8A; top: -40px; right: -40px; animation: ai-drift-1 12s ease-in-out infinite alternate; }
.ai-glow-2 { width: 140px; height: 140px; background: #F2C300; bottom: 30%; left: -50px; opacity: 0.18; animation: ai-drift-2 15s ease-in-out infinite alternate; }
@keyframes ai-drift-1 { from { transform: translate(0, 0) scale(1); } to { transform: translate(-50px, 70px) scale(1.25); } }
@keyframes ai-drift-2 { from { transform: translate(0, 0) scale(1); } to { transform: translate(70px, -40px) scale(0.85); } }

/* Particules flottantes */
.ai-particles { position: absolute; inset: 0; z-index: 2; overflow: hidden; pointer-events: none; }
.ai-particle { position: absolute; left: var(--x); bottom: -6px; width: var(--s); height: var(--s); border-radius: 9999px; background: rgba(255,255,255,0.85); box-shadow: 0 0 6px rgba(255,255,255,0.7); opacity: 0; animation: ai-float var(--d) linear infinite; animation-delay: var(--t); }
@keyframes ai-float {
    0%   { transform: translateY(0) translateX(0); opacity: 0; }
    8%   { opacity: 0.9; }
    85%  { opacity: 0.5; }
    100% { transform: translateY(-32rem) translateX(18px); opacity: 0; }
}

/* Bordure lumineuse animée (dégradé conique tournant) */
@property --ai-angle { syntax: '<angle>'; initial-value: 0deg; inherits: false; }
.ai-window { isolation: isolate; background: rgba(255,255,255,0.55); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); }
.ai-border-glow { position: absolute; inset: 0; z-index: 1; border-radius: 22px; padding: 1.5px; pointer-events: none;
    background: conic-gradient(from var(--ai-angle, 0deg), rgba(18,140,138,0.0) 0%, rgba(18,140,138,0.85) 12%, rgba(242,195,0,0.85) 20%, rgba(18,140,138,0.0) 32%, rgba(18,140,138,0.0) 100%);
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor; mask-composite: exclude;
    animation: ai-spin-border 6s linear infinite;
}
@keyframes ai-spin-border { to { --ai-angle: 360deg; } }
/* Repli pour les navigateurs sans @property : bordure statique lumineuse */
@supports not (background: conic-gradient(from var(--ai-angle), red, blue)) {
    .ai-border-glow { background: linear-gradient(135deg, rgba(18,140,138,0.5), rgba(242,195,0,0.4), rgba(18,140,138,0.5)); animation: none; }
}

/* Apparition progressive au chargement : fade-in + glissement vers le haut (redémarrée à chaque ouverture grâce à x-show) */
.ai-enter { animation: ai-fade-up 0.55s cubic-bezier(0.22, 1, 0.36, 1) both; }
.ai-enter-1 { animation-delay: 0.05s; }
.ai-enter-2 { animation-delay: 0.18s; }
.ai-enter-3 { animation-delay: 0.3s; }
@keyframes ai-fade-up { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }

/* Bouton flottant : pulsation lumineuse discrète au repos */
.ai-fab { position: relative; }
.ai-fab::after { content: ''; position: absolute; inset: -4px; border-radius: 9999px; border: 2px solid rgba(18,140,138,0.45); opacity: 0; animation: ai-fab-pulse 3.2s ease-out infinite; pointer-events: none; }
@keyframes ai-fab-pulse { 0% { transform: scale(0.9); opacity: 0.7; } 70% { transform: scale(1.25); opacity: 0; } 100% { opacity: 0; } }

/* Accessibilité et performance : réduction des animations si demandée */
@media (prefers-reduced-motion: reduce) {
    .ai-slide-kenburns-a.ai-active img, .ai-slide-kenburns-b.ai-active img,
    .ai-particle, .ai-glow, .ai-border-glow, .ai-fab::after { animation: none !important; }
    .ai-slide { transition: opacity 0.4s linear; filter: none; }
    .ai-enter { animation-duration: 0.15s; }
}

/* Mobile : moins de particules, vidéo non prioritaire */
@media (max-width: 640px) {
    .ai-particle:nth-child(n+6) { display: none; }
    .ai-glow { filter: blur(28px); }
}
</style>
