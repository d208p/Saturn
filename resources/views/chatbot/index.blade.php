@extends('layouts.app')

@section('title', 'Saturn Intelligence')

@push('styles')
<style>
    .saturn-chat { max-width: 920px; margin: 0 auto; }

    /* ---------- Header ---------- */
    .chat-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 22px; }
    .header-main { display: flex; align-items: center; gap: 16px; min-width: 0; }
    .orb {
        position: relative; width: 52px; height: 52px; flex-shrink: 0; border-radius: 16px; display: grid; place-items: center;
        background: radial-gradient(circle at 30% 25%, rgba(234, 208, 143, .28), rgba(198, 161, 91, .1));
        border: 1px solid var(--gold-border); box-shadow: 0 0 34px rgba(198, 161, 91, .18);
    }
    .orb svg { width: 36px; height: 36px; animation: orb-float 6s ease-in-out infinite; }
    @keyframes orb-float { 50% { transform: translateY(-2px) rotate(4deg); } }
    .chat-header h2 { margin: 0 0 3px; font-size: 1.45rem; letter-spacing: -.02em; line-height: 1.2; }
    .chat-header p { margin: 0; color: var(--muted, #8E98AB); font-size: .88rem; }
    .chat-header .bal { font-size: inherit; font-weight: 700; color: var(--gold-bright, #EAD08F); }

    .header-side { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
    .ai-status {
        display: flex; align-items: center; gap: 8px; padding: 7px 13px; border-radius: 100px; white-space: nowrap;
        font-size: .78rem; font-weight: 600; color: var(--muted, #8E98AB); border: 1px solid var(--card-border); background: rgba(255, 255, 255, .03);
    }
    .ai-status span { position: relative; width: 8px; height: 8px; border-radius: 50%; background: var(--green); box-shadow: 0 0 10px rgba(74, 222, 128, .6); }
    .ai-status span::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: var(--green); animation: ping 2.2s ease-out infinite; }
    @keyframes ping { to { transform: scale(3.2); opacity: 0; } }
    .reset-btn {
        padding: 7px 13px; border-radius: 100px; border: 1px solid var(--card-border); background: transparent; color: var(--muted, #8E98AB);
        font-family: inherit; font-size: .78rem; font-weight: 600; cursor: pointer; white-space: nowrap; transition: color .2s, border-color .2s, background .2s;
    }
    .reset-btn:hover:not(:disabled) { color: var(--ivory); border-color: var(--gold-border); background: var(--gold-dim); }
    .reset-btn:disabled { opacity: .45; cursor: not-allowed; }

    /* ---------- Chat card ---------- */
    .chat-card {
        position: relative; display: flex; flex-direction: column; overflow: hidden;
        height: clamp(480px, calc(100vh - 290px), 760px); height: clamp(480px, calc(100svh - 290px), 760px);
        border: 1px solid var(--card-border); border-radius: 20px;
        background: linear-gradient(180deg, rgba(255, 255, 255, .045), rgba(255, 255, 255, .02));
        box-shadow: 0 30px 80px rgba(0, 0, 0, .35), 0 0 70px rgba(198, 161, 91, .05);
    }
    .chat-card::before {
        content: ''; position: absolute; top: -1px; left: 14%; right: 14%; height: 1px; pointer-events: none; z-index: 3;
        background: linear-gradient(90deg, transparent, var(--gold), transparent); opacity: .6;
    }

    .messages-wrap { position: relative; flex: 1; min-height: 0; display: flex; }
    .chat-messages {
        flex: 1; min-width: 0; overflow-y: auto; padding: 26px; display: flex; flex-direction: column; gap: 22px; scroll-behavior: smooth;
        scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, .12) transparent;
    }
    .chat-messages::-webkit-scrollbar { width: 8px; }
    .chat-messages::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, .1); border-radius: 8px; }

    .to-bottom {
        position: absolute; right: 18px; bottom: 14px; width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; cursor: pointer;
        border: 1px solid var(--gold-border); background: rgba(14, 22, 40, .92); color: var(--gold-bright, #EAD08F);
        box-shadow: 0 10px 30px rgba(0, 0, 0, .4); backdrop-filter: blur(8px); transition: transform .2s, background .2s; z-index: 2;
    }
    .to-bottom:hover { transform: translateY(-2px); background: var(--gold-dim); }
    .to-bottom svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

    /* ---------- Messages ---------- */
    .chat-message { display: flex; align-items: flex-start; gap: 11px; max-width: 92%; }
    .chat-message.enter { animation: msg-in .55s var(--ease-out, cubic-bezier(.2, .8, .2, 1)) backwards; }
    .chat-message.bot-message.enter { animation-name: bot-in; }
    @keyframes msg-in { from { opacity: 0; transform: translate3d(0, 14px, 0) scale(.985); } to { opacity: 1; transform: none; } }
    @keyframes bot-in { from { opacity: 0; transform: translate3d(0, 14px, 0); filter: blur(6px); } to { opacity: 1; transform: none; filter: blur(0); } }

    .bot-message { align-self: flex-start; }
    .user-message { align-self: flex-end; flex-direction: row-reverse; }

    .message-avatar {
        flex-shrink: 0; width: 34px; height: 34px; display: grid; place-items: center; border-radius: 11px;
        background: var(--gold-dim); border: 1px solid var(--gold-border); color: var(--gold-bright, #EAD08F); font-weight: 800; font-size: .9rem;
    }
    .message-avatar svg { width: 22px; height: 22px; }
    .user-message .message-avatar { background: rgba(255, 255, 255, .07); border-color: var(--card-border); color: var(--ivory); }

    .message-content { min-width: 0; max-width: 100%; }
    .message-name { margin-bottom: 6px; font-size: .68rem; font-weight: 800; letter-spacing: .09em; color: var(--gold); }
    .user-message .message-name { text-align: right; color: var(--muted, #8E98AB); }

    .message-body {
        padding: 13px 17px; border-radius: 4px 16px 16px 16px; border: 1px solid var(--card-border); background: rgba(255, 255, 255, .045);
        line-height: 1.65; font-size: .93rem; overflow-wrap: anywhere;
    }
    .user-message .message-body {
        border-radius: 16px 4px 16px 16px; border-color: var(--gold-border); white-space: pre-wrap;
        background: linear-gradient(135deg, rgba(198, 161, 91, .26), rgba(198, 161, 91, .11));
    }
    .error-message .message-body { border-color: rgba(248, 113, 113, .4); background: var(--red-dim); border-left: 3px solid var(--red); }

    .message-meta { display: flex; align-items: center; gap: 12px; margin-top: 6px; min-height: 22px; font-size: .7rem; color: var(--slate); }
    .user-message .message-meta { justify-content: flex-end; }
    .msg-action {
        padding: 3px 9px; border-radius: 100px; border: 1px solid transparent; background: transparent; color: var(--slate);
        font-family: inherit; font-size: .7rem; font-weight: 600; cursor: pointer; transition: color .2s, border-color .2s, background .2s, opacity .2s;
    }
    .msg-action:hover { color: var(--ivory); border-color: var(--card-border); background: rgba(255, 255, 255, .04); }
    .msg-action.retry { color: #fecaca; border-color: rgba(248, 113, 113, .35); }
    .msg-action.retry:hover { background: var(--red-dim); }
    .bot-message .msg-action.copy { opacity: 0; }
    .bot-message:hover .msg-action.copy, .msg-action.copy:focus-visible, .msg-action.copy.done { opacity: 1; }
    @media (hover: none) { .bot-message .msg-action.copy { opacity: 1; } }

    /* Typing indicator */
    .typing .message-body { display: flex; align-items: center; gap: 5px; padding: 17px 19px; }
    .typing .message-body i { width: 7px; height: 7px; border-radius: 50%; background: var(--gold); animation: dot 1.3s ease-in-out infinite; }
    .typing .message-body i:nth-child(2) { animation-delay: .16s; }
    .typing .message-body i:nth-child(3) { animation-delay: .32s; }
    @keyframes dot { 0%, 60%, 100% { transform: translateY(0); opacity: .35; } 30% { transform: translateY(-5px); opacity: 1; } }

    /* Markdown formatting */
    .markdown-body > :first-child { margin-top: 0; }
    .markdown-body > :last-child { margin-bottom: 0; }
    .markdown-body p { margin: 9px 0; }
    .markdown-body h1, .markdown-body h2, .markdown-body h3, .markdown-body h4 { line-height: 1.35; margin: 19px 0 9px; color: var(--gold-bright, #EAD08F); }
    .markdown-body h1 { font-size: 1.2rem; }
    .markdown-body h2 { font-size: 1.08rem; }
    .markdown-body h3, .markdown-body h4 { font-size: .98rem; }
    .markdown-body strong { color: var(--gold-bright, #EAD08F); font-weight: 750; }
    .markdown-body ul, .markdown-body ol { padding-left: 22px; margin: 10px 0; }
    .markdown-body li { margin: 5px 0; padding-left: 3px; }
    .markdown-body li::marker { color: var(--gold); }
    .markdown-body blockquote { margin: 13px 0; padding: 10px 14px; border-left: 3px solid var(--gold); background: rgba(198, 161, 91, .07); color: var(--muted, #8E98AB); border-radius: 0 8px 8px 0; }
    .markdown-body hr { border: 0; border-top: 1px solid var(--card-border); margin: 16px 0; }
    .markdown-body a { color: var(--gold-bright, #EAD08F); text-decoration: underline; text-underline-offset: 3px; }
    .markdown-body code { padding: 2px 6px; border-radius: 5px; background: rgba(255, 255, 255, .09); font-size: .88em; }
    .markdown-body pre { overflow-x: auto; padding: 13px; border-radius: 10px; background: rgba(0, 0, 0, .32); }
    .markdown-body pre code { padding: 0; background: transparent; }
    .markdown-body table { display: block; width: 100%; overflow-x: auto; border-collapse: collapse; margin: 13px 0; font-size: .85rem; }
    .markdown-body th, .markdown-body td { padding: 9px 12px; border: 1px solid var(--card-border); text-align: left; white-space: normal; }
    .markdown-body th { color: var(--gold-bright, #EAD08F); background: rgba(198, 161, 91, .09); }
    .markdown-body img { max-width: 100%; height: auto; }

    /* ---------- Suggestions ---------- */
    .chat-suggestions { display: flex; gap: 8px; padding: 12px 18px; border-top: 1px solid var(--card-border); overflow-x: auto; scrollbar-width: none; }
    .chat-suggestions::-webkit-scrollbar { display: none; }

    .quick-prompt {
        display: inline-flex; align-items: center; gap: 10px; flex-shrink: 0; padding: 7px 14px; border: 1px solid var(--card-border); border-radius: 100px;
        background: rgba(255, 255, 255, .035); color: inherit; font-family: inherit; font-size: .78rem; font-weight: 600; cursor: pointer; white-space: nowrap;
        transition: border-color .2s, background .2s, color .2s, transform .25s var(--ease-out, ease), box-shadow .3s;
    }
    .quick-prompt:hover:not(:disabled) { border-color: var(--gold-border); background: var(--gold-dim); color: var(--gold-bright, #EAD08F); }
    .quick-prompt:active:not(:disabled) { transform: scale(.97); }
    .quick-prompt:disabled { opacity: .5; cursor: not-allowed; }
    .quick-prompt .qp-ico, .quick-prompt .qp-arrow { display: none; }

    /* First-visit state: large cards inside the conversation */
    .chat-suggestions.is-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 2px 0 4px 45px; border-top: 0; overflow: visible; }
    .is-cards .quick-prompt {
        justify-content: flex-start; gap: 14px; padding: 15px 16px; border-radius: 14px; font-size: .88rem; white-space: normal; text-align: left;
        background: rgba(255, 255, 255, .04); animation: msg-in .6s var(--ease-out, ease) backwards;
    }
    .is-cards .quick-prompt:nth-child(1) { animation-delay: .35s; }
    .is-cards .quick-prompt:nth-child(2) { animation-delay: .43s; }
    .is-cards .quick-prompt:nth-child(3) { animation-delay: .51s; }
    .is-cards .quick-prompt:nth-child(4) { animation-delay: .59s; }
    .is-cards .quick-prompt:hover:not(:disabled) { transform: translateY(-3px); box-shadow: 0 16px 40px rgba(0, 0, 0, .3), 0 0 30px rgba(198, 161, 91, .08); }
    .is-cards .qp-ico {
        display: grid; place-items: center; width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0;
        background: var(--gold-dim); border: 1px solid var(--gold-border); color: var(--gold-bright, #EAD08F);
    }
    .qp-ico svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .is-cards .qp-label { flex: 1; }
    .is-cards .qp-arrow { display: block; width: 16px; height: 16px; fill: none; stroke: var(--slate); stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; transition: transform .25s var(--ease-out, ease), stroke .2s; }
    .is-cards .quick-prompt:hover:not(:disabled) .qp-arrow { transform: translate(3px, -3px); stroke: var(--gold-bright, #EAD08F); }

    /* ---------- Input ---------- */
    .chat-form { display: flex; align-items: flex-end; gap: 10px; padding: 14px 18px 16px; border-top: 1px solid var(--card-border); background: rgba(0, 0, 0, .18); }
    .input-shell { position: relative; flex: 1; min-width: 0; }
    .chat-form textarea {
        display: block; width: 100%; min-height: 48px; max-height: 140px; resize: none; padding: 13px 16px; border: 1px solid var(--card-border); border-radius: 14px;
        background: rgba(255, 255, 255, .045); color: inherit; font-family: inherit; font-size: .93rem; line-height: 1.45; outline: none;
        transition: border-color .2s, box-shadow .3s, background .2s;
    }
    .chat-form textarea::placeholder { color: var(--slate); }
    .chat-form textarea:focus { border-color: var(--gold-border); box-shadow: 0 0 0 4px rgba(198, 161, 91, .1); background: rgba(255, 255, 255, .06); }
    .chat-form textarea:disabled { opacity: .6; }
    .char-count { position: absolute; right: 12px; bottom: -17px; font-size: .68rem; color: var(--slate); font-variant-numeric: tabular-nums; }
    .char-count.warn { color: #fbbf24; }

    .chat-form button[type="submit"] {
        position: relative; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 48px; padding: 0 20px; border: none; border-radius: 14px;
        background: var(--gold); color: var(--midnight); font-family: inherit; font-size: .9rem; font-weight: 800; cursor: pointer; white-space: nowrap;
        transition: transform .2s, box-shadow .25s, opacity .2s;
    }
    .chat-form button[type="submit"]::after {
        content: ''; position: absolute; top: 0; left: -80%; width: 55%; height: 100%; pointer-events: none;
        background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .5), transparent); transform: skewX(-20deg); transition: left .8s var(--ease-out, ease);
    }
    .chat-form button[type="submit"]:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 10px 28px rgba(198, 161, 91, .38); }
    .chat-form button[type="submit"]:hover:not(:disabled)::after { left: 130%; }
    .chat-form button[type="submit"] svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; transition: transform .25s var(--ease-out, ease); }
    .chat-form button[type="submit"]:hover:not(:disabled) svg { transform: translateX(3px); }
    .chat-form button[type="submit"].is-empty { opacity: .55; }
    .chat-form button[type="submit"]:disabled { opacity: .75; cursor: not-allowed; }
    .chat-form .spin { width: 15px; height: 15px; border-radius: 50%; border: 2px solid rgba(11, 18, 32, .25); border-top-color: var(--midnight); animation: spin .7s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }

    .chat-disclaimer { margin: 14px 0 0; text-align: center; font-size: .76rem; color: var(--slate); }

    @media (max-width: 600px) {
        .chat-header { align-items: flex-start; flex-direction: column; }
        .header-side { width: 100%; justify-content: space-between; }
        .chat-card { height: clamp(440px, calc(100vh - 330px), 700px); height: clamp(440px, calc(100svh - 330px), 700px); border-radius: 16px; }
        .chat-messages { padding: 16px; }
        .chat-message { max-width: 100%; }
        .chat-suggestions { padding: 10px 12px; }
        .chat-suggestions.is-cards { grid-template-columns: 1fr; padding-left: 0; }
        .chat-form { padding: 11px 12px 14px; }
        .chat-form button[type="submit"] { padding: 0 15px; }
        .chat-form button[type="submit"] .label { display: none; }
    }
</style>
@endpush

@section('content')
@php
    $chatUser = auth()->user();
    $chatInitial = mb_strtoupper(mb_substr($chatUser->name ?? 'U', 0, 1));
@endphp

{{-- Shared Saturn mark, reused by the header and every bot avatar. --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
        <linearGradient id="chat-planet" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#F6E5B4"/><stop offset=".5" stop-color="#C6A15B"/><stop offset="1" stop-color="#8f6a30"/>
        </linearGradient>
        <symbol id="chat-saturn" viewBox="0 0 48 48">
            <g transform="rotate(-24 24 24)" fill="none" stroke="#EAD08F" stroke-width="2.4" stroke-linecap="round">
                <path d="M3.5 24A20.5 6.5 0 0 1 44.5 24" opacity=".55"/>
            </g>
            <circle cx="24" cy="24" r="10.5" fill="url(#chat-planet)"/>
            <g transform="rotate(-24 24 24)" fill="none" stroke="#EAD08F" stroke-width="2.4" stroke-linecap="round">
                <path d="M3.5 24A20.5 6.5 0 0 0 44.5 24"/>
            </g>
        </symbol>
    </defs>
</svg>

<div class="saturn-chat">

    <div class="chat-header">
        <div class="header-main">
            <div class="orb" aria-hidden="true"><svg><use href="#chat-saturn"/></svg></div>
            <div>
                <h2>Saturn AI</h2>
                <p>
                    Asistentul tău pentru investiții și platforma Saturn.
                    Sold disponibil: <span class="bal stat-value">€{{ number_format((float) ($chatUser->balance ?? 0), 2) }}</span>
                </p>
            </div>
        </div>
        <div class="header-side">
            <button type="button" class="reset-btn" id="chat-reset" hidden>Conversație nouă</button>
            <div class="ai-status">
                <span></span>
                AI Assistant
            </div>
        </div>
    </div>

    <div class="chat-card">

        <!-- Messages -->
        <div class="messages-wrap">
            <div id="chat-messages" class="chat-messages" role="log" aria-live="polite" aria-relevant="additions" aria-label="Conversație cu Saturn AI">

                <div class="chat-message bot-message enter" id="chat-welcome">
                    <div class="message-avatar"><svg aria-hidden="true"><use href="#chat-saturn"/></svg></div>

                    <div class="message-content">
                        <div class="message-name">SATURN AI</div>
                        <div class="message-body markdown-body">
                            <p>Salut, {{ $chatUser->name }}!</p>
                            <p>
                                Sunt asistentul tău Saturn. Te pot ajuta să înțelegi
                                platforma, să analizezi portofoliul sau să compari
                                oportunitățile de investiții disponibile.
                            </p>
                            <p>Cu ce începem?</p>
                        </div>
                    </div>
                </div>

                <!-- Quick prompts -->
                <div class="chat-suggestions is-cards" id="chat-suggestions">

                    <button type="button" class="quick-prompt"
                        data-prompt="Analizează-mi portofoliul și spune-mi ce observi.">
                        <span class="qp-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 20V4"/><path d="M4 20h16"/><rect x="7" y="12" width="3" height="8"/><rect x="12" y="8" width="3" height="12"/><rect x="17" y="15" width="3" height="5"/></svg></span>
                        <span class="qp-label">Analizează-mi portofoliul</span>
                        <svg class="qp-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7"/><path d="M9 7h8v8"/></svg>
                    </button>

                    <button type="button" class="quick-prompt"
                        data-prompt="Ce investiții sunt disponibile acum pe Saturn?">
                        <span class="qp-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"/></svg></span>
                        <span class="qp-label">Oportunități disponibile</span>
                        <svg class="qp-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7"/><path d="M9 7h8v8"/></svg>
                    </button>

                    <button type="button" class="quick-prompt"
                        data-prompt="Cum funcționează distribuirea profiturilor?">
                        <span class="qp-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H18v3"/><path d="M4 7.5V17a2 2 0 0 0 2 2h12a1 1 0 0 0 1-1V9a1 1 0 0 0-1-1H6.5A2.5 2.5 0 0 1 4 7.5z"/><circle cx="15.5" cy="13.5" r="1"/></svg></span>
                        <span class="qp-label">Distribuirea profiturilor</span>
                        <svg class="qp-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7"/><path d="M9 7h8v8"/></svg>
                    </button>

                    <button type="button" class="quick-prompt"
                        data-prompt="Explică-mi Secondary Market.">
                        <span class="qp-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 7h12l-3-3"/><path d="M17 17H5l3 3"/></svg></span>
                        <span class="qp-label">Secondary Market</span>
                        <svg class="qp-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7"/><path d="M9 7h8v8"/></svg>
                    </button>

                </div>

            </div>

            <button type="button" class="to-bottom" id="to-bottom" hidden aria-label="Derulează la ultimele mesaje">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M6 13l6 6 6-6"/></svg>
            </button>
        </div>

        <!-- Input -->
        <form id="chat-form" class="chat-form" novalidate>

            <div class="input-shell">
                <textarea
                    id="chat-input"
                    rows="1"
                    placeholder="Întreabă Saturn AI..."
                    aria-label="Mesajul tău către Saturn AI"
                    autocomplete="off"
                    maxlength="1000"
                    required
                ></textarea>
                <span class="char-count" id="chat-count" hidden></span>
            </div>

            <button type="submit" id="chat-submit" class="is-empty">
                <span class="label">Trimite</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>
            </button>

        </form>

    </div>

    <p class="chat-disclaimer">
        Informațiile oferite de Saturn AI au scop informativ și nu garantează
        rezultate sau randamente ale investițiilor.
    </p>

</div>
@endsection

@push('scripts')
<!-- Markdown parser -->
<script src="https://cdn.jsdelivr.net/npm/marked@18.2.0/lib/marked.umd.js"></script>

<!-- HTML sanitizer -->
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.4.18/dist/purify.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');
    const chatSubmit = document.getElementById('chat-submit');
    const chatCount = document.getElementById('chat-count');
    const chatCard = document.querySelector('.chat-card');
    const suggestions = document.getElementById('chat-suggestions');
    const welcome = document.getElementById('chat-welcome');
    const resetBtn = document.getElementById('chat-reset');
    const toBottom = document.getElementById('to-bottom');
    const quickPrompts = document.querySelectorAll('.quick-prompt');

    const askUrl = @json(route('chatbot.ask'));
    const csrfToken = @json(csrf_token());
    const userInitial = @json($chatInitial);

    const SEND_ICON = chatSubmit.innerHTML;
    const history = [];
    let isSending = false;
    let started = false;
    let typingEl = null;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /**
     * Render Markdown safely.
     * User messages are always displayed as plain text.
     */
    function renderMarkdown(text) {
        if (!window.marked || !window.DOMPurify) {
            return null;
        }

        // Links from the assistant always open in a new tab, safely.
        if (!window.__saturnPurifyHook) {
            window.DOMPurify.addHook('afterSanitizeAttributes', node => {
                if (node.tagName === 'A') {
                    node.setAttribute('target', '_blank');
                    node.setAttribute('rel', 'noopener noreferrer');
                }
            });
            window.__saturnPurifyHook = true;
        }

        const html = window.marked.parse(text, {
            gfm: true,
            breaks: true
        });

        return window.DOMPurify.sanitize(html, {
            USE_PROFILES: {
                html: true
            }
        });
    }

    /* ---------- Scrolling ---------- */

    function distanceFromBottom() {
        return chatMessages.scrollHeight - chatMessages.scrollTop - chatMessages.clientHeight;
    }

    function scrollToBottom() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    chatMessages.addEventListener('scroll', () => {
        toBottom.hidden = distanceFromBottom() < 140;
    }, { passive: true });

    toBottom.addEventListener('click', scrollToBottom);

    /* ---------- Small helpers ---------- */

    function timeLabel() {
        try {
            return new Date().toLocaleTimeString('ro-RO', { hour: '2-digit', minute: '2-digit' });
        } catch (e) {
            return '';
        }
    }

    async function copyText(text) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (e) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            let ok = false;
            try { ok = document.execCommand('copy'); } catch (err) {}
            ta.remove();
            return ok;
        }
    }

    /**
     * Append a message to the conversation.
     * options.error  -> styled as an error bubble
     * options.retry  -> adds a "try again" button to the bubble
     */
    function appendMessage(role, text, options = {}) {

        const isUser = role === 'user';

        const wrapper = document.createElement('div');
        wrapper.className = `chat-message ${isUser ? 'user-message' : 'bot-message'} enter`;
        if (options.error) {
            wrapper.classList.add('error-message');
        }

        const avatar = document.createElement('div');
        avatar.className = 'message-avatar';
        if (isUser) {
            avatar.textContent = userInitial || 'U';
        } else {
            avatar.innerHTML = '<svg aria-hidden="true"><use href="#chat-saturn"/></svg>';
        }

        const content = document.createElement('div');
        content.className = 'message-content';

        const label = document.createElement('div');
        label.className = 'message-name';
        label.textContent = isUser ? 'TU' : 'SATURN AI';

        const body = document.createElement('div');
        body.className = 'message-body';

        if (isUser) {
            body.textContent = text;
        } else {
            body.classList.add('markdown-body');

            const safeHtml = options.error ? null : renderMarkdown(text);

            if (safeHtml !== null) {
                body.innerHTML = safeHtml;
            } else {
                body.textContent = text;
            }
        }

        const meta = document.createElement('div');
        meta.className = 'message-meta';

        const time = document.createElement('span');
        time.textContent = timeLabel();
        meta.appendChild(time);

        if (!isUser && !options.error) {
            const copy = document.createElement('button');
            copy.type = 'button';
            copy.className = 'msg-action copy';
            copy.textContent = 'Copiază';
            copy.addEventListener('click', async () => {
                const ok = await copyText(text);
                copy.textContent = ok ? 'Copiat' : 'Nu s-a putut copia';
                copy.classList.add('done');
                setTimeout(() => {
                    copy.textContent = 'Copiază';
                    copy.classList.remove('done');
                }, 1600);
            });
            meta.appendChild(copy);
        }

        if (options.retry) {
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'msg-action retry';
            retry.textContent = 'Încearcă din nou';
            retry.addEventListener('click', () => {
                if (isSending) return;
                wrapper.remove();
                options.retry();
            });
            meta.appendChild(retry);
        }

        content.appendChild(label);
        content.appendChild(body);
        content.appendChild(meta);

        wrapper.appendChild(avatar);
        wrapper.appendChild(content);

        chatMessages.appendChild(wrapper);

        scrollToBottom();

        return wrapper;
    }

    /* ---------- Typing indicator ---------- */

    function showTyping() {
        if (typingEl) return;

        typingEl = document.createElement('div');
        typingEl.className = 'chat-message bot-message typing enter';
        typingEl.setAttribute('role', 'status');
        typingEl.setAttribute('aria-label', 'Saturn AI scrie un răspuns');
        typingEl.innerHTML =
            '<div class="message-avatar"><svg aria-hidden="true"><use href="#chat-saturn"/></svg></div>' +
            '<div class="message-content"><div class="message-name">SATURN AI</div>' +
            '<div class="message-body"><i></i><i></i><i></i></div></div>';

        chatMessages.appendChild(typingEl);
        scrollToBottom();
    }

    function hideTyping() {
        if (typingEl) {
            typingEl.remove();
            typingEl = null;
        }
    }

    /**
     * Toggle input state while waiting for Groq.
     */
    function setLoading(loading) {

        isSending = loading;

        chatInput.disabled = loading;
        chatSubmit.disabled = loading;
        resetBtn.disabled = loading;

        quickPrompts.forEach(button => {
            button.disabled = loading;
        });

        chatSubmit.innerHTML = loading
            ? '<span class="spin" aria-hidden="true"></span><span class="label">Se gândește...</span>'
            : SEND_ICON;
    }

    /**
     * Human-friendly error text for the most common failures.
     */
    function errorText(status, data) {
        if (status === 419) return 'Sesiunea a expirat. Reîncarcă pagina și încearcă din nou.';
        if (status === 401) return 'Nu mai ești autentificat. Reconectează-te pentru a continua.';
        if (status === 429) return 'Prea multe cereri într-un timp scurt. Așteaptă puțin și încearcă din nou.';
        if (data && typeof data.message === 'string' && data.message) return data.message;
        return 'A apărut o eroare. Încearcă din nou.';
    }

    /**
     * First message: the prompt cards turn into a compact row above the input.
     */
    function startConversation() {
        if (started) return;
        started = true;
        suggestions.classList.remove('is-cards');
        chatCard.insertBefore(suggestions, chatForm);
        resetBtn.hidden = false;
    }

    /**
     * Send a message to Saturn AI.
     * isRetry: the user bubble is already on screen, so do not add it again.
     */
    async function sendPrompt(messageText, isRetry = false) {

        const message = messageText.trim();

        if (!message || isSending) {
            return;
        }

        startConversation();

        if (!isRetry) {
            appendMessage('user', message);
        }

        chatInput.value = '';
        autosize();
        updateInputState();

        setLoading(true);
        showTyping();

        const retry = () => sendPrompt(message, true);
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 60000);

        try {

            const response = await fetch(askUrl, {
                method: 'POST',
                signal: controller.signal,

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },

                body: JSON.stringify({
                    message: message,
                    history: history.slice(-8)
                })
            });

            const data = await response.json().catch(() => ({}));

            hideTyping();

            if (!response.ok) {

                appendMessage('assistant', errorText(response.status, data), { error: true, retry });

                return;
            }

            if (typeof data.reply !== 'string' || !data.reply.trim()) {

                appendMessage(
                    'assistant',
                    'Nu am putut genera un răspuns. Încearcă din nou.',
                    { error: true, retry }
                );

                return;
            }

            appendMessage('assistant', data.reply);

            history.push({
                role: 'user',
                content: message
            });

            history.push({
                role: 'assistant',
                content: data.reply
            });

        } catch (error) {

            hideTyping();

            appendMessage(
                'assistant',
                error && error.name === 'AbortError'
                    ? 'Răspunsul durează prea mult. Încearcă din nou.'
                    : 'A apărut o eroare de conexiune. Verifică internetul și încearcă din nou.',
                { error: true, retry }
            );

            console.error('Saturn AI request failed:', error);

        } finally {

            clearTimeout(timeout);
            hideTyping();
            setLoading(false);
            chatInput.focus();

        }
    }

    /* ---------- Input behaviour ---------- */

    function autosize() {
        chatInput.style.height = 'auto';
        chatInput.style.height = Math.min(chatInput.scrollHeight, 140) + 'px';
    }

    function updateInputState() {
        const len = chatInput.value.length;
        chatSubmit.classList.toggle('is-empty', chatInput.value.trim() === '');

        if (len >= 800) {
            chatCount.hidden = false;
            chatCount.textContent = len + ' / 1000';
            chatCount.classList.toggle('warn', len >= 950);
        } else {
            chatCount.hidden = true;
        }
    }

    chatInput.addEventListener('input', () => {
        autosize();
        updateInputState();
    });

    // Enter sends, Shift+Enter adds a new line.
    chatInput.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            sendPrompt(chatInput.value);
        }
    });

    chatForm.addEventListener('submit', event => {

        event.preventDefault();

        sendPrompt(chatInput.value);

    });

    quickPrompts.forEach(button => {

        button.addEventListener('click', () => {

            sendPrompt(button.dataset.prompt || button.textContent);

        });

    });

    /* ---------- New conversation ---------- */

    resetBtn.addEventListener('click', () => {
        if (isSending) return;

        history.length = 0;
        started = false;

        Array.from(chatMessages.querySelectorAll('.chat-message')).forEach(el => {
            if (el !== welcome) el.remove();
        });

        suggestions.classList.add('is-cards');
        chatMessages.appendChild(suggestions);

        resetBtn.hidden = true;
        toBottom.hidden = true;
        chatMessages.scrollTop = 0;
        chatInput.focus();
    });

    updateInputState();
    chatInput.focus({ preventScroll: true });

});
</script>
@endpush