/**
 * AI Assistant Chat Widget — HKBP Rajawali Pademangan
 * v2.0 — dengan conversation history, markdown renderer, dan UX yang diperbaiki
 */
(function () {
    'use strict';

    /* ── Inisialisasi setelah DOM siap ────────────────────────────────────── */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAiChat);
    } else {
        initAiChat();
    }

    function initAiChat() {
        if (document.getElementById('hkbp-ai-container')) return;

        /* ── Session ID ─────────────────────────────────────────────────── */
        let sessionId = localStorage.getItem('hkbp_ai_session_id') || '';
        if (!/^[a-f0-9]{32,64}$/.test(sessionId)) {
            sessionId = _genId();
            localStorage.setItem('hkbp_ai_session_id', sessionId);
        }

        /* ── Conversation history (dikirim ke backend setiap request) ────── */
        let conversationHistory = [];     // [{role:'user'|'assistant', content:'...'}]
        const MAX_HISTORY_PAIRS = 6;     // Kirim maks 6 pasang (12 pesan) ke API

        /* ── Render HTML ─────────────────────────────────────────────────── */
        const container = document.createElement('div');
        container.id = 'hkbp-ai-container';
        container.innerHTML = `
<button class="hkbp-ai-launcher" id="hkbpAiLauncher" aria-label="Buka Chat Asisten Gereja">
    <span class="hkbp-ai-launcher-icon">
        <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H5.2L4 17.2V4h16v12z"/></svg>
    </span>
    <span>Tanya Asisten</span>
</button>

<div class="hkbp-ai-widget" id="hkbpAiWidget" role="dialog" aria-hidden="true" aria-label="Chat Asisten HKBP Rajawali">
    <div class="hkbp-ai-header">
        <div class="hkbp-ai-header-brand">
            <div class="hkbp-ai-avatar">
                <img src="${_getBasePath()}assets/logo.png" alt="Logo HKBP" onerror="this.style.display='none'">
            </div>
            <div class="hkbp-ai-title-wrap">
                <h4>Asisten HKBP Rajawali</h4>
                <span><span class="hkbp-ai-status-dot"></span> Online · Data Resmi</span>
            </div>
        </div>
        <div class="hkbp-ai-header-actions">
            <button class="hkbp-ai-icon-btn" id="hkbpAiResetBtn" title="Percakapan Baru" aria-label="Mulai percakapan baru">
                <svg viewBox="0 0 24 24"><path d="M17.65 6.35C16.2 4.9 14.21 4 12 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08c-.82 2.33-3.04 4-5.65 4-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg>
            </button>
            <button class="hkbp-ai-icon-btn" id="hkbpAiCloseBtn" title="Tutup" aria-label="Tutup chat">
                <svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
            </button>
        </div>
    </div>

    <div class="hkbp-ai-body" id="hkbpAiBody" role="log" aria-live="polite"></div>

    <div class="hkbp-ai-footer">
        <form class="hkbp-ai-input-row" id="hkbpAiForm" autocomplete="off">
            <input type="text" class="hkbp-ai-input" id="hkbpAiInput"
                   placeholder="Ketik pertanyaan Anda…" maxlength="500"
                   aria-label="Pertanyaan untuk asisten gereja">
            <button type="submit" class="hkbp-ai-send-btn" id="hkbpAiSendBtn" aria-label="Kirim">
                <svg viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
            </button>
        </form>
        <div class="hkbp-ai-disclaimer">Informasi dari database resmi HKBP Rajawali Pademangan.</div>
    </div>
</div>`;
        document.body.appendChild(container);

        /* ── Referensi DOM ───────────────────────────────────────────────── */
        const launcher  = document.getElementById('hkbpAiLauncher');
        const widget    = document.getElementById('hkbpAiWidget');
        const closeBtn  = document.getElementById('hkbpAiCloseBtn');
        const resetBtn  = document.getElementById('hkbpAiResetBtn');
        const form      = document.getElementById('hkbpAiForm');
        const input     = document.getElementById('hkbpAiInput');
        const sendBtn   = document.getElementById('hkbpAiSendBtn');
        const body      = document.getElementById('hkbpAiBody');

        /* ── Tampilkan pesan selamat datang + chip saran ─────────────────── */
        _showWelcome();

        /* ── Buka / Tutup widget ─────────────────────────────────────────── */
        function toggleWidget(open) {
            const willOpen = (typeof open === 'boolean') ? open : !widget.classList.contains('is-open');
            widget.classList.toggle('is-open', willOpen);
            widget.setAttribute('aria-hidden', String(!willOpen));
            if (willOpen) setTimeout(() => input.focus(), 250);
        }

        launcher.addEventListener('click', () => toggleWidget(true));
        closeBtn.addEventListener('click', () => toggleWidget(false));

        /* Tekan Escape menutup widget */
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && widget.classList.contains('is-open')) toggleWidget(false);
        });

        /* ── Reset percakapan ────────────────────────────────────────────── */
        resetBtn.addEventListener('click', () => {
            if (confirm('Mulai percakapan baru dengan asisten?')) {
                conversationHistory = [];
                sessionId = _genId();
                localStorage.setItem('hkbp_ai_session_id', sessionId);
                body.innerHTML = '';
                _showWelcome();
            }
        });

        /* ── Klik chip saran pertanyaan cepat ───────────────────────────── */
        body.addEventListener('click', (e) => {
            const chip = e.target.closest('.hkbp-ai-chip');
            if (chip && chip.dataset.query) {
                input.value = chip.dataset.query;
                _sendMessage();
            }
        });

        /* ── Submit form ─────────────────────────────────────────────────── */
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            _sendMessage();
        });

        /* ── Kirim pesan ke API ──────────────────────────────────────────── */
        async function _sendMessage() {
            const message = input.value.trim();
            if (!message) return;

            /* Tampilkan bubble user */
            _appendMsg('user', message);
            conversationHistory.push({ role: 'user', content: message });

            input.value    = '';
            input.disabled = true;
            sendBtn.disabled = true;

            /* Tampilkan indikator mengetik */
            const typingId = 'hkbp-typing-' + Date.now();
            const typingEl = document.createElement('div');
            typingEl.id        = typingId;
            typingEl.className = 'hkbp-ai-typing';
            typingEl.innerHTML = '<span></span><span></span><span></span>';
            body.appendChild(typingEl);
            _scrollBottom();

            try {
                /* Siapkan history yang akan dikirim ke server */
                const historyToSend = _trimHistory(conversationHistory.slice(0, -1)); // tidak termasuk pesan terkini

                const res  = await fetch(_getApiPath(), {
                    method  : 'POST',
                    headers : { 'Content-Type': 'application/json' },
                    body    : JSON.stringify({
                        message,
                        session_id: sessionId,
                        history   : historyToSend
                    })
                });

                const payload = await res.json();
                document.getElementById(typingId)?.remove();

                if (payload && payload.success) {
                    const aiReply = payload.reply || '—';
                    _appendMsg('assistant', aiReply, payload.sources || [], payload.timestamp);
                    conversationHistory.push({ role: 'assistant', content: aiReply });

                    /* Update session id jika server merespons dengan id baru */
                    if (payload.session_id) {
                        sessionId = payload.session_id;
                        localStorage.setItem('hkbp_ai_session_id', sessionId);
                    }
                } else {
                    const errMsg = (payload && payload.error)
                        ? payload.error
                        : 'Maaf, terjadi kesalahan saat memproses jawaban. Coba lagi.';
                    _appendMsg('assistant', errMsg);
                }
            } catch (err) {
                document.getElementById(typingId)?.remove();
                _appendMsg('assistant', 'Koneksi ke asisten terputus. Pastikan server aktif dan coba lagi.');
            } finally {
                input.disabled   = false;
                sendBtn.disabled = false;
                input.focus();
                _scrollBottom();
            }
        }

        /* ── Helpers UI ──────────────────────────────────────────────────── */

        function _showWelcome() {
            const el = document.createElement('div');
            el.className = 'hkbp-ai-welcome';
            el.innerHTML = `
<div class="hkbp-ai-msg assistant">
    <div class="hkbp-ai-bubble">
        Horas! 👋 Saya Asisten Virtual HKBP Rajawali Pademangan.<br>
        Ada yang bisa saya bantu hari ini?
    </div>
    <div class="hkbp-ai-chips">
        <button class="hkbp-ai-chip" data-query="Kapan jadwal ibadah minggu ini?">📅 Jadwal Ibadah</button>
        <button class="hkbp-ai-chip" data-query="Bagaimana susunan liturgi ibadah?">📖 Tata Ibadah</button>
        <button class="hkbp-ai-chip" data-query="Apa warta jemaat terbaru?">📰 Warta Jemaat</button>
        <button class="hkbp-ai-chip" data-query="Siapa saja pendeta di gereja ini?">⛪ Pendeta & Pelayan</button>
        <button class="hkbp-ai-chip" data-query="Apa itu Dalihan Na Tolu?">🏛️ Dalihan Na Tolu</button>
    </div>
</div>`;
            body.appendChild(el);
            _scrollBottom();
        }

        function _appendMsg(role, text, sources = [], timestamp = null) {
            const msg = document.createElement('div');
            msg.className = `hkbp-ai-msg ${role}`;

            const bubble = document.createElement('div');
            bubble.className = 'hkbp-ai-bubble';
            bubble.innerHTML = _renderMarkdown(text);

            msg.appendChild(bubble);

            if (role === 'assistant' && sources.length > 0) {
                const srcDiv = document.createElement('div');
                srcDiv.className = 'hkbp-ai-sources';
                srcDiv.innerHTML = sources.map(s =>
                    `<span class="hkbp-ai-source-badge">📚 ${_escapeHtml(s)}</span>`
                ).join('');
                msg.appendChild(srcDiv);
            }

            if (timestamp) {
                const ts = document.createElement('span');
                ts.className = 'hkbp-ai-time';
                ts.textContent = timestamp;
                msg.appendChild(ts);
            }

            body.appendChild(msg);
            _scrollBottom();
        }

        function _scrollBottom() {
            requestAnimationFrame(() => { body.scrollTop = body.scrollHeight; });
        }

        function _trimHistory(hist) {
            const limit = MAX_HISTORY_PAIRS * 2;
            if (hist.length > limit) return hist.slice(-limit);
            return hist;
        }

        function _getApiPath() {
            const path = window.location.pathname;
            /* Bila halaman ada di dalam /admin/, path relatif berubah */
            if (path.includes('/admin/')) return '../api/chat.php';
            return 'api/chat.php';
        }

        function _getBasePath() {
            if (window.location.pathname.includes('/admin/')) return '../';
            return '';
        }
    }

    /* ── Render teks markdown sederhana (bold, italic, bullet, newline) ─── */
    function _renderMarkdown(text) {
        let out = _escapeHtml(text);

        /* Bold **teks** atau __teks__ */
        out = out.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        out = out.replace(/__(.*?)__/g, '<strong>$1</strong>');

        /* Italic _teks_ atau *teks* (tidak dalam **) */
        out = out.replace(/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/g, '<em>$1</em>');
        out = out.replace(/(?<!_)_(?!_)(.+?)(?<!_)_(?!_)/g, '<em>$1</em>');

        /* Bullet list: baris yang diawali • atau - atau * */
        out = out.replace(/(^|\n)[•\-\*] (.+)/g, '$1<li>$2</li>');
        if (out.includes('<li>')) {
            out = out.replace(/(<li>.*<\/li>)/s, '<ul>$1</ul>');
        }

        /* Newlines → <br> di luar list */
        out = out.replace(/\n/g, '<br>');

        return out;
    }

    function _escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function _genId() {
        return Array.from(crypto.getRandomValues(new Uint8Array(16)))
            .map(b => b.toString(16).padStart(2, '0')).join('');
    }

})();
