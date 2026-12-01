/**
 * REPES AI — composant chatbot flottant (Alpine CSP-compatible).
 * Mode texte + mode vocal (Web Speech API en priorité, repli gracieux).
 * N'expose aucune clé : tout passe par les endpoints Laravel same-origin.
 */
export function registerRepesChatbot(Alpine) {
    Alpine.data('repesChatbot', (config) => ({
        open: false,
        available: null,
        messages: [],
        input: '',
        loading: false,
        listening: false,
        speaking: false,
        voiceMode: false,
        error: '',
        csrf: config.csrf,
        i18n: config.i18n,
        chatUrl: config.chatUrl,
        statusUrl: config.statusUrl,
        transcribeUrl: config.transcribeUrl,
        recognition: null,
        mediaRecorder: null,
        audioChunks: [],
        slide: 0,
        slideTotal: 6,

        init() {
            this.messages = [{ role: 'assistant', text: this.i18n.welcome, sources: [] }];
            fetch(this.statusUrl).then((r) => r.json()).then((d) => {
                this.available = !!d.available;
            }).catch(() => { this.available = false; });
            // Diaporama d'arriere-plan : rotation toutes les 7 s
            setInterval(() => {
                this.slide = (this.slide + 1) % this.slideTotal;
                this.syncVideo();
            }, 7000);
        },

        // La video d'ambiance ne joue que lorsque sa diapositive est visible
        syncVideo() {
            const vid = this.$el.querySelector('.ai-slide-video');
            if (!vid) return;
            if (this.slide === this.slideTotal - 1 && this.open) {
                vid.play().catch(() => {});
            } else {
                vid.pause();
            }
        },

        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => this.$refs.input?.focus());
            }
            this.syncVideo();
        },

        newConversation() {
            this.stopSpeaking();
            this.messages = [{ role: 'assistant', text: this.i18n.welcome, sources: [] }];
            this.error = '';
        },

        async send() {
            const question = this.input.trim();
            if (!question || this.loading) return;
            this.input = '';
            this.error = '';
            this.messages.push({ role: 'user', text: question });
            await this.ask(question);
        },

        async ask(question) {
            this.loading = true;
            this.scrollDown();
            try {
                const r = await fetch(this.chatUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ question }),
                });
                if (r.status === 429) {
                    this.messages.push({ role: 'assistant', text: this.i18n.throttled, sources: [] });
                } else if (!r.ok) {
                    this.messages.push({ role: 'assistant', text: this.i18n.offline, sources: [] });
                } else {
                    const data = await r.json();
                    const msg = { role: 'assistant', text: data.answer, sources: data.sources || [] };
                    this.messages.push(msg);
                    if (this.voiceMode) this.speak(data.answer);
                }
            } catch {
                this.messages.push({ role: 'assistant', text: this.i18n.offline, sources: [] });
            }
            this.loading = false;
            this.scrollDown();
        },

        scrollDown() {
            this.$nextTick(() => {
                const box = this.$refs.thread;
                if (box) box.scrollTop = box.scrollHeight;
            });
        },

        /* --- Mode vocal --- */
        toggleVoice() {
            if (this.listening) { this.stopListening(); return; }
            const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (SR) {
                const rec = new SR();
                rec.lang = document.documentElement.lang === 'en' ? 'en-US' : 'fr-FR';
                rec.interimResults = false;
                this.recognition = rec;
                rec.onresult = (e) => {
                    const text = e.results[0][0].transcript;
                    this.listening = false;
                    if (text.trim()) {
                        this.messages.push({ role: 'user', text: text.trim() });
                        this.ask(text.trim());
                    }
                };
                rec.onerror = (e) => {
                    this.listening = false;
                    if (e.error === 'not-allowed') this.error = this.i18n.micDenied;
                };
                rec.onend = () => { this.listening = false; };
                this.listening = true;
                this.error = '';
                rec.start();
            } else {
                this.startRecordingFallback();
            }
        },

        async startRecordingFallback() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.audioChunks = [];
                this.mediaRecorder = new MediaRecorder(stream);
                this.mediaRecorder.ondataavailable = (e) => this.audioChunks.push(e.data);
                this.mediaRecorder.onstop = async () => {
                    stream.getTracks().forEach((t) => t.stop());
                    const blob = new Blob(this.audioChunks, { type: 'audio/webm' });
                    const fd = new FormData();
                    fd.append('audio', blob, 'audio.webm');
                    try {
                        const r = await fetch(this.transcribeUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                            body: fd,
                        });
                        const data = await r.json();
                        if (data.text) {
                            this.messages.push({ role: 'user', text: data.text });
                            this.ask(data.text);
                        } else {
                            this.error = this.i18n.offline;
                        }
                    } catch { this.error = this.i18n.offline; }
                };
                this.listening = true;
                this.error = '';
                this.mediaRecorder.start();
            } catch {
                this.listening = false;
                this.error = this.i18n.micDenied;
            }
        },

        stopListening() {
            if (this.recognition) { try { this.recognition.stop(); } catch {} }
            if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') this.mediaRecorder.stop();
            this.listening = false;
        },

        speak(text) {
            if (!('speechSynthesis' in window)) return;
            this.stopSpeaking();
            const plain = text.replace(/https?:\/\/\S+/g, '').slice(0, 1200);
            const u = new SpeechSynthesisUtterance(plain);
            u.lang = document.documentElement.lang === 'en' ? 'en-US' : 'fr-FR';
            u.onend = () => { this.speaking = false; };
            this.speaking = true;
            window.speechSynthesis.speak(u);
        },

        stopSpeaking() {
            if ('speechSynthesis' in window) window.speechSynthesis.cancel();
            this.speaking = false;
        },

        playMessage(msg) {
            this.speak(msg.text);
        },
    }));
}
