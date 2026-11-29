@extends('layouts.app')

@section('title', 'List Asset for Sale - ' . $asset->title)

@php
    $nothingToList = $userShares < 1;
@endphp

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    /* Same tokens as the Register page */
    .sx {
        --midnight: #0B1220;
        --midnight-deep: #070C16;
        --ivory: #F5F2EA;
        --gold: #C6A15B;
        --gold-bright: #EAD08F;
        --slate: #667085;
        --muted: #8E98AB;
        --gold-dim: rgba(198, 161, 91, 0.15);
        --gold-border: rgba(198, 161, 91, 0.35);
        --card-border: rgba(255, 255, 255, 0.07);
        --red: #f87171;
        --red-dim: rgba(248, 113, 113, 0.1);
        --ease: cubic-bezier(.2, .8, .2, 1);
        container-type: inline-size;
        color: var(--ivory);
        font-family: 'Manrope', system-ui, sans-serif;
        line-height: 1.6;
        -webkit-font-smoothing: antialiased;
    }
    .sx *, .sx *::before, .sx *::after { box-sizing: border-box; }
    .sx :where(h1, h2, p, a, span, div, dl, dt, dd, ul, li, label, input, button, strong) { font-family: inherit; }
    .sx :where(h1, h2, p, dl, dd) { margin: 0; padding: 0; }
    .sx :focus-visible { outline: 2px solid var(--gold-bright); outline-offset: 3px; border-radius: 6px; }

    /* ---------- Ambient background ---------- */
    .sx-aurora, .sx-sky { position: fixed; inset: 0; z-index: -1; pointer-events: none; }
    .sx-aurora {
        background:
            radial-gradient(1000px 700px at 85% -10%, rgba(198, 161, 91, .10), transparent 60%),
            radial-gradient(900px 700px at -10% 60%, rgba(70, 95, 175, .13), transparent 60%),
            radial-gradient(700px 500px at 70% 110%, rgba(198, 161, 91, .07), transparent 60%);
    }

    .sx .sx-back { display: inline-flex; gap: 8px; margin-bottom: 16px; color: var(--muted); font-size: .9rem; font-weight: 500; text-decoration: none; transition: color .2s, gap .25s var(--ease); }
    .sx .sx-back:hover { color: var(--ivory); gap: 12px; }

    .sx-grid { display: grid; grid-template-columns: minmax(0, 1fr) 420px; gap: 20px; align-items: stretch; }

    /* ---------- Shared card ---------- */
    .sx-card {
        position: relative; border: 1px solid var(--card-border); border-radius: 22px;
        background: linear-gradient(180deg, rgba(255, 255, 255, .055), rgba(255, 255, 255, .02));
        -webkit-backdrop-filter: blur(16px); backdrop-filter: blur(16px);
        box-shadow: 0 40px 100px rgba(0, 0, 0, .45), 0 0 90px rgba(198, 161, 91, .06);
        animation: sx-card-in .9s var(--ease) .15s backwards;
    }
    .sx-card::before { content: ''; position: absolute; top: -1px; left: 14%; right: 14%; height: 1px; pointer-events: none; background: linear-gradient(90deg, transparent, var(--gold), transparent); opacity: .7; }

    /* ---------- Planet panel ---------- */
    .sx-stage {
        position: relative; isolation: isolate; overflow: hidden; display: flex; flex-direction: column;
        min-height: 700px; border-radius: 22px; border: 1px solid var(--card-border); background: var(--midnight-deep);
        animation: sx-card-in .9s var(--ease) backwards;
    }
    .sx-canvas { position: absolute; inset: 0; width: 100%; height: 100%; z-index: -2; opacity: 0; transition: opacity 1.4s ease; }
    .sx-stage.is-live .sx-canvas { opacity: 1; }
    .sx-stage::after { content: ''; position: absolute; inset: 0; z-index: -1; pointer-events: none; background: linear-gradient(180deg, rgba(7,12,22,.65) 0%, rgba(7,12,22,0) 30%, rgba(7,12,22,0) 66%, rgba(7,12,22,.85) 100%); }

    .sx-head { padding: 34px 36px 0; display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; }
    .sx .sx-title { color: var(--ivory); font-size: clamp(2rem, 4.8cqi, 3rem); font-weight: 800; letter-spacing: -0.035em; line-height: 1.08; text-wrap: balance; overflow-wrap: anywhere; }
    .sx .sx-category { margin-top: 10px; color: var(--muted); font-size: 1.05rem; }
    .sx-status { flex: none; display: inline-flex; align-items: center; gap: 8px; padding: 5px 14px; border: 1px solid var(--gold-border); border-radius: 99px; background: var(--gold-dim); color: var(--gold-bright); font-size: .8rem; font-weight: 700; text-transform: capitalize; }
    .sx-status::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: var(--gold-bright); box-shadow: 0 0 10px 1px var(--gold); }

    .sx-view { flex: 1; min-height: 300px; }

    .sx-foot { padding: 0 36px 30px; display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; flex-wrap: wrap; }
    .sx-percent { color: var(--gold-bright); font-size: clamp(2.8rem, 6.4cqi, 4.2rem); font-weight: 800; letter-spacing: -0.045em; line-height: 1; font-variant-numeric: tabular-nums; }
    .sx .sx-percent-label { margin-top: 4px; color: var(--muted); font-size: .88rem; }
    .sx .sx-legend { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: auto auto; column-gap: 28px; row-gap: 6px; font-size: .85rem; }
    .sx-legend li { display: contents; }
    .sx-key { display: flex; align-items: center; gap: 10px; color: var(--muted); }
    .sx-key i { width: 18px; height: 4px; border-radius: 2px; }
    .sx-key .k-sold { background: var(--gold); box-shadow: 0 0 8px rgba(198, 161, 91, .5); }
    .sx-key .k-you  { background: var(--ivory); box-shadow: 0 0 8px rgba(245, 242, 234, .6); }
    .sx-key .k-open { background: #3a4361; }
    .sx-val { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }

    /* ---------- Order card ---------- */
    .sx-order { display: flex; flex-direction: column; padding: 40px; }
    .sx-order.shake { animation: sx-card-in .9s var(--ease) .15s backwards, sx-shake .55s ease 1s; }
    .sx .sx-order h2 { color: var(--ivory); font-size: 1.7rem; font-weight: 800; letter-spacing: -0.03em; line-height: 1.2; overflow-wrap: anywhere; }
    .sx .sx-lead { margin-top: 6px; color: var(--muted); font-size: .95rem; }

    .sx .sx-alert { display: flex; gap: 10px; align-items: flex-start; margin-top: 22px; padding: 13px 15px; border: 1px solid rgba(248, 113, 113, .32); border-radius: 12px; background: var(--red-dim); color: #fecaca; font-size: .85rem; }
    .sx-alert svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 1px; fill: none; stroke: var(--red); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

    .sx form { display: flex; flex-direction: column; flex: 1; margin: 0; }
    .sx .sx-label { display: block; margin: 26px 0 8px; color: var(--ivory); font-size: .85rem; font-weight: 600; }
    .sx-stepper { display: grid; grid-template-columns: 48px minmax(0,1fr) 48px; align-items: center; border: 1px solid var(--card-border); border-radius: 12px; background: rgba(0, 0, 0, .28); transition: border-color .2s, box-shadow .3s, background .2s; }
    .sx-stepper:hover { border-color: rgba(255, 255, 255, .14); }
    .sx-stepper:focus-within { border-color: var(--gold-border); box-shadow: 0 0 0 4px rgba(198, 161, 91, .1); background: rgba(0, 0, 0, .36); }
    .sx .sx-stepper input { width: 100%; height: 56px; margin: 0; padding: 0; border: 0; outline: 0; background: transparent; box-shadow: none; color: var(--ivory); text-align: center; font-size: 1.5rem; font-weight: 800; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; -moz-appearance: textfield; appearance: textfield; }
    .sx-stepper input::-webkit-inner-spin-button, .sx-stepper input::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    .sx .sx-step { width: 38px; height: 38px; margin: 0 auto; padding: 0; border: 0; border-radius: 9px; background: transparent; color: var(--muted); font-size: 1.3rem; font-weight: 500; line-height: 1; cursor: pointer; transition: color .2s, background .2s; }
    .sx .sx-step:hover:not(:disabled) { color: var(--ivory); background: rgba(255, 255, 255, .05); }

    .sx .sx-range { -webkit-appearance: none; appearance: none; width: 100%; height: 22px; margin: 12px 0 2px; padding: 0; border: 0; background: transparent; cursor: pointer; --fill: 0%; }
    .sx-range::-webkit-slider-runnable-track { height: 4px; border-radius: 2px; background: linear-gradient(90deg, var(--gold) var(--fill), var(--card-border) var(--fill)); }
    .sx-range::-moz-range-track { height: 4px; border-radius: 2px; background: var(--card-border); }
    .sx-range::-moz-range-progress { height: 4px; border-radius: 2px; background: var(--gold); }
    .sx-range::-webkit-slider-thumb { -webkit-appearance: none; width: 16px; height: 16px; margin-top: -6px; border: 0; border-radius: 50%; background: var(--gold-bright); box-shadow: 0 0 0 4px rgba(198, 161, 91, .18); }
    .sx-range::-moz-range-thumb { width: 16px; height: 16px; border: 0; border-radius: 50%; background: var(--gold-bright); box-shadow: 0 0 0 4px rgba(198, 161, 91, .18); }

    .sx .sx-hint { color: var(--slate); font-size: .78rem; }
    .sx .sx-hint.is-error { color: var(--red); }

    .sx-summary { margin-top: auto; padding-top: 24px; }
    .sx-row { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 9px 0; font-size: .9rem; }
    .sx-row span:first-child { color: var(--muted); }
    .sx-row span:last-child { font-weight: 600; font-variant-numeric: tabular-nums; }
    .sx-total { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 4px 16px; margin-top: 10px; padding: 18px 0 22px; border-top: 1px solid var(--card-border); }
    .sx-total span { font-size: .95rem; font-weight: 600; }
    .sx-total strong { margin-left: auto; color: var(--gold-bright); font-size: 1.7rem; font-weight: 800; letter-spacing: -0.03em; line-height: 1.2; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }

    .sx .sx-cta { position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 15px 24px; border: 0; border-radius: 12px; background: var(--gold); color: var(--midnight); font-size: .98rem; font-weight: 700; cursor: pointer; transition: transform .2s, box-shadow .25s, opacity .2s; }
    .sx .sx-cta::after { content: ''; position: absolute; top: 0; left: -80%; width: 55%; height: 100%; pointer-events: none; background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .55), transparent); transform: skewX(-20deg); transition: left .8s var(--ease); }
    .sx .sx-cta:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 12px 34px rgba(198, 161, 91, .38); }
    .sx .sx-cta:hover:not(:disabled)::after { left: 130%; }
    .sx .sx-cta:active:not(:disabled) { transform: scale(.99); }
    .sx .sx-cta:disabled { opacity: .7; cursor: default; }
    .sx .sx-cta:disabled::after { display: none; }
    .sx-spinner { display: none; width: 15px; height: 15px; border: 2px solid rgba(11, 18, 32, .3); border-top-color: var(--midnight); border-radius: 50%; animation: sx-spin .7s linear infinite; }
    .sx-cta.is-sending .sx-spinner { display: inline-block; }
    .sx .sx-step:disabled, .sx .sx-range:disabled { cursor: default; opacity: .45; }

    .sx .sx-percent.is-words { font-size: clamp(2rem, 4.4cqi, 2.8rem); }

    /* ---------- Listing form ---------- */
    /* Tighter rhythm so the whole form fits a laptop screen */
    .sx .sx-order { padding: 30px 36px; }
    .sx .sx-label { margin-top: 18px; }
    .sx .sx-summary { padding-top: 12px; }
    .sx .sx-row { padding: 5px 0; }
    .sx .sx-total { margin-top: 8px; padding: 13px 0 16px; }
    .sx .sx-status { text-transform: none; }
    .sx .sx-price input { -moz-appearance: textfield; appearance: textfield; }
    .sx-price input::-webkit-inner-spin-button, .sx-price input::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    .sx-position { margin-top: 18px; border-top: 1px solid var(--card-border); }
    .sx .sx-position > div { display: flex; justify-content: space-between; align-items: baseline; gap: 16px; padding: 7px 0; border-bottom: 1px solid var(--card-border); font-size: .9rem; }
    .sx .sx-position dt { color: var(--muted); }
    .sx .sx-position dd { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .sx-alert ul { list-style: none; margin: 0; padding: 0; }
    .sx-stepper.field-error, .sx .sx-price input.field-error { border-color: var(--red); box-shadow: 0 0 0 4px rgba(248, 113, 113, .08); }
    .sx-price { position: relative; }
    .sx-price > span { position: absolute; left: 16px; top: 50%; translate: 0 -50%; color: var(--slate); font-size: 1.15rem; font-weight: 700; pointer-events: none; transition: color .2s; }
    .sx-price:focus-within > span { color: var(--gold); }
    .sx .sx-price input { width: 100%; height: 56px; margin: 0; padding: 0 16px 0 42px; border: 1px solid var(--card-border); border-radius: 12px; outline: 0; background: rgba(0, 0, 0, .28); box-shadow: none; color: var(--ivory); font-size: 1.25rem; font-weight: 800; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; transition: border-color .2s, box-shadow .3s, background .2s; }
    .sx .sx-price input:hover { border-color: rgba(255, 255, 255, .14); }
    .sx .sx-price input:focus { border-color: var(--gold-border); box-shadow: 0 0 0 4px rgba(198, 161, 91, .1); background: rgba(0, 0, 0, .36); }
    .sx .sx-compare { color: var(--gold-bright); font-size: .78rem; font-weight: 600; min-height: 1.6em; }
    .sx .sx-price + .sx-hint { margin-top: 6px; }
    .sx .sx-price input:disabled { opacity: .45; }

    /* ---------- Motion (same curves as Register) ---------- */
    .sx-rise { animation: sx-rise .8s var(--ease) backwards; animation-delay: calc(var(--i, 0) * 65ms + .3s); }
    @keyframes sx-rise { from { opacity: 0; transform: translate3d(0, 18px, 0); } to { opacity: 1; transform: none; } }
    @keyframes sx-card-in { from { opacity: 0; transform: translate3d(0, 28px, 0) scale(.98); } to { opacity: 1; transform: none; } }
    @keyframes sx-shake { 0%, 100% { translate: 0; } 20% { translate: -8px; } 40% { translate: 7px; } 60% { translate: -5px; } 80% { translate: 3px; } }
    @keyframes sx-spin { to { transform: rotate(360deg); } }

    /* Shown only if WebGL is unavailable */
    .sx-stage.no-gl .sx-view { position: relative; }
    .sx-stage.no-gl .sx-view::before { content: ''; position: absolute; left: 50%; top: 50%; width: 190px; height: 190px; border-radius: 50%; transform: translate(-50%,-50%); background: radial-gradient(circle at 32% 30%, #f7e7c0, #b98f56 48%, #1c1420 78%); }
    .sx-stage.no-gl .sx-view::after { content: ''; position: absolute; left: 50%; top: 50%; width: min(440px, 88%); aspect-ratio: 3.2 / 1; border-radius: 50%; transform: translate(-50%,-50%) rotate(-13deg); border: 14px solid rgba(212,175,55,.34); clip-path: polygon(0 50%, 100% 50%, 100% 100%, 0 100%); }

    @container (max-width: 940px) {
        .sx-grid { grid-template-columns: minmax(0,1fr); }
        .sx-stage { min-height: 600px; }
    }
    @container (max-width: 560px) {
        .sx-stage { min-height: 580px; border-radius: 18px; }
        .sx-head { padding: 24px 22px 0; flex-direction: column-reverse; gap: 14px; }
        .sx-view { min-height: 250px; }
        .sx-foot { padding: 0 22px 24px; }
        .sx .sx-legend { width: 100%; justify-content: space-between; }
        .sx .sx-order { padding: 28px 22px; border-radius: 18px; }
        .sx .sx-order h2 { font-size: 1.5rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .sx *, .sx *::before, .sx *::after { animation: none !important; transition: none !important; }
    }
</style>
@endpush

@section('content')
<div class="sx-aurora" aria-hidden="true"></div>
<canvas class="sx-sky" id="sx-sky" aria-hidden="true"></canvas>

<div class="sx">
    <a href="{{ route('market') }}" class="sx-back">&larr; Back to market</a>

    <div class="sx-grid">
        <!-- The rings show how much of your position goes into this listing -->
        <section class="sx-stage" id="sx-stage">
            <canvas class="sx-canvas" id="sx-canvas" aria-hidden="true"></canvas>

            <header class="sx-head">
                <div>
                    <h1 class="sx-title">{{ $asset->title }}</h1>
                    <p class="sx-category">{{ $asset->category }}</p>
                </div>
                <span class="sx-status">Secondary market</span>
            </header>

            <div class="sx-view" id="sx-view"></div>

            <footer class="sx-foot">
                <div>
                    <div class="sx-percent" id="sx-percent">0%</div>
                    <p class="sx-percent-label">of your {{ number_format($userShares) }} units in this listing</p>
                </div>
                <ul class="sx-legend">
                    <li><span class="sx-key"><i class="k-sold"></i>Not listed</span><span class="sx-val" id="sx-kept">{{ number_format($userShares) }}</span></li>
                    <li><span class="sx-key"><i class="k-you"></i>In this listing</span><span class="sx-val" id="sx-listed">0</span></li>
                </ul>
            </footer>
        </section>

        <!-- Listing form -->
        <aside class="sx-order sx-card {{ $errors->any() ? 'shake' : '' }}">
            <h2 class="sx-rise" style="--i:0">List shares for sale</h2>
            <p class="sx-lead sx-rise" style="--i:1">Set your desired price and quantity to list on the secondary market.</p>

            @if($errors->any())
                <div class="sx-alert sx-rise" style="--i:2" role="alert">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/></svg>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('listings.store', $asset->id) }}" method="POST" id="sx-form">
                @csrf

                <dl class="sx-position sx-rise" style="--i:3">
                    <div><dt>Asset name</dt><dd>{{ $asset->title }}</dd></div>
                    <div><dt>Your total position</dt><dd>{{ number_format($userShares) }} units</dd></div>
                    <div><dt>Primary share price</dt><dd>€{{ number_format($asset->share_price, 2) }}</dd></div>
                </dl>

                <div class="sx-rise" style="--i:4">
                    <label class="sx-label" for="shares">Quantity to list</label>
                    <div class="sx-stepper {{ $errors->has('shares') ? 'field-error' : '' }}">
                        <button type="button" class="sx-step" data-step="-1" aria-label="Remove one share" {{ $nothingToList ? 'disabled' : '' }}>&minus;</button>
                        <input type="number" id="shares" name="shares" inputmode="numeric"
                               value="{{ $nothingToList ? 0 : old('shares', 1) }}" min="1" max="{{ $userShares }}" step="1"
                               aria-describedby="sx-hint" {{ $nothingToList ? 'disabled' : '' }} required>
                        <button type="button" class="sx-step" data-step="1" aria-label="Add one share" {{ $nothingToList ? 'disabled' : '' }}>+</button>
                    </div>
                    <input type="range" class="sx-range" id="sx-range" min="1" max="{{ max(1, $userShares) }}" value="1" step="1"
                           aria-label="Quantity to list slider" {{ $nothingToList ? 'disabled' : '' }}>
                    <p class="sx-hint" id="sx-hint" aria-live="polite">Maximum available: {{ number_format($userShares) }} units</p>
                </div>

                <div class="sx-rise" style="--i:5">
                    <label class="sx-label" for="price_per_share">Ask price per share (€)</label>
                    <div class="sx-price">
                        <span aria-hidden="true">€</span>
                        <input type="number" step="0.01" id="price_per_share" name="price_per_share" inputmode="decimal"
                               class="{{ $errors->has('price_per_share') ? 'field-error' : '' }}"
                               value="{{ old('price_per_share', $asset->share_price) }}" min="0.01"
                               aria-describedby="sx-price-hint sx-compare" {{ $nothingToList ? 'disabled' : '' }} required>
                    </div>
                    <p class="sx-hint" id="sx-price-hint">You can set any price per unit for the secondary market.</p>
                    <p class="sx-compare" id="sx-compare" aria-live="polite"></p>
                </div>

                <div class="sx-summary sx-rise" style="--i:6">
                    <div class="sx-row"><span>Units to sell</span><span id="summary-units">0</span></div>
                    <div class="sx-row"><span>Price per unit</span><span id="summary-price">€0.00</span></div>
                    <div class="sx-total">
                        <span>Total listing value</span>
                        <strong id="summary-total">€0.00</strong>
                    </div>
                    <button type="submit" class="sx-cta" id="sx-cta" {{ $nothingToList ? 'disabled' : '' }}>
                        <span class="sx-spinner" aria-hidden="true"></span>
                        <span id="sx-cta-text">{{ $nothingToList ? 'No shares to list' : 'Publish listing' }}</span>
                    </button>
                </div>
            </form>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const primaryPrice = {{ (float) $asset->share_price }};

    const $ = (id) => document.getElementById(id);
    const stage = $('sx-stage'), canvas = $('sx-canvas'), view = $('sx-view');
    const sharesInput = $('shares'), priceInput = $('price_per_share'), range = $('sx-range');
    const hint = $('sx-hint'), compare = $('sx-compare'), percent = $('sx-percent');
    const form = $('sx-form'), cta = $('sx-cta');
    if (!stage || !sharesInput || !priceInput) return;

    const owned = Math.max(0, Number(sharesInput.max) || 0);
    const stillMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const hintDefault = hint.textContent;

    let stakeTarget = 0;
    let redraw = () => {};

    /* ------------------------------------------------------------------ listing form */
    const money = (n) => '€' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const count = (n) => n.toLocaleString('en-US');
    const shown = new Map();

    function roll(el, target) {
        const from = shown.has(el) ? shown.get(el).value : 0;
        if (shown.has(el)) cancelAnimationFrame(shown.get(el).frame);
        const state = { value: from, frame: 0 };
        shown.set(el, state);
        if (stillMotion) { state.value = target; el.textContent = money(target); return; }
        const start = performance.now();
        (function tick(now) {
            const k = Math.min(1, Math.max(0, (now - start) / 420));
            state.value = k === 1 ? target : from + (target - from) * (1 - Math.pow(1 - k, 3));
            el.textContent = money(state.value);
            if (k < 1) state.frame = requestAnimationFrame(tick);
        })(start);
    }

    function percentLabel(listed) {
        if (owned < 1) return '0%';
        const value = listed / owned * 100;
        if (value > 0 && value < 0.1) return 'under 0.1%';
        if (value < 100 && value > 99.9) return 'over 99.9%';
        return Number(value.toFixed(1)) + '%';
    }

    function comparePrice(price) {
        if (!(price > 0) || !(primaryPrice > 0)) return '';
        if (Math.round(price * 100) === Math.round(primaryPrice * 100)) return 'Same as the primary share price.';
        const difference = Math.abs(price - primaryPrice) / primaryPrice * 100;
        const amount = difference < 0.01 ? 'Under 0.01' : difference.toLocaleString('en-US', { maximumFractionDigits: 2 });
        return amount + '% ' + (price > primaryPrice ? 'above' : 'below') + ' the primary share price.';
    }

    function updateSummary() {
        let units = parseInt(sharesInput.value, 10) || 0;
        if (units < 0 || owned < 1) units = 0;
        const price = Math.max(0, parseFloat(priceInput.value) || 0);

        $('summary-units').textContent = count(units);
        roll($('summary-price'), price);
        roll($('summary-total'), units * price);
        compare.textContent = comparePrice(price);

        const over = units > owned;
        const listed = Math.min(units, owned);
        stakeTarget = owned > 0 ? listed / owned : 0;
        percent.textContent = percentLabel(listed);
        percent.classList.toggle('is-words', percent.textContent.length > 6);
        $('sx-listed').textContent = count(listed);
        $('sx-kept').textContent = count(owned - listed);

        hint.classList.toggle('is-error', over);
        hint.textContent = over ? 'You hold ' + count(owned) + ' units. Lower the quantity.' : hintDefault;

        range.value = Math.max(1, listed);
        const span = Math.max(1, owned - 1);
        range.style.setProperty('--fill', (owned > 1 ? (Math.max(1, listed) - 1) / span * 100 : (owned ? 100 : 0)) + '%');
        redraw();
    }

    sharesInput.addEventListener('input', updateSummary);
    priceInput.addEventListener('input', updateSummary);
    range.addEventListener('input', () => { sharesInput.value = range.value; updateSummary(); });
    form.querySelectorAll('.sx-step').forEach((button) => {
        button.addEventListener('click', () => {
            const next = (parseInt(sharesInput.value, 10) || 0) + Number(button.dataset.step);
            sharesInput.value = Math.min(owned, Math.max(1, next));
            updateSummary();
        });
    });

    // Stops a double click from publishing the listing twice.
    const ctaLabel = $('sx-cta-text');
    const ctaText = ctaLabel.textContent;
    let sending = false;
    form.addEventListener('submit', (event) => {
        if (sending) { event.preventDefault(); return; }
        sending = true;
        cta.disabled = true;
        cta.classList.add('is-sending');
        ctaLabel.textContent = 'Publishing…';
    });
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        sending = false;
        cta.disabled = owned < 1;
        cta.classList.remove('is-sending');
        ctaLabel.textContent = ctaText;
        updateSummary();
    });

    updateSummary();

    /* ------------------------------------------------------------------ page starfield (same as Register) */
    (function () {
        const sky = $('sx-sky'), ctx = sky && sky.getContext('2d');
        if (!ctx) return;
        let W = 0, H = 0, points = [], shoots = [], nextShoot = performance.now() + 4000, last = performance.now();
        const mouse = { x: 0, y: 0 }, soft = { x: 0, y: 0 };
        addEventListener('pointermove', (e) => { mouse.x = e.clientX / innerWidth - 0.5; mouse.y = e.clientY / innerHeight - 0.5; }, { passive: true });
        function init() {
            const dpr = Math.min(devicePixelRatio || 1, 2), w = innerWidth, h = innerHeight;
            if (w === W && Math.abs(h - H) < 160) return;
            W = w; H = h;
            sky.width = w * dpr; sky.height = h * dpr;
            sky.style.width = w + 'px'; sky.style.height = h + 'px';
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            points = Array.from({ length: Math.round(w * h / 6500) }, () => ({ x: Math.random() * w, y: Math.random() * h, z: Math.random() * 0.9 + 0.1, t: Math.random() * 6.28, s: 0.5 + Math.random() * 1.6, g: Math.random() < 0.2 }));
        }
        function paint(now, dt) {
            ctx.clearRect(0, 0, W, H);
            for (const p of points) {
                const a = (0.25 + 0.75 * (0.5 + 0.5 * Math.sin(now * 0.001 * p.s + p.t))) * (0.3 + p.z * 0.7);
                ctx.fillStyle = (p.g ? 'rgba(234,208,143,' : 'rgba(245,242,234,') + a.toFixed(3) + ')';
                ctx.beginPath(); ctx.arc(p.x + soft.x * p.z * 34, p.y + soft.y * p.z * 26, p.z * 1.25, 0, 6.2832); ctx.fill();
            }
            if (!stillMotion && now > nextShoot) {
                shoots.push({ x: Math.random() * W * 0.7 + W * 0.2, y: Math.random() * H * 0.4, vx: 0.7 + Math.random() * 0.4, vy: 0.3 + Math.random() * 0.2, life: 0 });
                nextShoot = now + 5000 + Math.random() * 7000;
            }
            shoots = shoots.filter((m) => (m.life += dt) < 1000);
            for (const m of shoots) {
                const hx = m.x + m.vx * m.life * 0.8, hy = m.y + m.vy * m.life * 0.8, tx = hx - m.vx * 140, ty = hy - m.vy * 140;
                const g = ctx.createLinearGradient(tx, ty, hx, hy);
                g.addColorStop(0, 'rgba(234,208,143,0)');
                g.addColorStop(1, 'rgba(255,248,225,' + ((1 - m.life / 1000) * 0.9).toFixed(3) + ')');
                ctx.strokeStyle = g; ctx.lineWidth = 1.6;
                ctx.beginPath(); ctx.moveTo(tx, ty); ctx.lineTo(hx, hy); ctx.stroke();
            }
        }
        init();
        addEventListener('resize', () => { init(); if (stillMotion) paint(0, 0); });
        if (stillMotion) { paint(0, 0); return; }
        (function loop(now) {
            const dt = Math.max(0, Math.min(50, now - last)); last = now;
            if (!document.hidden) { soft.x += (mouse.x - soft.x) * 0.05; soft.y += (mouse.y - soft.y) * 0.05; paint(now, dt); }
            requestAnimationFrame(loop);
        })(last);
    })();

    /* ------------------------------------------------------------------ Saturn (ray traced, no libraries) */
    const gl = canvas.getContext('webgl', { antialias: false, alpha: false, powerPreference: 'high-performance' });
    if (!gl) { stage.classList.add('no-gl'); return; }

    const vertexSource = 'attribute vec2 p; void main(){ gl_Position = vec4(p, 0.0, 1.0); }';
    const fragmentSource = `
    #ifdef GL_FRAGMENT_PRECISION_HIGH
    precision highp float;
    #else
    precision mediump float;
    #endif
    uniform vec2 uRes, uCenter, uLook;
    uniform float uScale, uTime, uSold, uStake, uSweep, uDpr;

    const float TAU = 6.28318530718;
    const float SQUASH = 0.91;

    float hash(vec2 p){ vec3 q = fract(vec3(p.xyx) * 0.1031); q += dot(q, q.yzx + 33.33); return fract((q.x + q.y) * q.z); }
    float noise(vec2 p){
        vec2 i = floor(p), f = fract(p); f = f*f*(3.0-2.0*f);
        return mix(mix(hash(i), hash(i+vec2(1,0)), f.x), mix(hash(i+vec2(0,1)), hash(i+vec2(1,1)), f.x), f.y);
    }
    float fbm(vec2 p){ float v = 0.0, a = 0.5; for (int i = 0; i < 4; i++){ v += a*noise(p); p = p*2.03 + 17.1; a *= 0.5; } return v; }

    float band(float r, float a, float b, float soft){ return smoothstep(a-soft, a+soft, r) * (1.0 - smoothstep(b-soft, b+soft, r)); }

    /* opacity of the ring system at radius r (planet radius = 1) */
    float ringDensity(float r, float px){
        float s = max(px, 0.004);
        float d = band(r, 1.24, 1.52, s) * (0.16 + 0.10*smoothstep(1.24, 1.52, r))
                + band(r, 1.52, 1.95, s) * 0.92
                + band(r, 1.95, 2.02, s) * 0.06
                + band(r, 2.02, 2.28, s) * 0.70;
        d *= 1.0 - 0.85*band(r, 2.195, 2.215, s);
        float coarse = noise(vec2(r*34.0, 3.0));
        float fine = mix(noise(vec2(r*140.0, 9.0)), 0.5, smoothstep(0.003, 0.012, px));
        return clamp(d * (0.45 + 0.65*coarse + 0.5*(fine-0.25)), 0.0, 1.0);
    }

    /* 0 = shadowed by the planet, 1 = lit */
    float planetShadow(vec3 q, vec3 L){
        vec3 o = vec3(q.x, q.y/SQUASH, q.z), d = vec3(L.x, L.y/SQUASH, L.z);
        float t = -dot(o, d)/dot(d, d);
        if (t < 0.0) return 1.0;
        return smoothstep(0.97, 1.05, length(o + d*t));
    }

    vec3 planetColor(vec3 p, vec3 V, vec3 L){
        vec3 n = normalize(vec3(p.x, p.y/(SQUASH*SQUASH), p.z));
        float lat = p.y/SQUASH;
        float spin = uTime*0.035;
        float cs = cos(spin), sn = sin(spin);
        vec2 s = vec2(cs*p.x - sn*p.z, sn*p.x + cs*p.z);
        float swirl = fbm(vec2(s.x*3.0 + s.y*1.7, lat*9.0 + s.y*2.0));
        float y = lat + (swirl - 0.5)*0.075;
        float a = noise(vec2(y*7.0, 1.3)), b = noise(vec2(y*19.0, 4.7)), c = noise(vec2(y*53.0, 8.1));
        vec3 col = mix(vec3(0.55,0.37,0.22), vec3(0.93,0.77,0.50), smoothstep(0.2, 0.8, a));
        col = mix(col, vec3(1.00,0.92,0.72), smoothstep(0.45, 0.85, b)*0.75);
        col = mix(col, vec3(0.62,0.42,0.30), smoothstep(0.55, 0.9, c)*0.45);
        col = mix(col, vec3(1.00,0.94,0.78), band(y, -0.08, 0.10, 0.07)*0.45);
        col = mix(col, vec3(0.30,0.34,0.42), smoothstep(0.66, 0.96, lat));
        col *= 0.92 + 0.16*swirl;

        float ndl = dot(n, L);
        float light = smoothstep(-0.12, 0.35, ndl) * (0.25 + 0.95*max(ndl, 0.0));
        /* shadow the rings cast on the globe */
        float t = -p.y/L.y;
        if (t > 0.0) light *= 1.0 - 0.82*ringDensity(length((p + L*t).xz), 0.012);
        float limb = max(dot(n, V), 0.0);
        vec3 lit = col * light * (0.45 + 0.62*sqrt(limb));
        lit += col * vec3(0.10,0.07,0.05) * max(0.0, -n.y*0.5 + 0.5) * (1.0 - light) * 0.35;
        float rim = pow(1.0 - limb, 3.0);
        lit += vec3(1.0,0.78,0.45) * rim * smoothstep(-0.2, 0.7, ndl) * 0.55;
        lit += vec3(0.20,0.30,0.55) * rim * 0.16;
        return lit;
    }

    /* premultiplied colour of whatever the ring plane holds at q */
    vec4 ringColor(vec3 q, vec3 L, float px){
        float r = length(q.xz);
        if (r < 1.2 || r > 2.62) return vec4(0.0);
        /* the sold arc always ends near the front, so your shares appear facing you */
        float shift = 0.25 - uSold;
        float f = fract(atan(q.z, -q.x)/TAU - shift);
        float soft = 0.0018;
        float sold = uSold*uSweep;
        float inSold = 1.0 - smoothstep(sold - soft, sold + soft, f);
        inSold *= step(0.00001, uSold);
        float shownStake = uStake > 0.00001 ? max(uStake, 0.006) : 0.0;
        float start = min(uSold, 1.0 - shownStake);
        float inYou = shownStake > 0.0 ? smoothstep(start - soft, start + soft, f) * (1.0 - smoothstep(start + shownStake - soft, start + shownStake + soft, f)) : 0.0;
        inYou *= smoothstep(0.85, 1.0, uSweep);

        float shade = 0.12 + 0.88*planetShadow(q, L);
        float d = ringDensity(r, px);

        /* orbiting grain: inner material moves faster, as real rings do */
        float w = 0.22*pow(r, -1.5);
        float th = atan(q.z, q.x) - uTime*w;
        vec2 gp = vec2(cos(th), sin(th)) * r * 46.0;
        float grain = noise(gp);
        float glint = pow(noise(gp*1.7 + 31.0), 14.0) * 5.0;
        glint *= 1.0 - smoothstep(0.006, 0.016, px);

        float tone = noise(vec2(r*22.0, 6.0));
        vec3 open = mix(vec3(0.22,0.25,0.39), vec3(0.42,0.43,0.56), tone);
        vec3 gold = mix(vec3(0.70,0.47,0.17), vec3(1.00,0.87,0.55), tone);
        vec3 ice  = vec3(0.86,0.93,1.00);
        vec3 col = mix(open, gold, inSold);
        float pulse = 0.88 + 0.12*sin(uTime*2.6);
        col = mix(col, ice*(0.78 + 0.55*tone)*pulse, inYou);
        col *= (0.82 + 0.36*grain) * shade;
        col += mix(vec3(0.6,0.7,1.0), vec3(1.0,0.92,0.7), inSold) * glint * d * shade;
        float alpha = d * mix(0.80, 0.97, max(inSold, inYou));
        vec4 out_ = vec4(col*alpha, alpha);

        /* fine gauge around the outside, graduated every five percent */
        float lw = max(px*1.1, 0.006);
        float line = 1.0 - smoothstep(lw*0.4, lw*1.5, abs(r - 2.42));
        float tickF = abs(fract(f*20.0 + 0.5) - 0.5)/20.0 * TAU * r;
        float tick = (1.0 - smoothstep(lw*0.3, lw*1.2, tickF)) * band(r, 2.45, 2.50, lw*0.5);
        vec3 lineCol = mix(mix(vec3(0.24,0.27,0.42), vec3(1.0,0.82,0.43), inSold), ice*1.2, inYou);
        float la = line * mix(0.75, 1.0, max(inSold, inYou));
        out_.rgb += lineCol*la + vec3(0.45,0.43,0.50)*tick*0.55;
        out_.a = clamp(out_.a + la + tick*0.4, 0.0, 1.0);
        float halo = exp(-pow((r - 2.42)*22.0, 2.0)) * max(inSold*0.20, inYou*0.65);
        out_.rgb += lineCol*halo;

        /* bright bead at the head of the funded arc */
        float head = (shownStake > 0.0 ? mix(sold, start + shownStake, smoothstep(0.85, 1.0, uSweep)) : sold);
        float ha = (head + shift)*TAU;
        vec2 hp = vec2(-cos(ha), sin(ha))*2.42;
        float hd = length(q.xz - hp);
        if (uSold + uStake > 0.00001) out_.rgb += vec3(1.0,0.93,0.76) * (exp(-hd*hd*1500.0)*1.4 + exp(-hd*hd*130.0)*0.35);
        return out_;
    }

    vec3 stars(vec2 frag){
        vec3 c = vec3(0.0);
        for (int i = 0; i < 2; i++){
            float cell = (i == 0 ? 26.0 : 74.0) * uDpr;
            vec2 g = (frag + uLook*(i == 0 ? 7.0 : 18.0)*uDpr)/cell;
            vec2 id = floor(g);
            float h = hash(id + float(i)*91.7);
            if (h > 0.80){
                vec2 off = vec2(hash(id+3.1), hash(id+7.7))*0.7 + 0.15;
                float d = length(g - id - off)*cell/uDpr;
                float tw = 0.65 + 0.35*sin(uTime*(0.5 + 2.0*hash(id+1.9)) + h*40.0);
                float size = i == 0 ? 0.75 : 1.25;
                c += mix(vec3(0.65,0.76,1.0), vec3(1.0,0.89,0.70), hash(id+5.3)) * exp(-d*d/(size*size)) * tw * (i == 0 ? 0.55 : 0.95);
            }
        }
        return c;
    }

    void main(){
        vec2 frag = gl_FragCoord.xy;
        vec2 s = (frag - uCenter)/uScale;
        float roll = -0.23;
        vec2 sr = mat2(cos(roll), -sin(roll), sin(roll), cos(roll)) * s;

        float el = 0.49 + uLook.y*0.05, az = uLook.x*0.14;
        vec3 fwd = -vec3(sin(az)*cos(el), sin(el), cos(az)*cos(el));
        vec3 right = normalize(cross(fwd, vec3(0,1,0)));
        vec3 up = cross(right, fwd);
        vec3 ro = -fwd*11.0;
        vec3 rd = normalize(right*sr.x + up*sr.y - ro);
        vec3 L = normalize(vec3(-0.78, 0.40, 0.48));
        float px = 1.0/uScale;

        /* sky */
        float glow = exp(-dot(s - vec2(-0.7,0.5), s - vec2(-0.7,0.5))*0.20);
        vec3 col = vec3(0.027,0.047,0.086) + vec3(0.050,0.040,0.022)*glow;
        col += vec3(0.016,0.026,0.058) * pow(fbm(s*0.8 + 4.0), 2.0);
        col += stars(frag);

        /* globe */
        vec3 o = vec3(ro.x, ro.y/SQUASH, ro.z), d = vec3(rd.x, rd.y/SQUASH, rd.z);
        float A = dot(d, d), tc = -dot(o, d)/A;
        float miss = length(o + d*tc);
        float cover = clamp((1.0 - miss)/px + 0.5, 0.0, 1.0);
        float tPlanet = tc - sqrt(max(1.0 - miss*miss, 0.0)/A);

        float tRing = -ro.y/rd.y;
        vec3 q = ro + rd*tRing;
        vec4 ring = tRing > 0.0 ? ringColor(q, L, px*1.5) : vec4(0.0);
        bool inFront = tRing < tc - 0.0 && (cover <= 0.0 || tRing < tPlanet);
        if (cover > 0.0 && cover < 1.0) inFront = tRing < tc;

        if (!inFront) col = col*(1.0 - ring.a) + ring.rgb;
        col += vec3(0.95,0.68,0.36) * exp(-max(miss - 1.0, 0.0)*17.0) * 0.20 * smoothstep(0.4, -0.5, s.x - s.y*0.6) * (1.0 - cover);
        if (cover > 0.0) col = mix(col, planetColor(ro + rd*tPlanet, -rd, L), cover);
        if (inFront) col = col*(1.0 - ring.a) + ring.rgb;

        col = col/(1.0 + max(col - 0.8, 0.0)*0.55);
        col += (hash(frag + fract(uTime)) - 0.5)/160.0;
        gl_FragColor = vec4(col, 1.0);
    }`;

    let uniforms = null;
    function build() {
        const compile = (type, source) => {
            const shader = gl.createShader(type);
            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(shader));
            return shader;
        };
        const program = gl.createProgram();
        gl.attachShader(program, compile(gl.VERTEX_SHADER, vertexSource));
        gl.attachShader(program, compile(gl.FRAGMENT_SHADER, fragmentSource));
        gl.linkProgram(program);
        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(program));
        gl.useProgram(program);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
        const position = gl.getAttribLocation(program, 'p');
        gl.enableVertexAttribArray(position);
        gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0);
        uniforms = {};
        ['uRes', 'uCenter', 'uLook', 'uScale', 'uTime', 'uSold', 'uStake', 'uSweep', 'uDpr']
            .forEach((name) => uniforms[name] = gl.getUniformLocation(program, name));
    }

    try { build(); } catch (error) { console.warn('Saturn disabled:', error.message); stage.classList.add('no-gl'); return; }

    let quality = 1, dpr = 1, frame = 0, visible = true, lost = false;
    let stake = 0, began = null, last = 0, slow = 0, clock = 12;
    const look = { x: 0, y: 0, tx: 0, ty: 0 };
    const geometry = { x: 0, y: 0, scale: 100 };

    function resize() {
        dpr = Math.min(window.devicePixelRatio || 1, 1.75) * quality;
        const box = stage.getBoundingClientRect(), area = view.getBoundingClientRect();
        canvas.width = Math.max(1, Math.round(box.width * dpr));
        canvas.height = Math.max(1, Math.round(box.height * dpr));
        geometry.scale = Math.min(area.width / 5.35, area.height / 2.95) * dpr;
        geometry.x = (area.left - box.left + area.width / 2) * dpr;
        geometry.y = canvas.height - (area.top - box.top + area.height / 2) * dpr;
        gl.viewport(0, 0, canvas.width, canvas.height);
        redraw();
    }

    function draw(now) {
        frame = 0;
        if (lost) return;
        if (began === null) began = now;
        const delta = last ? Math.min(0.1, (now - last) / 1000) : 0.016;

        // Lower the resolution on slower GPUs.
        if (!stillMotion && last && now - last < 250) {
            slow = now - last > 30 ? slow + 1 : Math.max(0, slow - 1);
            if (slow > 40 && quality > 0.55) { quality -= 0.15; slow = 0; requestAnimationFrame(resize); }
        }
        last = now;
        clock += delta;

        // Opening sequence: the rings sweep into place once.
        const k = stillMotion ? 1 : Math.min(1, (now - began) / 2600);
        const sweep = 1 - Math.pow(1 - k, 3);

        const ease = stillMotion ? 1 : 1 - Math.exp(-delta * 7);
        stake += (stakeTarget - stake) * ease;
        if (Math.abs(stakeTarget - stake) < 0.00002) stake = stakeTarget;
        look.x += (look.tx - look.x) * ease * 0.45;
        look.y += (look.ty - look.y) * ease * 0.45;

        gl.uniform2f(uniforms.uRes, canvas.width, canvas.height);
        gl.uniform2f(uniforms.uCenter, geometry.x, geometry.y + (1 - sweep) * -26 * dpr);
        gl.uniform2f(uniforms.uLook, look.x, look.y);
        gl.uniform1f(uniforms.uScale, geometry.scale * (0.93 + 0.07 * sweep));
        gl.uniform1f(uniforms.uTime, clock);
        gl.uniform1f(uniforms.uSold, owned > 0 ? Math.max(0, 1 - stake) : 0);   // gold: not listed
        gl.uniform1f(uniforms.uStake, stake);
        gl.uniform1f(uniforms.uSweep, sweep);
        gl.uniform1f(uniforms.uDpr, dpr);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        stage.classList.add('is-live');

        if (!stillMotion && visible && !document.hidden) frame = requestAnimationFrame(draw);
    }

    redraw = () => { if (!frame && !lost) { last = 0; frame = requestAnimationFrame(draw); } };

    if (!stillMotion) {
        stage.addEventListener('pointermove', (event) => {
            const box = stage.getBoundingClientRect();
            look.tx = (event.clientX - box.left) / box.width * 2 - 1;
            look.ty = (event.clientY - box.top) / box.height * 2 - 1;
        });
        stage.addEventListener('pointerleave', () => { look.tx = 0; look.ty = 0; });
    }
    canvas.addEventListener('webglcontextlost', (event) => {
        event.preventDefault(); lost = true; cancelAnimationFrame(frame); frame = 0;
    });
    canvas.addEventListener('webglcontextrestored', () => { lost = false; build(); resize(); });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) redraw(); });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver((entries) => { visible = entries[0].isIntersecting; if (visible) redraw(); }).observe(stage);
    }
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(resize);
        observer.observe(stage); observer.observe(view);
    } else {
        window.addEventListener('resize', resize);
    }
    resize();
})();
</script>
@endpush