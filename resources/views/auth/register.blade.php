<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B1220">
    <title>Register — Saturn</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tab.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --midnight: #0B1220;
            --midnight-deep: #070C16;
            --ivory: #F5F2EA;
            --gold: #C6A15B;
            --gold-bright: #EAD08F;
            --slate: #667085;
            --muted: #8E98AB;
            --gold-dim: rgba(198, 161, 91, 0.15);
            --gold-border: rgba(198, 161, 91, 0.35);
            --card-bg: rgba(255, 255, 255, 0.03);
            --card-border: rgba(255, 255, 255, 0.07);
            --red: #f87171;
            --red-dim: rgba(248, 113, 113, 0.1);
            --green: #4ade80;
            --ease: cubic-bezier(.2, .8, .2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Manrope', system-ui, sans-serif;
            background: var(--midnight);
            color: var(--ivory);
            line-height: 1.6;
            min-height: 100vh;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; text-decoration: none; }
        :focus-visible { outline: 2px solid var(--gold-bright); outline-offset: 3px; border-radius: 6px; }
        [hidden] { display: none !important; }

        /* ---------- Ambient background ---------- */
        .bg-aurora {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background:
                radial-gradient(1000px 700px at 85% -10%, rgba(198, 161, 91, .10), transparent 60%),
                radial-gradient(900px 700px at -10% 60%, rgba(70, 95, 175, .13), transparent 60%),
                radial-gradient(700px 500px at 70% 110%, rgba(198, 161, 91, .07), transparent 60%);
        }
        #bgStars { position: fixed; inset: 0; z-index: 0; pointer-events: none; }

        /* ---------- Shell ---------- */
        .auth-shell {
            position: relative; z-index: 1;
            display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
            min-height: 100vh; min-height: 100svh;
        }

        .logo { display: flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: -0.03em; }
        .logo-img { max-width: 60px; }

        /* ---------- Brand panel ---------- */
        .brand-panel {
            position: sticky; top: 0; align-self: start; height: 100vh; height: 100svh;
            overflow: hidden; display: flex; flex-direction: column; justify-content: space-between;
            padding: 32px 56px 44px; border-right: 1px solid var(--card-border);
            background: radial-gradient(ellipse at 50% 38%, rgba(198, 161, 91, .07), transparent 62%), linear-gradient(180deg, rgba(7, 12, 22, .3), rgba(7, 12, 22, .7));
        }
        .brand-panel::after {
            content: ''; position: absolute; top: 0; right: -1px; bottom: 0; width: 1px; pointer-events: none;
            background: linear-gradient(180deg, transparent, rgba(198, 161, 91, .5) 35%, transparent 75%);
        }
        .brand-panel .logo { position: relative; z-index: 2; animation: fade-in 1s var(--ease) .1s backwards; }

        .panel-planet {
            position: absolute; left: 50%; top: 38%; width: min(110%, 760px); aspect-ratio: 1; translate: -50% -50%; pointer-events: none; z-index: 0;
            animation: planet-in 2s var(--ease) .2s backwards;
        }
        .panel-planet canvas { width: 100%; height: 100%; display: block; }
        @keyframes planet-in { from { opacity: 0; scale: .72; } to { opacity: 1; scale: 1; } }

        .panel-copy { position: relative; z-index: 2; max-width: 520px; }
        .panel-title {
            font-size: clamp(2rem, 3.4vw, 3rem); font-weight: 800; letter-spacing: -0.035em; line-height: 1.08; margin-bottom: 14px; text-wrap: balance;
            animation: rise .9s var(--ease) .45s backwards;
        }
        .panel-sub { color: var(--muted); font-size: 1.05rem; margin-bottom: 26px; animation: rise .9s var(--ease) .6s backwards; }
        .panel-list { list-style: none; }
        .panel-list li { display: flex; align-items: center; gap: 12px; padding: 7px 0; font-size: .95rem; animation: rise .8s var(--ease) backwards; }
        .panel-list li:nth-child(1) { animation-delay: .75s; }
        .panel-list li:nth-child(2) { animation-delay: .85s; }
        .panel-list li:nth-child(3) { animation-delay: .95s; }
        .tick {
            width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center;
            background: var(--gold-dim); border: 1px solid var(--gold-border); color: var(--gold-bright);
        }
        .tick svg { width: 12px; height: 12px; fill: none; stroke: currentColor; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }

        /* ---------- Form side ---------- */
        .auth-side { display: flex; flex-direction: column; min-width: 0; min-height: 100vh; min-height: 100svh; }
        .side-head { display: flex; align-items: center; justify-content: flex-end; padding: 28px 40px 0; animation: fade-in 1s var(--ease) .2s backwards; }
        .side-head .logo { display: none; }

        .back-link { font-size: .9rem; font-weight: 500; color: var(--muted); display: inline-flex; gap: 8px; transition: color .2s, gap .25s var(--ease); }
        .back-link:hover { color: var(--ivory); gap: 12px; }

        .auth-main { flex: 1; display: flex; align-items: center; justify-content: center; padding: 24px 24px 56px; }

        .auth-card {
            position: relative; width: 100%; max-width: var(--card-w, 420px); padding: 40px;
            background: linear-gradient(180deg, rgba(255, 255, 255, .055), rgba(255, 255, 255, .02));
            border: 1px solid var(--card-border); border-radius: 22px;
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 40px 100px rgba(0, 0, 0, .45), 0 0 90px rgba(198, 161, 91, .06);
            animation: card-in .9s var(--ease) .15s backwards;
        }
        .auth-card::before {
            content: ''; position: absolute; top: -1px; left: 14%; right: 14%; height: 1px; pointer-events: none;
            background: linear-gradient(90deg, transparent, var(--gold), transparent); opacity: .7;
        }
        .auth-card.shake { animation: card-in .9s var(--ease) .15s backwards, shake .55s ease 1s; }

        .auth-card h1 { font-size: 1.7rem; font-weight: 800; letter-spacing: -0.03em; line-height: 1.2; margin-bottom: 6px; }
        .auth-card .subhead { color: var(--muted); font-size: .95rem; margin-bottom: 28px; }

        .rise { animation: rise .8s var(--ease) backwards; animation-delay: calc(var(--i, 0) * 65ms + .3s); }

        @keyframes rise { from { opacity: 0; transform: translate3d(0, 18px, 0); } to { opacity: 1; transform: none; } }
        @keyframes fade-in { from { opacity: 0; } to { opacity: 1; } }
        @keyframes card-in { from { opacity: 0; transform: translate3d(0, 28px, 0) scale(.98); } to { opacity: 1; transform: none; } }
        @keyframes shake { 0%, 100% { translate: 0; } 20% { translate: -8px; } 40% { translate: 7px; } 60% { translate: -5px; } 80% { translate: 3px; } }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ---------- Alerts ---------- */
        .alert {
            display: flex; gap: 10px; align-items: flex-start; background: var(--red-dim); border: 1px solid rgba(248, 113, 113, .32);
            color: #fecaca; border-radius: 12px; padding: 13px 15px; font-size: .85rem; margin-bottom: 20px;
        }
        .alert > svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 1px; fill: none; stroke: var(--red); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .alert ul { list-style: none; }
        .alert li { padding: 1px 0; }
        .alert-success { background: rgba(74, 222, 128, .1); border-color: rgba(74, 222, 128, .3); color: #bbf7d0; }
        .alert-success > svg { stroke: var(--green); }

        /* ---------- Form ---------- */
        form { display: flex; flex-direction: column; gap: 18px; }

        .field label { display: block; font-size: .85rem; font-weight: 600; margin-bottom: 8px; color: var(--ivory); }

        .input-wrap { position: relative; }
        .input-wrap .ico {
            position: absolute; left: 14px; top: 50%; translate: 0 -50%; width: 18px; height: 18px; pointer-events: none;
            fill: none; stroke: var(--slate); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; transition: stroke .2s;
        }
        .input-wrap:focus-within .ico { stroke: var(--gold); }

        .field input {
            width: 100%; padding: 14px 14px 14px 44px; border-radius: 12px; border: 1px solid var(--card-border);
            background: rgba(0, 0, 0, .28); color: var(--ivory); font-family: inherit; font-size: .95rem; outline: none;
            transition: border-color .2s, box-shadow .3s, background .2s;
        }
        .field input.has-toggle { padding-right: 48px; }
        .field input::placeholder { color: var(--slate); }
        .field input:hover { border-color: rgba(255, 255, 255, .14); }
        .field input:focus { border-color: var(--gold-border); box-shadow: 0 0 0 4px rgba(198, 161, 91, .1); background: rgba(0, 0, 0, .36); }
        .field input.field-error { border-color: var(--red); box-shadow: 0 0 0 4px rgba(248, 113, 113, .08); }
        .field input:-webkit-autofill { -webkit-text-fill-color: var(--ivory); caret-color: var(--ivory); box-shadow: 0 0 0 100px #0f1729 inset; border-color: var(--gold-border); }

        .pw-toggle {
            position: absolute; right: 6px; top: 50%; translate: 0 -50%; width: 38px; height: 38px; border: 0; border-radius: 9px;
            background: transparent; color: var(--slate); cursor: pointer; display: grid; place-items: center; transition: color .2s, background .2s;
        }
        .pw-toggle:hover { color: var(--ivory); background: rgba(255, 255, 255, .05); }
        .pw-toggle svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .pw-toggle .eye-off { display: none; }
        .pw-toggle[aria-pressed="true"] .eye { display: none; }
        .pw-toggle[aria-pressed="true"] .eye-off { display: block; }

        .field-hint { font-size: .78rem; color: var(--slate); margin-top: 6px; }
        .field-hint-error { font-size: .8rem; color: var(--red); }
        .field-hint-ok { color: var(--green); }
        .caps-hint { display: flex; align-items: center; gap: 6px; font-size: .78rem; color: #fbbf24; margin-top: 6px; }

        /* ---------- Button ---------- */
        .btn-primary {
            position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; gap: 10px;
            padding: 15px 24px; border-radius: 12px; font-size: .98rem; font-weight: 700; font-family: inherit; cursor: pointer; border: none;
            background: var(--gold); color: var(--midnight); transition: transform .2s, box-shadow .25s, opacity .2s;
        }
        .btn-primary::after {
            content: ''; position: absolute; top: 0; left: -80%; width: 55%; height: 100%; pointer-events: none;
            background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .55), transparent); transform: skewX(-20deg); transition: left .8s var(--ease);
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 12px 34px rgba(198, 161, 91, .38); }
        .btn-primary:hover::after { left: 130%; }
        .btn-primary:active { transform: translateY(0) scale(.99); }
        .btn-primary:disabled { opacity: .7; cursor: default; transform: none; box-shadow: none; }
        .btn-primary:disabled::after { display: none; }

        .spinner { width: 15px; height: 15px; border: 2px solid rgba(11, 18, 32, .3); border-top-color: var(--midnight); border-radius: 50%; display: none; animation: spin .7s linear infinite; }

        .auth-footer { margin-top: 26px; padding-top: 24px; border-top: 1px solid var(--card-border); text-align: center; font-size: .88rem; color: var(--muted); }
        .auth-footer a, .terms-note a, .forgot-link { color: var(--gold-bright); font-weight: 600; }
        .auth-footer a:hover, .terms-note a:hover, .forgot-link:hover { text-decoration: underline; text-underline-offset: 3px; }

        footer.page-footer { padding: 0 24px 28px; text-align: center; animation: fade-in 1s var(--ease) 1s backwards; }
        .disclaimer { max-width: 480px; margin: 0 auto; font-size: .72rem; color: var(--slate); opacity: .85; }

        /* ---------- Responsive ---------- */
        @media (max-width: 900px) {
            .auth-shell { grid-template-columns: 1fr; }
            .brand-panel { display: none; }
            .side-head { justify-content: space-between; padding: 22px 24px 0; }
            .side-head .logo { display: flex; }
            .auth-main { align-items: flex-start; padding-top: 28px; }
        }
        @media (max-width: 480px) {
            .auth-card { padding: 30px 22px; border-radius: 18px; }
            .auth-card h1 { font-size: 1.5rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }

        .auth-card { --card-w: 460px; }
        .terms-note { font-size: .78rem; color: var(--slate); }

        .strength { display: flex; align-items: center; gap: 12px; margin-top: 10px; }
        .strength .bars { display: flex; gap: 4px; flex: 1; }
        .strength .bars i { flex: 1; height: 4px; border-radius: 2px; background: var(--card-border); transition: background .3s, box-shadow .3s; }
        .strength span { font-size: .76rem; font-weight: 700; min-width: 64px; text-align: right; color: var(--slate); transition: color .3s; }
        .strength[data-s="0"] .bars i:nth-child(-n+1) { background: var(--red); }
        .strength[data-s="0"] span { color: var(--red); }
        .strength[data-s="1"] .bars i:nth-child(-n+1) { background: var(--red); }
        .strength[data-s="1"] span { color: var(--red); }
        .strength[data-s="2"] .bars i:nth-child(-n+2) { background: #fbbf24; }
        .strength[data-s="2"] span { color: #fbbf24; }
        .strength[data-s="3"] .bars i:nth-child(-n+3) { background: var(--gold); box-shadow: 0 0 8px rgba(198, 161, 91, .5); }
        .strength[data-s="3"] span { color: var(--gold-bright); }
        .strength[data-s="4"] .bars i { background: var(--green); box-shadow: 0 0 8px rgba(74, 222, 128, .45); }
        .strength[data-s="4"] span { color: var(--green); }
        .match-hint { min-height: 1.2em; }
    </style>
</head>
<body>
    <div class="bg-aurora" aria-hidden="true"></div>
    <canvas id="bgStars" aria-hidden="true"></canvas>

    <div class="auth-shell">
        <aside class="brand-panel" aria-label="About Saturn">
            <a href="{{ url('/') }}" class="logo">
                <img src="{{ asset('images/v5yuA.png') }}" alt="Saturn Logo" class="logo-img">
                <img src="{{ asset('images/text.svg') }}" alt="" style="max-width: 150px;">
            </a>
            <div class="panel-planet" aria-hidden="true"><canvas id="planet"></canvas></div>
            <div class="panel-copy">
                <p class="panel-title">Own a share of what the world runs on.</p>
                <p class="panel-sub">See the asset. Understand the numbers. Decide for yourself.</p>
                <ul class="panel-list">
                    <li><span class="tick"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Know what you own</li>
                    <li><span class="tick"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Independent analysis before an asset reaches investors</li>
                    <li><span class="tick"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>See the downside, not just the headline return</li>
                </ul>
            </div>
        </aside>

        <div class="auth-side">
            <header class="side-head">
                <a href="{{ url('/') }}" class="logo">
                    <img src="{{ asset('images/v5yuA.png') }}" alt="Saturn Logo" class="logo-img">
                    <img src="{{ asset('images/text.svg') }}" alt="" style="max-width: 150px;">
                </a>
                <a href="{{ url('/') }}" class="back-link">&larr; Back to site</a>
            </header>

            <main class="auth-main">
                <div class="auth-card">
                    <h1 class="rise" style="--i:0">Create an account</h1>
                    <p class="subhead rise" style="--i:1">Set up your Saturn account to get started.</p>

                    {{-- Display validation errors --}}
                    @if ($errors->any())
                        <div class="alert rise" style="--i:2" role="alert">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/></svg>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="/register" method="POST" id="register-form">
                        @csrf

                        <div class="field rise" style="--i:3">
                            <label for="name">Full name</label>
                            <div class="input-wrap">
                                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-4 3.2-6.5 7-6.5s7 2.5 7 6.5"/></svg>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    class="{{ $errors->has('name') ? 'field-error' : '' }}"
                                    value="{{ old('name') }}"
                                    placeholder="Jane Doe"
                                    required
                                    autofocus
                                    autocomplete="name"
                                >
                            </div>
                        </div>

                        <div class="field rise" style="--i:4">
                            <label for="email">Email address</label>
                            <div class="input-wrap">
                                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="{{ $errors->has('email') ? 'field-error' : '' }}"
                                    value="{{ old('email') }}"
                                    placeholder="you@email.com"
                                    required
                                    autocomplete="email"
                                >
                            </div>
                        </div>

                        <div class="field rise" style="--i:5">
                            <label for="password">Password</label>
                            <div class="input-wrap">
                                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="has-toggle {{ $errors->has('password') ? 'field-error' : '' }}"
                                    placeholder="••••••••"
                                    required
                                    autocomplete="new-password"
                                    data-caps="caps-register"
                                >
                                <button type="button" class="pw-toggle" data-target="password" aria-label="Show password" aria-pressed="false"><svg class="eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 6.1A9.8 9.8 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-3.2 3.9M6.6 6.7C3.9 8.5 2 12 2 12s3.6 6 10 6c1.4 0 2.7-.3 3.9-.8"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
                            </div>
                            <div class="caps-hint" id="caps-register" hidden><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4l7 8h-4v4H9v-4H5l7-8z"/><path d="M9 20h6"/></svg> Caps Lock is on</div>
                            <div class="strength" id="strength" data-s="0" hidden>
                                <div class="bars" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                                <span id="strength-label" aria-live="polite"></span>
                            </div>
                            <p class="field-hint">At least 8 characters</p>
                        </div>

                        <div class="field rise" style="--i:6">
                            <label for="password_confirmation">Confirm password</label>
                            <div class="input-wrap">
                                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                <input
                                    type="password"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    class="has-toggle"
                                    placeholder="••••••••"
                                    required
                                    autocomplete="new-password"
                                >
                                <button type="button" class="pw-toggle" data-target="password_confirmation" aria-label="Show password" aria-pressed="false"><svg class="eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 6.1A9.8 9.8 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-3.2 3.9M6.6 6.7C3.9 8.5 2 12 2 12s3.6 6 10 6c1.4 0 2.7-.3 3.9-.8"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button>
                            </div>
                            <p class="field-hint match-hint" id="match-hint" aria-live="polite"></p>
                        </div>

                        <button type="submit" class="btn-primary rise" style="--i:7" id="register-btn">
                            <span class="spinner" id="register-spinner"></span>
                            <span id="register-btn-text">Create account</span>
                        </button>

                        <p class="terms-note rise" style="--i:8">
                            By creating an account you agree to Saturn's <a href="/terms">Terms</a> and <a href="/privacy">Privacy Policy</a>.
                        </p>
                    </form>

                    <div class="auth-footer rise" style="--i:9">
                        Already have an account? <a href="{{ route('login') }}">Log in here</a>
                    </div>
                </div>
            </main>

            <footer class="page-footer">
                <p class="disclaimer">© 2026 Saturn Group · Creating an account does not make you an investor. Investing happens separately, once available.</p>
            </footer>
        </div>
    </div>

    <script>
        (function () {
            'use strict';
            var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
            var clamp = function (v, a, b) { return Math.min(b, Math.max(a, v)); };
            var lerp = function (a, b, t) { return a + (b - a) * t; };
            var mouse = { x: 0, y: 0 }, sm = { x: 0, y: 0 };
            addEventListener('pointermove', function (e) {
                mouse.x = e.clientX / innerWidth - 0.5;
                mouse.y = e.clientY / innerHeight - 0.5;
            }, { passive: true });

            /* ---------- Starfield ---------- */
            var sCv = document.getElementById('bgStars');
            var sCtx = sCv.getContext('2d');
            var SW = 0, SH = 0, stars = [], shoots = [], nextShoot = performance.now() + 4000;
            function initStars() {
                var dpr = Math.min(devicePixelRatio || 1, 2), w = innerWidth, h = innerHeight;
                if (w === SW && Math.abs(h - SH) < 160) { return; }
                SW = w; SH = h;
                sCv.width = w * dpr; sCv.height = h * dpr;
                sCv.style.width = w + 'px'; sCv.style.height = h + 'px';
                sCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
                var n = Math.round(w * h / 6500);
                stars = [];
                for (var i = 0; i < n; i++) {
                    stars.push({ x: Math.random() * w, y: Math.random() * h, z: Math.random() * 0.9 + 0.1, t: Math.random() * 6.28, s: 0.5 + Math.random() * 1.6, g: Math.random() < 0.2 });
                }
            }
            function drawStars(now, dt) {
                sCtx.clearRect(0, 0, SW, SH);
                for (var i = 0; i < stars.length; i++) {
                    var s = stars[i];
                    var x = s.x + sm.x * s.z * 34, y = s.y + sm.y * s.z * 26;
                    var a = (0.25 + 0.75 * (0.5 + 0.5 * Math.sin(now * 0.001 * s.s + s.t))) * (0.3 + s.z * 0.7);
                    sCtx.fillStyle = (s.g ? 'rgba(234,208,143,' : 'rgba(245,242,234,') + a.toFixed(3) + ')';
                    sCtx.beginPath(); sCtx.arc(x, y, s.z * 1.25, 0, 6.2832); sCtx.fill();
                }
                if (!reduce && now > nextShoot) {
                    shoots.push({ x: Math.random() * SW * 0.7 + SW * 0.2, y: Math.random() * SH * 0.4, vx: 0.7 + Math.random() * 0.4, vy: 0.3 + Math.random() * 0.2, life: 0, max: 1000 });
                    nextShoot = now + 5000 + Math.random() * 7000;
                }
                for (var j = shoots.length - 1; j >= 0; j--) {
                    var sh = shoots[j]; sh.life += dt;
                    var k = sh.life / sh.max;
                    if (k >= 1) { shoots.splice(j, 1); continue; }
                    var hx = sh.x + sh.vx * sh.life * 0.8, hy = sh.y + sh.vy * sh.life * 0.8;
                    var tx = hx - sh.vx * 140, ty = hy - sh.vy * 140;
                    var g = sCtx.createLinearGradient(tx, ty, hx, hy);
                    g.addColorStop(0, 'rgba(234,208,143,0)');
                    g.addColorStop(1, 'rgba(255,248,225,' + ((1 - k) * 0.9).toFixed(3) + ')');
                    sCtx.strokeStyle = g; sCtx.lineWidth = 1.6;
                    sCtx.beginPath(); sCtx.moveTo(tx, ty); sCtx.lineTo(hx, hy); sCtx.stroke();
                }
            }

            /* ---------- Saturn ---------- */
            var pCv = document.getElementById('planet');
            var pCtx = pCv ? pCv.getContext('2d') : null;
            var PW = 0, PH = 0;
            var ringBands = [
                { a: 1.22, b: 1.5, rgb: '170,150,120', al: 0.32 },
                { a: 1.56, b: 1.96, rgb: '234,208,143', al: 0.8 },
                { a: 2.04, b: 2.34, rgb: '198,161,91', al: 0.55 }
            ];
            var bandStops = [
                [0, '#8f6a30'], [0.08, '#b88d45'], [0.16, '#e3c88c'], [0.24, '#c6a15b'], [0.32, '#f0dcaa'], [0.4, '#d2ad66'],
                [0.48, '#b4863d'], [0.56, '#e8cf94'], [0.64, '#c9a35a'], [0.72, '#a77b38'], [0.8, '#dbbb7a'], [0.88, '#b98f46'], [1, '#7d5a28']
            ];
            var grains = [];
            for (var gi = 0; gi < 170; gi++) {
                grains.push({ r: 1.25 + Math.random() * 1.1, a: Math.random() * 6.2832, s: 0.5 + Math.random() * 0.8, size: 0.5 + Math.random() * 1.4, al: 0.25 + Math.random() * 0.6 });
            }
            var moon = { r: 2.5, a: 1.2, s: 0.55 };

            function sizePlanet() {
                if (!pCv) { return; }
                var r = pCv.getBoundingClientRect(), dpr = Math.min(devicePixelRatio || 1, 2);
                PW = r.width; PH = r.height;
                if (!PW) { return; }
                pCv.width = PW * dpr; pCv.height = PH * dpr;
                pCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
            }
            function ringHalf(R, ratio, front) {
                var a0 = front ? 0 : Math.PI, a1 = front ? Math.PI : Math.PI * 2;
                for (var b = 0; b < ringBands.length; b++) {
                    var band = ringBands[b];
                    for (var r = band.a; r < band.b; r += 0.014) {
                        var n = 0.5 + 0.5 * Math.sin(r * 97.3) * Math.sin(r * 31.7 + 1.3);
                        pCtx.strokeStyle = 'rgba(' + band.rgb + ',' + (band.al * (0.45 + 0.55 * n)).toFixed(3) + ')';
                        pCtx.lineWidth = R * 0.016 + 0.4;
                        pCtx.beginPath(); pCtx.ellipse(0, 0, r * R, r * R * ratio, 0, a0, a1); pCtx.stroke();
                    }
                }
            }
            function grainsHalf(R, ratio, front) {
                for (var i = 0; i < grains.length; i++) {
                    var g = grains[i], sn = Math.sin(g.a);
                    if ((sn > 0) !== front) { continue; }
                    pCtx.fillStyle = 'rgba(245,242,234,' + (g.al * (front ? 1 : 0.7)).toFixed(3) + ')';
                    pCtx.beginPath(); pCtx.arc(Math.cos(g.a) * g.r * R, sn * g.r * R * ratio, g.size * (front ? 1.15 : 0.85), 0, 6.2832); pCtx.fill();
                }
            }
            function drawMoon(R, ratio, front) {
                var sn = Math.sin(moon.a);
                if ((sn > 0) !== front) { return; }
                var x = Math.cos(moon.a) * moon.r * R, y = sn * moon.r * R * ratio, mr = R * 0.075 * (front ? 1.15 : 0.9);
                var g = pCtx.createRadialGradient(x - mr * 0.4, y - mr * 0.4, mr * 0.1, x, y, mr);
                g.addColorStop(0, '#fff6dc'); g.addColorStop(1, '#6f5a3a');
                pCtx.fillStyle = g; pCtx.beginPath(); pCtx.arc(x, y, mr, 0, 6.2832); pCtx.fill();
            }
            function drawPlanet(now, dt) {
                if (!pCtx || !PW) { return; }
                var c = pCtx;
                c.clearRect(0, 0, PW, PH);
                var cx = PW / 2 + sm.x * 14, cy = PH / 2 + sm.y * 10;
                var R = Math.min(PW, PH) * 0.2;
                var tilt = -0.38 + sm.x * 0.1, ratio = 0.27 - sm.y * 0.05;
                if (!reduce) {
                    for (var i = 0; i < grains.length; i++) { grains[i].a += grains[i].s * dt * 0.00032 / Math.pow(grains[i].r, 1.5) * 3; }
                    moon.a += moon.s * dt * 0.00008;
                }
                var glowG = c.createRadialGradient(cx, cy, R * 0.6, cx, cy, Math.min(PW, PH) * 0.48);
                glowG.addColorStop(0, 'rgba(198,161,91,0.26)'); glowG.addColorStop(0.55, 'rgba(198,161,91,0.07)'); glowG.addColorStop(1, 'rgba(198,161,91,0)');
                c.fillStyle = glowG; c.fillRect(0, 0, PW, PH);
                c.save(); c.translate(cx, cy); c.rotate(tilt);
                ringHalf(R, ratio, false); grainsHalf(R, ratio, false); drawMoon(R, ratio, false);
                c.save(); c.beginPath(); c.arc(0, 0, R, 0, 6.2832); c.clip();
                var drift = Math.sin(now * 0.0003) * 0.012;
                var bg = c.createLinearGradient(0, -R, 0, R);
                for (var s = 0; s < bandStops.length; s++) {
                    var off = clamp(bandStops[s][0] + (s % 2 ? drift : -drift) * (s > 0 && s < bandStops.length - 1 ? 1 : 0), 0, 1);
                    bg.addColorStop(off, bandStops[s][1]);
                }
                c.fillStyle = bg; c.fillRect(-R, -R, R * 2, R * 2);
                var N = 46;
                for (var k = 0; k < N; k++) {
                    var yy = -R + (k + 0.5) / N * 2 * R;
                    var al = 0.04 + 0.06 * (0.5 + 0.5 * Math.sin(k * 1.9 + now * 0.0006 * (1 + (k % 3) * 0.4)));
                    c.fillStyle = (k % 2 ? 'rgba(255,240,200,' : 'rgba(60,35,10,') + al.toFixed(3) + ')';
                    c.fillRect(-R, yy, R * 2, (2 * R / N) * 0.8);
                }
                var shG = c.createLinearGradient(0, R * 0.12, 0, R * 0.34);
                shG.addColorStop(0, 'rgba(20,10,0,0)'); shG.addColorStop(0.5, 'rgba(20,10,0,0.4)'); shG.addColorStop(1, 'rgba(20,10,0,0)');
                c.fillStyle = shG; c.fillRect(-R, R * 0.12, R * 2, R * 0.22);
                var sh = c.createRadialGradient(-R * 0.42, -R * 0.46, R * 0.1, -R * 0.1, -R * 0.1, R * 1.3);
                sh.addColorStop(0, 'rgba(255,245,215,0.30)'); sh.addColorStop(0.35, 'rgba(255,245,215,0)');
                sh.addColorStop(0.75, 'rgba(8,10,20,0.55)'); sh.addColorStop(1, 'rgba(4,6,14,0.93)');
                c.fillStyle = sh; c.fillRect(-R, -R, R * 2, R * 2);
                c.restore();
                c.strokeStyle = 'rgba(234,208,143,0.22)'; c.lineWidth = 1.2;
                c.beginPath(); c.arc(0, 0, R, 0, 6.2832); c.stroke();
                ringHalf(R, ratio, true); grainsHalf(R, ratio, true); drawMoon(R, ratio, true);
                c.restore();
            }

            /* ---------- Loop ---------- */
            initStars(); sizePlanet();
            if (pCv && 'ResizeObserver' in window) {
                new ResizeObserver(function () { sizePlanet(); if (reduce) { drawPlanet(0, 0); } }).observe(pCv);
            }
            addEventListener('resize', function () { initStars(); sizePlanet(); if (reduce) { drawStars(0, 0); drawPlanet(0, 0); } });
            if (reduce) {
                drawStars(0, 0); drawPlanet(0, 0);
            } else {
                var last = performance.now();
                (function loop(now) {
                    var dt = Math.min(50, now - last); last = now;
                    if (!document.hidden) {
                        sm.x = lerp(sm.x, mouse.x, 0.05); sm.y = lerp(sm.y, mouse.y, 0.05);
                        drawStars(now, dt);
                        if (PW && pCv.offsetParent !== null) { drawPlanet(now, dt); }
                    }
                    requestAnimationFrame(loop);
                })(last);
            }

            /* ---------- Show / hide password ---------- */
            Array.prototype.forEach.call(document.querySelectorAll('.pw-toggle'), function (btn) {
                btn.addEventListener('click', function () {
                    var input = document.getElementById(btn.getAttribute('data-target'));
                    var show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                    input.focus();
                });
            });

            /* ---------- Caps Lock hint ---------- */
            Array.prototype.forEach.call(document.querySelectorAll('input[data-caps]'), function (input) {
                var hint = document.getElementById(input.getAttribute('data-caps'));
                var check = function (e) { hint.hidden = !(e.getModifierState && e.getModifierState('CapsLock')); };
                input.addEventListener('keydown', check);
                input.addEventListener('keyup', check);
                input.addEventListener('blur', function () { hint.hidden = true; });
            });

            /* ---------- Draw attention to server-side errors ---------- */
            if (document.querySelector('.alert:not(.alert-success), .field-error')) {
                var card = document.querySelector('.auth-card');
                if (card) { card.classList.add('shake'); }
            }
        })();

    </script>
    <script>
        // Cosmetic loading state only — validation and account creation
        // happen server-side. On failure Laravel returns back with
        // $errors, which the alert block above already renders (with
        // old('name') / old('email') preserved). On success your
        // RegisteredUserController decides where to redirect
        // (commonly /dashboard after logging the user in).
        const form = document.getElementById('register-form');
        const btn = document.getElementById('register-btn');
        const spinner = document.getElementById('register-spinner');
        const btnText = document.getElementById('register-btn-text');

        form.addEventListener('submit', () => {
            btn.disabled = true;
            spinner.style.display = 'inline-block';
            btnText.textContent = 'Creating account…';
        });

        // Browser Back restores this page from cache; undo the loading state.
        addEventListener('pageshow', (e) => {
            if (!e.persisted) return;
            btn.disabled = false;
            spinner.style.display = 'none';
            btnText.textContent = 'Create account';
        });

        // Advisory only: the server still decides what is accepted.
        const pw = document.getElementById('password');
        const confirm = document.getElementById('password_confirmation');
        const strength = document.getElementById('strength');
        const strengthLabel = document.getElementById('strength-label');
        const matchHint = document.getElementById('match-hint');
        const LABELS = ['Too short', 'Weak', 'Fair', 'Good', 'Strong'];

        function rate(v) {
            if (v.length < 8) return 0;
            let n = 0;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) n++;
            if (/\d/.test(v)) n++;
            if (/[^A-Za-z0-9]/.test(v)) n++;
            if (v.length >= 12) n++;
            return Math.max(1, Math.min(4, n));
        }
        function updateStrength() {
            const v = pw.value;
            strength.hidden = v.length === 0;
            const s = rate(v);
            strength.dataset.s = s;
            strengthLabel.textContent = LABELS[s];
        }
        function updateMatch() {
            const c = confirm.value, p = pw.value;
            matchHint.classList.remove('field-hint-ok', 'field-hint-error');
            if (!c) { matchHint.textContent = ''; return; }
            if (c === p) { matchHint.textContent = 'Passwords match'; matchHint.classList.add('field-hint-ok'); }
            else if (p.indexOf(c) === 0) { matchHint.textContent = ''; }
            else { matchHint.textContent = "Passwords don't match yet"; matchHint.classList.add('field-hint-error'); }
        }
        pw.addEventListener('input', () => { updateStrength(); updateMatch(); });
        confirm.addEventListener('input', updateMatch);
        updateStrength();
    </script>
</body>
</html>