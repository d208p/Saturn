@extends('layouts.app')

@section('title', 'Deposit Funds')

@php
    $depositUser = Auth::user();
    $currentBalance = (float) ($depositUser->balance ?? 0);
@endphp

@push('styles')
<style>
    .dp { max-width: 1120px; margin: 0 auto; }
    .dp-back { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 18px; font-size: .85rem; text-decoration: none; transition: color .2s, transform .25s var(--ease-out, ease); }
    .dp-back:hover { color: var(--gold-bright, #EAD08F); transform: translateX(-3px); }
    .dp-back svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

    .dp-grid { display: grid; grid-template-columns: 1.08fr .92fr; gap: 24px; align-items: stretch; }

    /* ============ Stage (left) ============ */
    .stage {
        position: relative; overflow: hidden; isolation: isolate; display: flex; flex-direction: column; min-height: 600px; padding: 34px 34px 28px;
        border: 1px solid var(--gold-border); border-radius: 22px;
        background: radial-gradient(120% 90% at 85% 100%, rgba(198, 161, 91, .14), transparent 60%), linear-gradient(180deg, rgba(255, 255, 255, .045), rgba(255, 255, 255, .015));
        box-shadow: 0 40px 90px rgba(0, 0, 0, .4), 0 0 80px rgba(198, 161, 91, .06);
        animation: rise .8s var(--ease-out, cubic-bezier(.2, .8, .2, 1)) backwards;
    }
    .stage::before { content: ''; position: absolute; top: -1px; left: 12%; right: 12%; height: 1px; z-index: 2; background: linear-gradient(90deg, transparent, var(--gold-bright, #EAD08F), transparent); opacity: .7; }
    #stageCanvas { position: absolute; inset: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none; }
    @keyframes rise { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }

    .stage-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
    .eyebrow { display: inline-flex; align-items: center; gap: 9px; font-size: .68rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: var(--gold); }
    .eyebrow::before { content: ''; width: 22px; height: 1px; background: var(--gold); }
    .stage h1 { margin: 12px 0 6px; font-size: clamp(1.6rem, 3vw, 2.1rem); letter-spacing: -.03em; line-height: 1.1; }
    .stage .sub { margin: 0; max-width: 34ch; font-size: .92rem; color: var(--muted, #8E98AB); }

    .snd {
        display: grid; place-items: center; width: 38px; height: 38px; flex-shrink: 0; border-radius: 12px; cursor: pointer;
        border: 1px solid var(--card-border); background: rgba(255, 255, 255, .04); color: var(--muted, #8E98AB); transition: color .2s, border-color .2s, background .2s;
    }
    .snd:hover { color: var(--gold-bright, #EAD08F); border-color: var(--gold-border); }
    .snd svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .snd .off { display: none; }
    .snd[aria-pressed="false"] .on { display: none; }
    .snd[aria-pressed="false"] .off { display: block; }

    .odo-wrap { margin-top: auto; padding-top: 40px; }
    .odo-label { margin-bottom: 8px; font-size: .68rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--slate); }
    .odo {
        display: flex; align-items: flex-end; font-size: clamp(3.1rem, 6.6vw, 5.4rem); font-weight: 800; line-height: 1.04; letter-spacing: -.04em;
        font-variant-numeric: tabular-nums; text-shadow: 0 0 60px rgba(198, 161, 91, .28);
    }
    .odo .sym { color: var(--gold); margin-right: .06em; }
    .odo .sep { width: .3em; text-align: center; color: var(--slate); }
    .odo .col { position: relative; display: inline-block; height: 1.04em; width: .62em; overflow: hidden; }
    .odo .strip { display: flex; flex-direction: column; transition: transform .95s cubic-bezier(.16, .9, .2, 1); will-change: transform; }
    .odo .strip span { display: block; height: 1.04em; line-height: 1.04em; text-align: center; }
    .odo .cents { color: var(--gold-bright, #EAD08F); }
    .odo .cents.col { width: .62em; }
    .odo.bump { animation: bump .45s var(--ease-out, ease); }
    @keyframes bump { 40% { transform: scale(1.025); text-shadow: 0 0 90px rgba(234, 208, 143, .55); } }

    .meter { margin-top: 22px; }
    .meter-bar { display: grid; grid-template-columns: repeat(16, 1fr); gap: 5px; height: 12px; }
    .meter-bar i {
        border-radius: 3px; background: rgba(255, 255, 255, .07); transform-origin: bottom; transition: background .35s, box-shadow .35s, transform .35s var(--ease-out, ease);
        transition-delay: calc(var(--i) * 16ms);
    }
    .meter-bar i.on { background: linear-gradient(180deg, var(--gold-bright, #EAD08F), var(--gold)); box-shadow: 0 0 14px rgba(198, 161, 91, .5); transform: scaleY(1.28); }
    .meter-bar i.on.hot { background: linear-gradient(180deg, #fff3cf, var(--gold-bright, #EAD08F)); box-shadow: 0 0 20px rgba(234, 208, 143, .8); }
    .meter-ends { display: flex; justify-content: space-between; margin-top: 8px; font-size: .68rem; color: var(--slate); font-weight: 600; }

    .tier { position: relative; height: 1.5em; margin-top: 16px; overflow: hidden; font-size: 1rem; font-weight: 700; color: var(--gold-bright, #EAD08F); }
    .tier span { position: absolute; left: 0; top: 0; white-space: nowrap; transition: transform .5s var(--ease-out, ease), opacity .4s; }
    .tier span.out { transform: translateY(-110%); opacity: 0; }
    .tier span.in-start { transform: translateY(110%); opacity: 0; transition: none; }

    .after {
        display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 14px; margin-top: 22px; padding: 14px 16px;
        border: 1px solid var(--card-border); border-radius: 14px; background: rgba(5, 9, 18, .45); backdrop-filter: blur(8px);
    }
    .after .k { font-size: .64rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--slate); }
    .after .v { margin-top: 3px; font-size: 1.08rem; font-weight: 700; font-variant-numeric: tabular-nums; }
    .after .v.up { color: var(--green); }
    .after .arrow { width: 22px; height: 22px; fill: none; stroke: var(--gold); stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; animation: nudge 1.8s ease-in-out infinite; }
    @keyframes nudge { 50% { transform: translateX(4px); } }
    .after > div:last-child { text-align: right; }

    .trust { display: flex; flex-wrap: wrap; gap: 8px 18px; margin-top: 18px; font-size: .74rem; color: var(--muted, #8E98AB); }
    .trust span { display: inline-flex; align-items: center; gap: 7px; }
    .trust svg { width: 14px; height: 14px; fill: none; stroke: var(--gold); stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

    /* ============ Pay card (right) ============ */
    .pay {
        position: relative; display: flex; flex-direction: column; padding: 30px; border: 1px solid var(--card-border); border-radius: 22px;
        background: linear-gradient(180deg, rgba(255, 255, 255, .05), rgba(255, 255, 255, .02)); box-shadow: 0 30px 80px rgba(0, 0, 0, .3);
        animation: rise .8s .12s var(--ease-out, cubic-bezier(.2, .8, .2, 1)) backwards;
    }
    .pay h2 { margin: 0 0 4px; font-size: 1.25rem; letter-spacing: -.02em; }
    .pay .lede { margin: 0 0 22px; font-size: .86rem; color: var(--muted, #8E98AB); }
    .pay .lbl { display: flex; justify-content: space-between; align-items: baseline; margin: 0 0 8px; font-size: .66rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; color: var(--slate); }

    .alert-danger { margin-bottom: 16px; padding: 12px 14px; border-radius: 10px; border: 1px solid rgba(248, 113, 113, .35); background: var(--red-dim); color: #fecaca; font-size: .85rem; }

    #payment-error {
        display: none; align-items: flex-start; gap: 10px; margin-bottom: 16px; padding: 12px 14px; border-radius: 10px;
        border: 1px solid rgba(248, 113, 113, .4); background: var(--red-dim); border-left: 3px solid var(--red); color: #fecaca; font-size: .85rem; line-height: 1.5;
    }
    #payment-error.shake { animation: shake .45s; }
    @keyframes shake { 20%, 60% { transform: translateX(-6px); } 40%, 80% { transform: translateX(6px); } }

    #payment-success {
        display: none; margin-bottom: 16px; padding: 12px 14px; border-radius: 10px; border: 1px solid rgba(74, 222, 128, .3);
        background: rgba(74, 222, 128, .08); color: #4ade80; font-size: .85rem;
    }

    .amount-presets { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 0 0 20px; }
    .preset-btn {
        position: relative; overflow: hidden; padding: 13px 6px; border-radius: 12px; border: 1px solid var(--card-border); background: rgba(255, 255, 255, .03);
        color: var(--ivory); font-family: inherit; font-size: .98rem; font-weight: 800; cursor: pointer; text-align: center;
        transition: transform .25s var(--ease-out, ease), border-color .2s, background .2s, color .2s, box-shadow .3s;
    }
    .preset-btn:hover { transform: translateY(-2px); border-color: var(--gold-border); color: var(--gold-bright, #EAD08F); }
    .preset-btn:active { transform: scale(.96); }
    .preset-btn.active { border-color: var(--gold); color: var(--gold-bright, #EAD08F); background: linear-gradient(180deg, rgba(198, 161, 91, .22), rgba(198, 161, 91, .08)); box-shadow: 0 0 0 3px rgba(198, 161, 91, .12), 0 10px 30px rgba(198, 161, 91, .18); }
    .ripple { position: absolute; border-radius: 50%; pointer-events: none; background: rgba(234, 208, 143, .45); transform: scale(0); animation: ripple .65s ease-out forwards; }
    @keyframes ripple { to { transform: scale(4); opacity: 0; } }

    .input-wrapper { position: relative; display: flex; align-items: stretch; gap: 8px; margin-bottom: 6px; }
    .input-core { position: relative; flex: 1; min-width: 0; }
    .currency-symbol { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); font-weight: 800; color: var(--gold); font-size: 1.2rem; pointer-events: none; }
    .deposit-input {
        width: 100%; height: 56px; padding: 0 14px 0 38px; background: rgba(0, 0, 0, .28); border: 1px solid var(--card-border); border-radius: 14px; color: #fff;
        font-family: inherit; font-weight: 800; font-size: 1.25rem; font-variant-numeric: tabular-nums; outline: none; transition: border-color .2s, box-shadow .3s;
        -moz-appearance: textfield; appearance: textfield;
    }
    .deposit-input::-webkit-outer-spin-button, .deposit-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .deposit-input:focus { border-color: var(--gold-border); box-shadow: 0 0 0 4px rgba(198, 161, 91, .1); }
    .input-wrapper.bad .deposit-input { border-color: rgba(248, 113, 113, .6); box-shadow: 0 0 0 4px rgba(248, 113, 113, .08); }
    .input-wrapper.shake { animation: shake .45s; }
    .stepper {
        width: 56px; height: 56px; flex-shrink: 0; display: grid; place-items: center; border-radius: 14px; border: 1px solid var(--card-border); background: rgba(255, 255, 255, .04);
        color: var(--ivory); cursor: pointer; user-select: none; touch-action: manipulation; transition: transform .2s var(--ease-out, ease), border-color .2s, color .2s, background .2s;
    }
    .stepper:hover { border-color: var(--gold-border); color: var(--gold-bright, #EAD08F); background: var(--gold-dim); }
    .stepper:active { transform: scale(.92); }
    .stepper svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; }
    .range-hint { min-height: 1.2em; margin: 0 0 20px 2px; font-size: .74rem; color: var(--slate); transition: color .2s; }
    .range-hint.bad { color: #fca5a5; }

    .card-field { position: relative; margin-bottom: 20px; }
    #card-element {
        padding: 17px 44px 17px 16px; background: rgba(0, 0, 0, .28); border: 1px solid var(--card-border); border-radius: 14px; transition: border-color .25s, box-shadow .3s;
    }
    #card-element.StripeElement--focus { border-color: var(--gold-border); box-shadow: 0 0 0 4px rgba(198, 161, 91, .1); }
    #card-element.StripeElement--invalid { border-color: rgba(248, 113, 113, .6); }
    .card-field.complete #card-element { border-color: rgba(74, 222, 128, .5); box-shadow: 0 0 0 4px rgba(74, 222, 128, .07); }
    .card-tick { position: absolute; right: 14px; top: 50%; width: 22px; height: 22px; transform: translateY(-50%) scale(.4); opacity: 0; transition: transform .4s var(--ease-out, ease), opacity .3s; pointer-events: none; }
    .card-tick circle { fill: rgba(74, 222, 128, .18); }
    .card-tick path { fill: none; stroke: #4ade80; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
    .card-field.complete .card-tick { transform: translateY(-50%) scale(1); opacity: 1; }
    .card-note { min-height: 1.2em; margin: 7px 0 0 2px; font-size: .74rem; color: #fca5a5; }

    .summary-box { margin: 4px 0 18px; padding: 16px 18px; border: 1px solid var(--card-border); border-radius: 14px; background: rgba(0, 0, 0, .22); }
    .summary-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 9px; font-size: .88rem; font-variant-numeric: tabular-nums; }
    .summary-row:last-child { margin-bottom: 0; }
    .summary-row.total { margin-top: 12px; padding-top: 13px; border-top: 1px dashed rgba(255, 255, 255, .12); font-weight: 800; font-size: 1.1rem; }
    .free { display: inline-flex; align-items: center; gap: 6px; color: #4ade80; font-weight: 700; }
    .free::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #4ade80; box-shadow: 0 0 10px #4ade80; }

    #pay-button {
        position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; height: 60px; border: 0; border-radius: 16px;
        background: linear-gradient(180deg, #E6C77E, var(--gold)); color: var(--midnight); font-family: inherit; font-size: 1.05rem; font-weight: 800; cursor: pointer; letter-spacing: -.01em;
        box-shadow: 0 14px 40px rgba(198, 161, 91, .32), inset 0 1px 0 rgba(255, 255, 255, .55);
        transition: transform .25s var(--ease-out, ease), box-shadow .3s, filter .2s;
    }
    #pay-button::before { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0; transition: opacity .3s; background: radial-gradient(160px circle at var(--mx, 50%) var(--my, 50%), rgba(255, 255, 255, .45), transparent 60%); }
    #pay-button::after { content: ''; position: absolute; top: 0; left: -70%; width: 45%; height: 100%; pointer-events: none; transform: skewX(-20deg); background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .6), transparent); animation: sheen 4.2s 1.2s ease-in-out infinite; }
    @keyframes sheen { 0% { left: -70%; } 28%, 100% { left: 150%; } }
    #pay-button:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 20px 54px rgba(198, 161, 91, .5), inset 0 1px 0 rgba(255, 255, 255, .55); }
    #pay-button:hover:not(:disabled)::before { opacity: 1; }
    #pay-button:active:not(:disabled) { transform: scale(.985); }
    #pay-button:disabled { cursor: default; }
    #pay-button svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; transition: transform .3s var(--ease-out, ease); }
    #pay-button:hover:not(:disabled) svg { transform: translateX(4px); }
    #pay-button.busy { filter: saturate(.85); }
    #pay-button.busy::after, #pay-button.done::after { display: none; }
    #pay-button.done { background: linear-gradient(180deg, #6ee7a0, #22c55e); box-shadow: 0 14px 44px rgba(74, 222, 128, .4); }
    .spin { width: 20px; height: 20px; border-radius: 50%; border: 2.5px solid rgba(11, 18, 32, .22); border-top-color: var(--midnight); animation: spin .7s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }

    .steps { display: none; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 16px; }
    .steps.show { display: grid; animation: rise .4s var(--ease-out, ease); }
    .step { position: relative; padding-top: 12px; font-size: .7rem; font-weight: 700; color: var(--slate); transition: color .3s; }
    .step::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; border-radius: 3px; background: rgba(255, 255, 255, .08); }
    .step::after { content: ''; position: absolute; top: 0; left: 0; height: 3px; border-radius: 3px; width: 0; background: var(--gold-bright, #EAD08F); box-shadow: 0 0 10px rgba(234, 208, 143, .7); transition: width .6s var(--ease-out, ease); }
    .step.now { color: var(--gold-bright, #EAD08F); }
    .step.now::after { width: 55%; animation: pulse-w 1.2s ease-in-out infinite alternate; }
    .step.done { color: var(--ivory); }
    .step.done::after { width: 100%; animation: none; background: #4ade80; box-shadow: 0 0 10px rgba(74, 222, 128, .6); }
    @keyframes pulse-w { to { width: 85%; } }

    .locked { pointer-events: none; opacity: .6; transition: opacity .3s; }
    .secure { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 16px; font-size: .72rem; color: var(--slate); }
    .secure svg { width: 13px; height: 13px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

    /* ============ Celebration ============ */
    #confetti { position: fixed; inset: 0; width: 100%; height: 100%; z-index: 1200; pointer-events: none; }
    .celebrate {
        position: fixed; inset: 0; z-index: 1100; display: grid; place-items: center; padding: 20px; opacity: 0; visibility: hidden;
        background: radial-gradient(60% 50% at 50% 45%, rgba(198, 161, 91, .18), rgba(5, 8, 16, .88)); backdrop-filter: blur(10px); transition: opacity .5s, visibility .5s;
    }
    .celebrate.show { opacity: 1; visibility: visible; }
    .cel-card {
        position: relative; width: min(440px, 100%); padding: 38px 32px 30px; text-align: center; border: 1px solid var(--gold-border); border-radius: 26px;
        background: linear-gradient(180deg, rgba(20, 30, 52, .96), rgba(11, 18, 32, .98)); box-shadow: 0 50px 120px rgba(0, 0, 0, .6), 0 0 100px rgba(198, 161, 91, .22);
        transform: translateY(30px) scale(.92); transition: transform .8s cubic-bezier(.16, 1.2, .3, 1);
    }
    .celebrate.show .cel-card { transform: none; }
    .check { position: relative; width: 92px; height: 92px; margin: 0 auto 22px; }
    .check::before, .check::after { content: ''; position: absolute; inset: 0; border-radius: 50%; border: 2px solid rgba(74, 222, 128, .5); opacity: 0; }
    .celebrate.show .check::before { animation: halo 2.4s .5s ease-out infinite; }
    .celebrate.show .check::after { animation: halo 2.4s 1.3s ease-out infinite; }
    @keyframes halo { from { transform: scale(1); opacity: .9; } to { transform: scale(2.1); opacity: 0; } }
    .check svg { position: relative; width: 100%; height: 100%; overflow: visible; }
    .check .disc { fill: rgba(74, 222, 128, .14); stroke: #4ade80; stroke-width: 3; stroke-dasharray: 289; stroke-dashoffset: 289; }
    .check .tick { fill: none; stroke: #4ade80; stroke-width: 6; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 60; stroke-dashoffset: 60; }
    .celebrate.show .check .disc { animation: draw .8s .25s var(--ease-out, ease) forwards; }
    .celebrate.show .check .tick { animation: draw .5s .8s var(--ease-out, ease) forwards; }
    @keyframes draw { to { stroke-dashoffset: 0; } }
    .cel-card h3 { margin: 0 0 6px; font-size: 1.35rem; letter-spacing: -.02em; }
    .cel-amount { margin: 10px 0 8px; font-size: clamp(2.4rem, 9vw, 3.3rem); font-weight: 800; letter-spacing: -.04em; line-height: 1.05; color: var(--gold-bright, #EAD08F); font-variant-numeric: tabular-nums; text-shadow: 0 0 50px rgba(234, 208, 143, .45); }
    .cel-card p { margin: 0; font-size: .88rem; color: var(--muted, #8E98AB); }
    .cel-bar { height: 4px; margin: 24px 0 6px; border-radius: 4px; overflow: hidden; background: rgba(255, 255, 255, .08); }
    .cel-bar b { display: block; height: 100%; width: 0; background: linear-gradient(90deg, var(--gold), var(--gold-bright, #EAD08F)); }
    .celebrate.show .cel-bar b { animation: fill var(--reload, 4500ms) .4s linear forwards; }
    @keyframes fill { to { width: 100%; } }
    .cel-small { font-size: .72rem; color: var(--slate); }
    .cel-actions { display: flex; gap: 10px; margin-top: 22px; }
    .cel-actions a, .cel-actions button {
        flex: 1; display: inline-flex; align-items: center; justify-content: center; height: 46px; border-radius: 13px; font-family: inherit; font-size: .88rem; font-weight: 800; text-decoration: none; cursor: pointer;
        transition: transform .2s var(--ease-out, ease), background .2s, border-color .2s;
    }
    .cel-actions a { background: var(--gold); color: var(--midnight); border: 0; }
    .cel-actions button { background: transparent; color: var(--ivory); border: 1px solid var(--card-border); }
    .cel-actions a:hover, .cel-actions button:hover { transform: translateY(-2px); }
    .cel-actions button:hover { border-color: var(--gold-border); background: var(--gold-dim); }

    @media (max-width: 960px) {
        .dp-grid { grid-template-columns: 1fr; }
        .stage { min-height: 0; padding: 26px 22px 22px; }
        .odo-wrap { padding-top: 28px; }
        .pay { padding: 24px 20px; }
    }
    @media (max-width: 520px) {
        .amount-presets { gap: 8px; }
        .after { grid-template-columns: 1fr; gap: 8px; }
        .after .arrow { display: none; }
        .after > div:last-child { text-align: left; }
        .stepper { width: 50px; }
        .cel-actions { flex-direction: column; }
    }
    @media (prefers-reduced-motion: reduce) {
        .odo .strip, .meter-bar i { transition: none !important; }
        .stage, .pay, #pay-button::after, .after .arrow { animation: none !important; }
    }
</style>
@endpush

@section('content')
<div class="dp">

    <a href="{{ route('portfolio') }}" class="dp-back muted">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="M11 18l-6-6 6-6"/></svg>
        Back to Portfolio
    </a>

    <div class="dp-grid">

        {{-- ============ LEFT: the stage ============ --}}
        <section class="stage" id="stage" aria-label="Deposit preview">
            <canvas id="stageCanvas" aria-hidden="true"></canvas>

            <div class="stage-top">
                <div>
                    <div class="eyebrow">Fuel your portfolio</div>
                    <h1>Deposit Funds</h1>
                    <p class="sub">Add funds using your credit or debit card. It lands in your Saturn balance, ready to invest.</p>
                </div>
                <button type="button" class="snd" id="sound" aria-pressed="true" aria-label="Toggle celebration sound" title="Celebration sound">
                    <svg class="on" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/></svg>
                    <svg class="off" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><path d="m22 9-6 6"/><path d="m16 9 6 6"/></svg>
                </button>
            </div>

            <div class="odo-wrap">
                <div class="odo-label">You are depositing</div>
                <div class="odo" id="odo" role="img" aria-label="€100.00"></div>

                <div class="meter" aria-hidden="true">
                    <div class="meter-bar" id="meter"></div>
                    <div class="meter-ends"><span>€5</span><span>€10,000</span></div>
                </div>

                <div class="tier" id="tier" aria-live="polite"><span>A solid start.</span></div>

                <div class="after">
                    <div>
                        <div class="k">Balance now</div>
                        <div class="v" id="bal-now">€{{ number_format($currentBalance, 2) }}</div>
                    </div>
                    <svg class="arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>
                    <div>
                        <div class="k">After deposit</div>
                        <div class="v up" id="bal-after">€{{ number_format($currentBalance + 100, 2) }}</div>
                    </div>
                </div>

                <div class="trust">
                    <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2 3 14h8l-1 8 10-12h-8z"/></svg>Instant card payment</span>
                    <span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>No processing fee</span>
                    <span><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>Secured by Stripe</span>
                </div>
            </div>
        </section>

        {{-- ============ RIGHT: the payment card ============ --}}
        <section class="pay" id="pay-card">

            <h2>Payment details</h2>
            <p class="lede">Choose an amount, add your card and you are done.</p>

            @if($errors->has('deposit'))
                <div class="alert alert-danger">{{ $errors->first('deposit') }}</div>
            @endif

            <div id="payment-error" role="alert"></div>

            <div id="payment-success">
                Payment successful. Your Saturn balance will update shortly.
            </div>

            <div id="form-body">

                <div class="lbl"><span>Select amount</span></div>

                <div class="amount-presets" id="presets">
                    <button type="button" class="preset-btn" data-amount="50">€50</button>
                    <button type="button" class="preset-btn active" data-amount="100">€100</button>
                    <button type="button" class="preset-btn" data-amount="250">€250</button>
                    <button type="button" class="preset-btn" data-amount="500">€500</button>
                </div>

                <div class="lbl"><span>Custom amount</span></div>

                <div class="input-wrapper" id="amount-field">
                    <button type="button" class="stepper" id="dec" aria-label="Decrease amount"><svg viewBox="0 0 24 24"><path d="M5 12h14"/></svg></button>
                    <div class="input-core">
                        <span class="currency-symbol">€</span>
                        <input
                            type="number"
                            id="deposit-amount"
                            value="100.00"
                            min="5"
                            max="10000"
                            step="5"
                            inputmode="decimal"
                            class="deposit-input"
                            aria-describedby="range-hint"
                        >
                    </div>
                    <button type="button" class="stepper" id="inc" aria-label="Increase amount"><svg viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M5 12h14"/></svg></button>
                </div>
                <div class="range-hint" id="range-hint">Between €5.00 and €10,000.00 per deposit.</div>

                <div class="lbl"><span>Card details</span></div>

                <div class="card-field" id="card-field">
                    <div id="card-element"></div>
                    <svg class="card-tick" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11"/><path d="M7 12.5l3.3 3.3L17 9"/></svg>
                    <div class="card-note" id="card-note" role="alert"></div>
                </div>

                <div class="summary-box">
                    <div class="summary-row">
                        <span class="muted">Deposit Amount</span>
                        <span id="summary-subtotal">€100.00</span>
                    </div>
                    <div class="summary-row">
                        <span class="muted">Processing Fee</span>
                        <span class="free">Free</span>
                    </div>
                    <div class="summary-row total">
                        <span>Account Credit</span>
                        <span id="summary-total" style="color: var(--gold-bright, #EAD08F);">€100.00</span>
                    </div>
                </div>

                <button type="button" id="pay-button">
                    <span class="spin" id="pay-spin" hidden></span>
                    <span id="pay-label">Deposit €100.00</span>
                    <svg id="pay-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>
                </button>

                <div class="steps" id="steps" aria-live="polite">
                    <div class="step" data-step="1">Securing payment</div>
                    <div class="step" data-step="2">Confirming card</div>
                    <div class="step" data-step="3">Crediting balance</div>
                </div>

                <div class="secure">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    Card details go straight to Stripe and never touch Saturn servers.
                </div>
            </div>
        </section>

    </div>
</div>

{{-- Celebration layer --}}
<canvas id="confetti" aria-hidden="true"></canvas>
<div class="celebrate" id="celebrate" role="status" aria-live="polite">
    <div class="cel-card">
        <div class="check">
            <svg viewBox="0 0 100 100" aria-hidden="true">
                <circle class="disc" cx="50" cy="50" r="46"/>
                <path class="tick" d="M30 52l14 14 27-30"/>
            </svg>
        </div>
        <h3>Payment successful</h3>
        <div class="cel-amount" id="cel-amount">€0.00</div>
        <p>Your Saturn balance will update shortly.</p>
        <div class="cel-bar"><b></b></div>
        <div class="cel-small">Refreshing your balance&hellip;</div>
        <div class="cel-actions">
            <a href="{{ route('portfolio') }}" id="cel-go">View portfolio</a>
            <button type="button" id="cel-again">Deposit again</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')

<script src="https://js.stripe.com/v3/"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const MIN = 5, MAX = 10000, RELOAD_MS = 4500;
    const START_BALANCE = {{ json_encode($currentBalance) }};

    /* ---------- Elements ---------- */
    const amountInput = $('#deposit-amount');
    const amountField = $('#amount-field');
    const rangeHint = $('#range-hint');
    const subtotalEl = $('#summary-subtotal');
    const totalEl = $('#summary-total');
    const presetBtns = $$('.preset-btn');
    const payBtn = $('#pay-button');
    const payLabel = $('#pay-label');
    const paySpin = $('#pay-spin');
    const payArrow = $('#pay-arrow');
    const errorBox = $('#payment-error');
    const successBox = $('#payment-success');
    const formBody = $('#form-body');
    const stepsEl = $('#steps');
    const cardField = $('#card-field');
    const cardNote = $('#card-note');
    const balAfter = $('#bal-after');

    /* ---------- Formatting ---------- */
    const fmt = (n) => '€' + (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const clamp = (n, a, b) => Math.min(b, Math.max(a, n));

    /* ---------- Number tween (summary lines) ---------- */
    function tweenText(el, to, ms = 500) {
        const from = el._v ?? to;
        el._v = to;
        cancelAnimationFrame(el._raf);
        if (reduce || from === to) { el.textContent = fmt(to); return; }
        const t0 = performance.now();
        const step = (now) => {
            const p = clamp((now - t0) / ms, 0, 1), e = 1 - Math.pow(1 - p, 3);
            el.textContent = fmt(from + (to - from) * e);
            if (p < 1) el._raf = requestAnimationFrame(step);
        };
        el._raf = requestAnimationFrame(step);
    }

    /* ---------- Haptics + sound ---------- */
    const buzz = (p) => { try { if (navigator.vibrate) navigator.vibrate(p); } catch (e) {} };

    let soundOn = true;
    try { soundOn = localStorage.getItem('saturn.deposit.sound') !== 'off'; } catch (e) {}
    const soundBtn = $('#sound');
    soundBtn.setAttribute('aria-pressed', String(soundOn));
    soundBtn.addEventListener('click', () => {
        soundOn = !soundOn;
        soundBtn.setAttribute('aria-pressed', String(soundOn));
        try { localStorage.setItem('saturn.deposit.sound', soundOn ? 'on' : 'off'); } catch (e) {}
        if (soundOn) tone([880], .05);
    });

    let audio = null;
    function primeAudio() {
        try {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            if (audio.state === 'suspended') audio.resume();
        } catch (e) {}
    }
    function tone(freqs, gap = .09, vol = .1, type = 'triangle') {
        if (!soundOn) return;
        try {
            primeAudio();
            if (!audio) return;
            const t = audio.currentTime;
            freqs.forEach((f, i) => {
                const o = audio.createOscillator(), g = audio.createGain(), s = t + i * gap;
                o.type = type; o.frequency.value = f;
                g.gain.setValueAtTime(0.0001, s);
                g.gain.linearRampToValueAtTime(vol, s + .02);
                g.gain.exponentialRampToValueAtTime(.0001, s + .6);
                o.connect(g); g.connect(audio.destination);
                o.start(s); o.stop(s + .65);
            });
        } catch (e) {}
    }

    /* ============================================================
       Odometer: every digit is a vertical strip that rolls to its value
       ============================================================ */
    const odo = $('#odo');
    let odoLen = 0;

    function buildOdo(str) {
        odo.innerHTML = '';
        odoLen = str.length;
        const sym = document.createElement('span');
        sym.className = 'sym';
        sym.textContent = '€';
        odo.appendChild(sym);
        const dot = str.indexOf('.');
        for (let i = 0; i < str.length; i++) {
            const ch = str[i];
            if (/\d/.test(ch)) {
                const col = document.createElement('span');
                col.className = 'col' + (i > dot ? ' cents' : '');
                const strip = document.createElement('span');
                strip.className = 'strip';
                for (let d = 0; d < 10; d++) {
                    const s = document.createElement('span');
                    s.textContent = d;
                    strip.appendChild(s);
                }
                col.appendChild(strip);
                odo.appendChild(col);
            } else {
                const sep = document.createElement('span');
                sep.className = 'sep' + (ch === '.' ? '' : '');
                sep.textContent = ch;
                if (ch === '.') sep.style.color = 'var(--gold)';
                odo.appendChild(sep);
            }
        }
    }

    function setOdo(value, animate = true) {
        const v = clamp(Number(value) || 0, 0, 999999999);
        const str = v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const rebuilt = str.length !== odoLen;
        if (rebuilt) buildOdo(str);

        odo.setAttribute('aria-label', fmt(v));

        const strips = $$('.strip', odo);
        const digits = str.replace(/[^\d]/g, '').split('');

        strips.forEach((strip, i) => {
            const target = 'translateY(' + (-Number(digits[i]) * 1.04) + 'em)';
            if (rebuilt || !animate || reduce) {
                strip.style.transition = 'none';
                if (rebuilt && animate && !reduce) {
                    strip.style.transform = 'translateY(0)';
                    void strip.offsetHeight;
                    strip.style.transition = '';
                    strip.style.transitionDelay = (strips.length - 1 - i) * 40 + 'ms';
                    strip.style.transform = target;
                } else {
                    strip.style.transform = target;
                }
            } else {
                strip.style.transition = '';
                // The right-most digits settle first, like a real odometer.
                strip.style.transitionDelay = (strips.length - 1 - i) * 35 + 'ms';
                strip.style.transform = target;
            }
        });

        if (animate && !reduce) {
            odo.classList.remove('bump');
            void odo.offsetWidth;
            odo.classList.add('bump');
        }
    }

    /* ============================================================
       Thrust meter + tier copy
       ============================================================ */
    const SEGS = 16;
    const meter = $('#meter');
    for (let i = 0; i < SEGS; i++) {
        const s = document.createElement('i');
        s.style.setProperty('--i', i);
        meter.appendChild(s);
    }
    const segEls = $$('i', meter);

    // Log scale so that €5 to €500 still feels like a lot of progress.
    const power = (a) => clamp(Math.log(Math.max(a, MIN) / MIN) / Math.log(MAX / MIN), 0, 1);

    function setMeter(a) {
        const lit = a < MIN ? 0 : Math.max(1, Math.round(power(a) * SEGS));
        segEls.forEach((s, i) => {
            s.classList.toggle('on', i < lit);
            s.classList.toggle('hot', i < lit && i >= lit - 2);
        });
    }

    const TIERS = [
        [25, 'Small steps count.'],
        [100, 'A solid start.'],
        [250, 'Now we are talking.'],
        [500, 'Serious momentum.'],
        [2000, 'Big orbit energy.'],
        [Infinity, 'Full thrust.']
    ];
    const tierEl = $('#tier');
    let tierText = 'A solid start.';
    function setTier(a) {
        const text = (TIERS.find(t => a < t[0]) || TIERS[TIERS.length - 1])[1];
        if (text === tierText) return;
        tierText = text;
        const old = tierEl.lastElementChild;
        const next = document.createElement('span');
        next.textContent = text;
        next.className = 'in-start';
        tierEl.appendChild(next);
        void next.offsetWidth;
        next.className = '';
        if (old) { old.classList.add('out'); setTimeout(() => old.remove(), 520); }
    }

    /* ============================================================
       The planet: it charges up as the amount grows
       ============================================================ */
    const stage = $('#stage');
    const cv = $('#stageCanvas');
    const ctx = cv.getContext('2d');
    const TAU = Math.PI * 2;
    let W = 0, H = 0, dpr = 1;
    let energy = 0.35, energyTarget = 0.35, boost = 0, boostTarget = 0, flash = 0;
    const sparks = [];

    const TILT = -0.4, SQ = 0.3;
    const RINGS = [[1.36, 1.5, .2], [1.54, 1.8, .6], [1.83, 1.93, .3], [1.97, 2.22, .75], [2.26, 2.3, .35], [2.34, 2.4, .22]];
    const parts = Array.from({ length: 210 }, () => {
        const r = 1.4 + Math.random() * 1.0;
        return { a: Math.random() * TAU, r, s: (0.5 + Math.random() * 0.5) / Math.pow(r, 1.5) * 0.55, z: 0.6 + Math.random() * 1.2, tw: Math.random() * TAU };
    });

    function resize() {
        const r = stage.getBoundingClientRect();
        dpr = Math.min(2, window.devicePixelRatio || 1);
        W = r.width; H = r.height;
        cv.width = Math.round(W * dpr);
        cv.height = Math.round(H * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        if (reduce) draw(0);
    }

    function planetGeom() {
        const narrow = W < 560;
        const R = Math.min(W, H) * (narrow ? 0.2 : 0.235);
        return { R, x: W * (narrow ? 0.8 : 0.79), y: H * (narrow ? 0.18 : 0.8) };
    }

    function ringHalf(g, front, e) {
        ctx.save();
        ctx.translate(g.x, g.y); ctx.rotate(TILT); ctx.scale(1, SQ);
        RINGS.forEach(([a, b, al]) => {
            ctx.lineWidth = (b - a) * g.R;
            ctx.strokeStyle = 'rgba(234,208,143,' + (al * (0.5 + 0.5 * e + flash * 0.4)).toFixed(3) + ')';
            ctx.beginPath();
            ctx.arc(0, 0, (a + b) / 2 * g.R, front ? 0 : Math.PI, front ? Math.PI : TAU);
            ctx.stroke();
        });
        ctx.restore();
    }

    function globe(g) {
        const { R, x, y } = g;
        ctx.save();
        ctx.beginPath(); ctx.arc(x, y, R, 0, TAU); ctx.clip();
        const base = ctx.createRadialGradient(x - R * .42, y - R * .46, R * .08, x, y, R * 1.08);
        base.addColorStop(0, '#F8E9BC'); base.addColorStop(.4, '#D2AE66'); base.addColorStop(.8, '#8f6a30'); base.addColorStop(1, '#4b3516');
        ctx.fillStyle = base; ctx.fillRect(x - R, y - R, R * 2, R * 2);
        ctx.translate(x, y); ctx.rotate(TILT);
        const bands = [[-.82, .1, 0], [-.6, .13, 1], [-.36, .08, 0], [-.14, .16, 1], [.1, .1, 0], [.3, .14, 1], [.54, .09, 0], [.74, .12, 1]];
        bands.forEach(([p, h, light]) => {
            ctx.fillStyle = light ? 'rgba(255,238,190,.14)' : 'rgba(80,50,15,.2)';
            ctx.fillRect(-R, p * R, R * 2, h * R);
        });
        ctx.rotate(-TILT); ctx.translate(-x, -y);
        const night = ctx.createRadialGradient(x + R * .55, y + R * .5, R * .2, x + R * .2, y + R * .15, R * 1.35);
        night.addColorStop(0, 'rgba(4,7,14,0)'); night.addColorStop(.65, 'rgba(4,7,14,.5)'); night.addColorStop(1, 'rgba(4,7,14,.9)');
        ctx.fillStyle = night; ctx.fillRect(x - R, y - R, R * 2, R * 2);
        ctx.restore();
    }

    function drawParts(g, front, e, t) {
        const n = Math.round(36 + e * 170);
        const cos = Math.cos(TILT), sin = Math.sin(TILT);
        ctx.globalCompositeOperation = 'lighter';
        for (let i = 0; i < n; i++) {
            const p = parts[i];
            const isFront = Math.sin(p.a) > 0;
            if (isFront !== front) continue;
            const px = Math.cos(p.a) * p.r * g.R, py = Math.sin(p.a) * p.r * g.R * SQ;
            const X = g.x + px * cos - py * sin, Y = g.y + px * sin + py * cos;
            const tw = 0.55 + 0.45 * Math.sin(t * 2 + p.tw);
            ctx.fillStyle = 'rgba(246,229,180,' + (0.3 + 0.5 * tw * (0.4 + e)).toFixed(3) + ')';
            ctx.beginPath(); ctx.arc(X, Y, p.z * (0.8 + e * 0.8), 0, TAU); ctx.fill();
        }
        ctx.globalCompositeOperation = 'source-over';
    }

    function burst(n, power = 1) {
        const g = planetGeom();
        for (let i = 0; i < n; i++) {
            const a = Math.random() * TAU, sp = (60 + Math.random() * 220) * power;
            sparks.push({ x: g.x, y: g.y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp, life: 1, size: 1 + Math.random() * 2.4 });
        }
        flash = Math.min(1, flash + 0.6 * power);
    }

    function draw(dt, t = 0) {
        ctx.clearRect(0, 0, W, H);
        const g = planetGeom(), e = energy;

        // Glow
        const pulse = 1 + boost * 0.12 * Math.sin(t * 9);
        const gr = g.R * (1.5 + e * 1.7 + flash * 0.8) * pulse;
        const glow = ctx.createRadialGradient(g.x, g.y, g.R * .6, g.x, g.y, gr);
        glow.addColorStop(0, 'rgba(234,208,143,' + (0.12 + e * 0.3 + flash * 0.25).toFixed(3) + ')');
        glow.addColorStop(1, 'rgba(198,161,91,0)');
        ctx.fillStyle = glow;
        ctx.fillRect(g.x - gr, g.y - gr, gr * 2, gr * 2);

        ringHalf(g, false, e);
        drawParts(g, false, e, t);
        globe(g);
        ringHalf(g, true, e);
        drawParts(g, true, e, t);

        // Sparks
        ctx.globalCompositeOperation = 'lighter';
        for (let i = sparks.length - 1; i >= 0; i--) {
            const s = sparks[i];
            s.x += s.vx * dt; s.y += s.vy * dt; s.vx *= 0.985; s.vy *= 0.985; s.life -= dt * 0.9;
            if (s.life <= 0) { sparks.splice(i, 1); continue; }
            ctx.fillStyle = 'rgba(246,229,180,' + (s.life * 0.9).toFixed(3) + ')';
            ctx.beginPath(); ctx.arc(s.x, s.y, s.size * s.life + 0.4, 0, TAU); ctx.fill();
        }
        ctx.globalCompositeOperation = 'source-over';
    }

    let last = performance.now(), running = !reduce;
    function frame(now) {
        if (!running) return;
        const dt = Math.min(0.05, (now - last) / 1000); last = now;
        energy += (energyTarget - energy) * Math.min(1, dt * 4);
        boost += (boostTarget - boost) * Math.min(1, dt * 3);
        flash *= Math.pow(0.04, dt);
        const spin = 1 + boost * 5;
        for (let i = 0; i < parts.length; i++) parts[i].a += parts[i].s * dt * spin;
        draw(dt, now / 1000);
        requestAnimationFrame(frame);
    }
    document.addEventListener('visibilitychange', () => {
        if (reduce) return;
        running = !document.hidden;
        if (running) { last = performance.now(); requestAnimationFrame(frame); }
    });
    new ResizeObserver(resize).observe(stage);
    resize();
    if (!reduce) requestAnimationFrame(frame);

    /* ============================================================
       Confetti and coins
       ============================================================ */
    const cf = $('#confetti');
    const cfx = cf.getContext('2d');
    const COLORS = ['#C6A15B', '#EAD08F', '#F5F2EA', '#8f6a30', '#F8E9BC', '#4ade80'];

    function confetti() {
        if (reduce) return;
        const dpr2 = Math.min(2, window.devicePixelRatio || 1);
        const w = window.innerWidth, h = window.innerHeight;
        cf.width = w * dpr2; cf.height = h * dpr2;
        cfx.setTransform(dpr2, 0, 0, dpr2, 0, 0);

        const pieces = [];
        const cannon = (x, dirX, n) => {
            for (let i = 0; i < n; i++) {
                const ang = -Math.PI / 2 + dirX * (0.15 + Math.random() * 0.55) + (Math.random() - 0.5) * 0.3;
                const sp = (700 + Math.random() * 700) * Math.min(1, h / 800 + 0.3);
                pieces.push(mk(x, h + 10, Math.cos(ang) * sp, Math.sin(ang) * sp));
            }
        };
        const mk = (x, y, vx, vy) => ({
            x, y, vx, vy, rot: Math.random() * TAU, vr: (Math.random() - 0.5) * 12, ph: Math.random() * TAU,
            w: 6 + Math.random() * 8, h: 4 + Math.random() * 7, c: COLORS[(Math.random() * COLORS.length) | 0],
            kind: Math.random() < 0.28 ? 'coin' : Math.random() < 0.5 ? 'rect' : 'dot', life: 1
        });
        cannon(0, 1, 70);
        cannon(w, -1, 70);
        for (let i = 0; i < 60; i++) {
            const a = Math.random() * TAU, sp = 200 + Math.random() * 600;
            pieces.push(mk(w / 2, h * 0.42, Math.cos(a) * sp, Math.sin(a) * sp - 200));
        }

        const t0 = performance.now();
        let prev = t0;
        (function tick(now) {
            const dt = Math.min(0.04, (now - prev) / 1000); prev = now;
            cfx.clearRect(0, 0, w, h);
            let alive = 0;
            pieces.forEach(p => {
                p.vy += 1500 * dt; p.vx *= 0.992; p.vy *= 0.992;
                p.x += p.vx * dt; p.y += p.vy * dt; p.rot += p.vr * dt; p.ph += dt * 7;
                if (p.y > h + 40) return;
                alive++;
                const fade = clamp((6000 - (now - t0)) / 1500, 0, 1);
                cfx.save();
                cfx.globalAlpha = fade;
                cfx.translate(p.x, p.y); cfx.rotate(p.rot);
                cfx.fillStyle = p.c;
                if (p.kind === 'coin') {
                    const sx = Math.abs(Math.cos(p.ph));
                    cfx.scale(Math.max(0.12, sx), 1);
                    cfx.beginPath(); cfx.arc(0, 0, p.w * 0.9, 0, TAU); cfx.fill();
                    cfx.strokeStyle = 'rgba(11,18,32,.35)'; cfx.lineWidth = 1.5;
                    cfx.beginPath(); cfx.arc(0, 0, p.w * 0.55, 0, TAU); cfx.stroke();
                } else if (p.kind === 'rect') {
                    cfx.scale(1, Math.abs(Math.cos(p.ph)) * 0.9 + 0.1);
                    cfx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                } else {
                    cfx.beginPath(); cfx.arc(0, 0, p.w * 0.35, 0, TAU); cfx.fill();
                }
                cfx.restore();
            });
            if (alive && now - t0 < 6500) requestAnimationFrame(tick);
            else cfx.clearRect(0, 0, w, h);
        })(t0);
    }

    /* ============================================================
       Amount logic (same rules as before: €5 to €10,000)
       ============================================================ */
    const num = () => parseFloat(amountInput.value);

    function render(source) {
        const a = num() || 0;
        const valid = !Number.isNaN(a) && a >= MIN && a <= MAX;

        presetBtns.forEach(b => b.classList.toggle('active', parseFloat(b.dataset.amount) === a));

        tweenText(subtotalEl, a);
        tweenText(totalEl, a);
        tweenText(balAfter, START_BALANCE + (valid ? a : 0));

        setOdo(a, source !== 'init');
        setMeter(valid ? a : (a > MAX ? MAX : 0));
        setTier(a);

        const e = valid || a > MAX ? 0.15 + power(Math.min(a, MAX)) * 0.85 : 0.1;
        const grew = e > energyTarget;
        energyTarget = e;
        if (source === 'preset' || source === 'step') burst(grew ? 22 : 10, grew ? 1 : 0.5);

        const bad = a !== 0 && !valid;
        amountField.classList.toggle('bad', bad);
        rangeHint.classList.toggle('bad', bad);
        rangeHint.textContent = bad
            ? (a < MIN ? 'The minimum deposit is €5.00.' : 'The maximum deposit is €10,000.00.')
            : 'Between €5.00 and €10,000.00 per deposit.';

        if (!payBtn.disabled) payLabel.textContent = valid ? 'Deposit ' + fmt(a) : 'Deposit funds';
    }

    presetBtns.forEach(button => {
        button.addEventListener('click', (ev) => {
            // Ripple
            const r = button.getBoundingClientRect(), d = Math.max(r.width, r.height);
            const rp = document.createElement('span');
            rp.className = 'ripple';
            rp.style.cssText = 'width:' + d + 'px;height:' + d + 'px;left:' + (ev.clientX - r.left - d / 2) + 'px;top:' + (ev.clientY - r.top - d / 2) + 'px';
            button.appendChild(rp);
            setTimeout(() => rp.remove(), 700);

            amountInput.value = parseFloat(button.dataset.amount).toFixed(2);
            buzz(8);
            tone([660 + power(parseFloat(button.dataset.amount)) * 440], .05, .05, 'sine');
            render('preset');
        });
    });

    amountInput.addEventListener('input', () => render('type'));
    amountInput.addEventListener('blur', () => {
        const a = num();
        if (!Number.isNaN(a) && a >= MIN && a <= MAX) amountInput.value = a.toFixed(2);
    });

    // Stepper buttons, with press and hold to keep rolling
    function stepAmount(dir) {
        const a = num() || 0;
        const s = a < 100 ? 5 : a < 1000 ? 25 : 100;
        const n = dir > 0 ? (Math.floor(a / s + 1e-9) + 1) * s : (Math.ceil(a / s - 1e-9) - 1) * s;
        amountInput.value = clamp(n, MIN, MAX).toFixed(2);
        buzz(5);
        render('step');
    }
    function holdable(btn, dir) {
        let t1, t2;
        const stop = () => { clearTimeout(t1); clearInterval(t2); };
        btn.addEventListener('pointerdown', (e) => {
            e.preventDefault();
            stepAmount(dir);
            t1 = setTimeout(() => { t2 = setInterval(() => stepAmount(dir), 110); }, 420);
        });
        ['pointerup', 'pointerleave', 'pointercancel'].forEach(ev => btn.addEventListener(ev, stop));
        btn.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); stepAmount(dir); } });
    }
    holdable($('#inc'), 1);
    holdable($('#dec'), -1);

    // Light follows the cursor on the pay button
    payBtn.addEventListener('pointermove', (e) => {
        const r = payBtn.getBoundingClientRect();
        payBtn.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        payBtn.style.setProperty('--my', (e.clientY - r.top) + 'px');
    });
    payBtn.addEventListener('pointerdown', primeAudio);

    /* ============================================================
       Stripe (flow unchanged: PaymentIntent -> confirm -> webhook)
       ============================================================ */
    let stripe = null, cardElement = null;

    function showError(message) {
        errorBox.textContent = message;
        errorBox.style.display = 'flex';
        errorBox.classList.remove('shake');
        void errorBox.offsetWidth;
        errorBox.classList.add('shake');
        successBox.style.display = 'none';
        errorBox.scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
    }

    if (typeof Stripe === 'undefined') {
        showError('The payment form could not load. Disable any ad blocker for this page and refresh.');
        payBtn.disabled = true;
    } else {
        stripe = Stripe(@json($stripeKey));

        const elements = stripe.elements({
            fonts: [{ cssSrc: 'https://fonts.googleapis.com/css2?family=Manrope:wght@500;600&display=swap' }]
        });

        cardElement = elements.create('card', {
            style: {
                base: {
                    color: '#ffffff',
                    fontFamily: 'Manrope, system-ui, sans-serif',
                    fontSmoothing: 'antialiased',
                    fontSize: '16px',
                    '::placeholder': { color: '#8E98AB' }
                },
                invalid: {
                    color: '#ff6b6b',
                    iconColor: '#ff6b6b'
                }
            }
        });

        cardElement.mount('#card-element');

        cardElement.on('change', (ev) => {
            cardField.classList.toggle('complete', !!ev.complete);
            cardNote.textContent = ev.error ? ev.error.message : '';
            if (ev.complete) { buzz(10); burst(12, 0.6); }
        });
    }

    /* ---------- Pay button states ---------- */
    function setStep(n) {
        stepsEl.classList.add('show');
        $$('.step', stepsEl).forEach(s => {
            const i = Number(s.dataset.step);
            s.classList.toggle('done', i < n);
            s.classList.toggle('now', i === n);
        });
    }

    function lockForm(on) {
        ['#presets', '#amount-field', '#card-field'].forEach(sel => $(sel).classList.toggle('locked', on));
    }

    function resetButton() {
        payBtn.disabled = false;
        payBtn.classList.remove('busy', 'done');
        paySpin.hidden = true;
        payArrow.style.display = '';
        stepsEl.classList.remove('show');
        lockForm(false);
        boostTarget = 0;
        render('reset');
    }

    function setBusy() {
        payBtn.disabled = true;
        payBtn.classList.add('busy');
        paySpin.hidden = false;
        payArrow.style.display = 'none';
        payLabel.textContent = 'Processing...';
        lockForm(true);
        boostTarget = 1;
    }

    /* ---------- Celebration ---------- */
    let reloadTimer = null;
    function celebrate(amount) {
        const box = $('#celebrate');
        $('#celebrate .cel-card').style.setProperty('--reload', RELOAD_MS + 'ms');
        box.style.setProperty('--reload', RELOAD_MS + 'ms');

        payBtn.classList.remove('busy');
        payBtn.classList.add('done');
        paySpin.hidden = true;
        payArrow.style.display = 'none';
        payLabel.textContent = 'Payment Successful';

        boostTarget = 0;
        energyTarget = 1;
        burst(140, 1.5);
        setTimeout(() => burst(70, 1.1), 450);

        box.classList.add('show');
        confetti();
        tone([523.25, 659.25, 783.99, 1046.5], .09, .12);
        buzz([30, 50, 30, 50, 90]);

        // Count the amount up
        const el = $('#cel-amount');
        if (reduce) {
            el.textContent = '+' + fmt(amount);
        } else {
            const t0 = performance.now() + 350;
            (function up(now) {
                const p = clamp((now - t0) / 1300, 0, 1), e = 1 - Math.pow(1 - p, 4);
                el.textContent = '+' + fmt(amount * e);
                if (p < 1) requestAnimationFrame(up);
            })(performance.now());
        }

        setTimeout(() => { const go = $('#cel-go'); if (go) go.focus({ preventScroll: true }); }, 900);

        /*
         * The webhook is the authoritative balance update.
         * Give it a moment to reach Laravel, then reload.
         */
        reloadTimer = setTimeout(() => { window.location.reload(); }, RELOAD_MS);
    }
    $('#cel-again').addEventListener('click', () => { clearTimeout(reloadTimer); window.location.reload(); });

    /* ---------- Friendly messages for non-JSON / HTTP failures ---------- */
    function httpMessage(status, data) {
        if (data && data.error) return data.error;
        if (status === 419) return 'Your session expired. Refresh the page and try again.';
        if (status === 401) return 'You are signed out. Sign in again to continue.';
        if (status === 429) return 'Too many attempts. Wait a moment and try again.';
        if (status === 422) {
            const first = data && data.errors ? Object.values(data.errors)[0] : null;
            return (first && first[0]) || (data && data.message) || 'Please check the amount and try again.';
        }
        return 'Failed to initialize payment.';
    }

    /* ---------- Pay ---------- */
    let busy = false;

    payBtn.addEventListener('click', async () => {

        if (busy || !stripe) return;

        errorBox.style.display = 'none';
        successBox.style.display = 'none';

        const amount = parseFloat(amountInput.value);

        if (Number.isNaN(amount) || amount < MIN || amount > MAX) {

            showError('Deposit amount must be between €5.00 and €10,000.00.');

            amountField.classList.remove('shake');
            void amountField.offsetWidth;
            amountField.classList.add('shake');
            buzz([40, 40, 40]);
            amountInput.focus();
            return;
        }

        busy = true;
        setBusy();
        setStep(1);

        try {

            /*
             * 1. Ask Laravel to create the Stripe PaymentIntent.
             */
            const response = await fetch(
                "{{ route('deposit.createPaymentIntent') }}",
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },

                    body: JSON.stringify({ amount: amount })
                }
            );

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(httpMessage(response.status, data));
            }

            if (!data.clientSecret) {
                throw new Error('Stripe did not return a client secret.');
            }

            /*
             * 2. Confirm the payment with Stripe.
             */
            setStep(2);

            const result = await stripe.confirmCardPayment(
                data.clientSecret,
                { payment_method: { card: cardElement } }
            );

            // Stripe.js detected an error.
            if (result.error) {
                showError(result.error.message || 'Payment failed.');
                buzz([40, 40, 40]);
                busy = false;
                resetButton();
                return;
            }

            /*
             * 3. Payment succeeded.
             *
             * DO NOT update the Saturn balance here.
             * Stripe's webhook will do that.
             */
            if (result.paymentIntent && result.paymentIntent.status === 'succeeded') {
                setStep(3);
                $$('.step', stepsEl).forEach(s => { s.classList.remove('now'); s.classList.add('done'); });
                successBox.style.display = 'block';
                celebrate(amount);
                return; // stays "busy": the page reloads shortly
            }

            // Payment may still be processing.
            if (result.paymentIntent && result.paymentIntent.status === 'processing') {
                successBox.textContent = 'Payment is processing. Your balance will update once Stripe confirms the payment.';
                successBox.style.display = 'block';
                busy = false;
                resetButton();
                return;
            }

            throw new Error('Payment was not completed.');

        } catch (error) {

            console.error('Deposit error:', error);

            showError(error.message || 'Unable to process payment.');
            buzz([40, 40, 40]);
            busy = false;
            resetButton();
        }
    });

    // bfcache: coming back via the browser's back button should not leave a stuck button.
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) { busy = false; resetButton(); $('#celebrate').classList.remove('show'); }
    });

    render('init');
});
</script>

@endpush