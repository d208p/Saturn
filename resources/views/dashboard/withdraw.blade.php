@extends('layouts.app')

@section('title', 'Withdraw Funds')

@push('styles')
<style>
    /* ---------- Page layout ---------- */
    .withdraw-wrap { max-width: 1000px; margin: 0 auto; }
    .back-link { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 18px; font-size: .85rem; font-weight: 600; text-decoration: none; transition: color .2s, gap .25s var(--ease-out); }
    .back-link:hover { color: var(--ivory); gap: 12px; }

    .withdraw-grid { grid-template-columns: minmax(0, 1.2fr) minmax(0, .8fr); align-items: start; }
    .withdraw-card { padding: 30px; }

    .wd-head { display: flex; align-items: center; gap: 16px; margin-bottom: 26px; }
    .wd-icon {
        width: 52px; height: 52px; border-radius: 14px; flex-shrink: 0; display: grid; place-items: center;
        background: var(--gold-dim); border: 1px solid var(--gold-border); color: var(--gold-bright);
        box-shadow: 0 0 30px rgba(198, 161, 91, .15);
    }
    .wd-icon .icon { width: 24px; height: 24px; }
    .wd-head h2 { font-size: 1.4rem; letter-spacing: -.02em; line-height: 1.2; }
    .wd-head p { font-size: .85rem; margin-top: 4px; }

    /* ---------- Balance ---------- */
    .balance-box {
        position: relative; overflow: hidden;
        display: flex; justify-content: space-between; align-items: center; gap: 12px;
        padding: 20px 22px; margin-bottom: 26px; border-radius: 14px;
        background: linear-gradient(135deg, rgba(198, 161, 91, .18), rgba(198, 161, 91, .05));
        border: 1px solid var(--gold-border);
    }
    .balance-box::after {
        content: ''; position: absolute; width: 220px; height: 220px; right: -60px; top: -110px; border-radius: 50%; pointer-events: none;
        border: 1px solid rgba(198, 161, 91, .25); box-shadow: 0 0 0 28px rgba(198, 161, 91, .04), 0 0 0 56px rgba(198, 161, 91, .025);
    }
    .balance-box .stat-label { margin-bottom: 4px; }
    .balance-amount { font-size: 2rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; color: var(--gold-bright); }
    .balance-box .badge { position: relative; z-index: 1; }

    /* ---------- Alerts and callouts ---------- */
    .alert { display: flex; align-items: flex-start; gap: 12px; padding: 14px 16px; border-radius: 12px; font-size: .86rem; margin-bottom: 20px; }
    .alert .icon { margin-top: 2px; }
    .alert-error { background: var(--red-dim); border: 1px solid rgba(248, 113, 113, .35); color: #fecaca; }
    .alert-error .icon { color: var(--red); }
    .callout { display: flex; align-items: flex-start; gap: 14px; padding: 16px; border-radius: 12px; font-size: .86rem; border: 1px dashed rgba(198, 161, 91, .4); background: rgba(198, 161, 91, .05); }
    .callout .icon { color: var(--gold); margin-top: 2px; }
    .callout a { color: var(--gold-bright); font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
    .callout-block { margin-bottom: 24px; }

    /* ---------- Fields ---------- */
    .field { margin-bottom: 26px; }
    .field > label, .field-title { display: flex; align-items: center; gap: 10px; font-size: .9rem; font-weight: 700; margin-bottom: 12px; }
    .step-n {
        width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0;
        font-size: .72rem; font-weight: 800; color: var(--gold-bright); background: var(--gold-dim); border: 1px solid var(--gold-border);
    }

    .bank-option {
        position: relative; display: flex; align-items: center; gap: 14px; padding: 14px 16px; margin-bottom: 10px;
        border: 1px solid var(--card-border); border-radius: 12px; background: rgba(0, 0, 0, .2); cursor: pointer;
        transition: border-color .25s, background .25s, transform .25s var(--ease-out), box-shadow .3s;
    }
    .bank-option:hover { border-color: rgba(255, 255, 255, .16); transform: translateY(-1px); }
    .bank-option input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
    .bank-option:focus-within { outline: 2px solid var(--gold-border); outline-offset: 2px; }
    .bank-option.selected { border-color: var(--gold-border); background: linear-gradient(90deg, rgba(198, 161, 91, .14), rgba(198, 161, 91, .04)); box-shadow: 0 0 30px rgba(198, 161, 91, .07); }
    .bank-ico { width: 40px; height: 40px; border-radius: 10px; flex-shrink: 0; display: grid; place-items: center; background: rgba(255, 255, 255, .05); color: var(--muted, #8E98AB); transition: background .25s, color .25s; }
    .bank-option.selected .bank-ico { background: var(--gold-dim); color: var(--gold-bright); }
    .bank-info { flex: 1; min-width: 0; }
    .bank-name { font-weight: 700; font-size: .92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .bank-meta { font-size: .78rem; margin-top: 1px; }
    .bank-default { margin-left: 8px; vertical-align: 1px; }
    .bank-tick {
        width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center;
        border: 1.5px solid var(--card-border); color: transparent; transition: all .3s var(--ease-out);
    }
    .bank-tick .icon { width: 13px; height: 13px; stroke-width: 3; transform: scale(0); transition: transform .3s var(--ease-out); }
    .bank-option.selected .bank-tick { background: var(--gold); border-color: var(--gold); color: var(--midnight); }
    .bank-option.selected .bank-tick .icon { transform: scale(1); }

    .amount-wrap { position: relative; }
    .amount-wrap .cur { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); font-size: 1.5rem; font-weight: 800; color: var(--slate); pointer-events: none; transition: color .2s; }
    .amount-wrap:focus-within .cur { color: var(--gold); }
    .field input[type="number"] {
        width: 100%; padding: 16px 18px 16px 44px; border-radius: 12px; font-family: inherit; font-size: 1.6rem; font-weight: 800; letter-spacing: -.02em;
        font-variant-numeric: tabular-nums; color: var(--ivory); background: rgba(0, 0, 0, .28); border: 1px solid var(--card-border); outline: none;
        transition: border-color .2s, box-shadow .3s; -moz-appearance: textfield; appearance: textfield;
    }
    .field input[type="number"]::-webkit-outer-spin-button, .field input[type="number"]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .field input[type="number"]::placeholder { color: rgba(255, 255, 255, .18); }
    .field input[type="number"]:focus { border-color: var(--gold-border); box-shadow: 0 0 0 4px rgba(198, 161, 91, .1); }
    .field input[type="number"]:disabled { opacity: .45; cursor: not-allowed; }
    .field.is-error input[type="number"] { border-color: rgba(248, 113, 113, .6); box-shadow: 0 0 0 4px rgba(248, 113, 113, .08); }

    .quick { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    .quick button {
        padding: 7px 14px; border-radius: 100px; border: 1px solid var(--card-border); background: transparent;
        color: var(--slate); font-family: inherit; font-size: .8rem; font-weight: 700; cursor: pointer;
        transition: border-color .15s, color .15s, background .15s, transform .15s;
    }
    .quick button:hover:not(:disabled) { color: var(--ivory); border-color: rgba(255, 255, 255, .18); }
    .quick button:active:not(:disabled) { transform: scale(.94); }
    .quick button.active { border-color: var(--gold-border); color: var(--gold); background: var(--gold-dim); }
    .quick button:disabled { opacity: .35; cursor: not-allowed; }

    .meter { height: 4px; border-radius: 2px; background: var(--card-border); margin-top: 16px; overflow: hidden; }
    .meter i { display: block; height: 100%; width: var(--pct, 0%); border-radius: 2px; background: linear-gradient(90deg, var(--gold), var(--gold-bright)); box-shadow: 0 0 12px rgba(198, 161, 91, .6); transition: width .45s var(--ease-out), background .3s; }
    .field.is-error .meter i { background: var(--red); box-shadow: 0 0 12px rgba(248, 113, 113, .5); }
    .hint { display: flex; justify-content: space-between; gap: 12px; margin-top: 8px; font-size: .78rem; color: var(--slate); transition: color .2s; }
    .field.is-error .hint { color: var(--red); }
    .hint .pct { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .field-error { margin-top: 8px; font-size: .8rem; color: var(--red); }

    .note { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; margin: 4px 0 20px; border-radius: 12px; background: rgba(0, 0, 0, .2); font-size: .82rem; }
    .note .icon { color: var(--gold); margin-top: 2px; }

    /* ---------- Submit ---------- */
    .submit-btn { width: 100%; padding: 15px 20px; font-size: .95rem; }
    .submit-btn .btn-label { display: inline-flex; align-items: center; gap: 10px; }
    .submit-btn.is-loading { pointer-events: none; }
    .submit-btn.is-loading .btn-label::before {
        content: ''; width: 16px; height: 16px; border-radius: 50%; border: 2px solid rgba(11, 18, 32, .25); border-top-color: var(--midnight);
        animation: spin .7s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* ---------- Summary ---------- */
    .summary-card { position: sticky; top: 96px; padding: 26px; }
    .summary-card .receive { font-size: 2.6rem; font-weight: 800; letter-spacing: -.04em; line-height: 1.1; font-variant-numeric: tabular-nums; color: var(--slate); transition: color .4s; }
    .summary-card.ready .receive { background: linear-gradient(180deg, #F6E5B4, #C6A15B 80%); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
    .sum-status { font-size: .82rem; margin: 6px 0 20px; color: var(--slate); min-height: 1.3em; }
    .sum-rows { border-top: 1px solid var(--card-border); }
    .sum-rows > div { display: flex; justify-content: space-between; gap: 16px; padding: 12px 0; border-bottom: 1px solid var(--card-border); font-size: .86rem; }
    .sum-rows dt { color: var(--slate); }
    .sum-rows dd { font-weight: 700; text-align: right; font-variant-numeric: tabular-nums; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .eta { list-style: none; position: relative; margin: 22px 0 18px; padding-left: 4px; }
    .eta::before { content: ''; position: absolute; left: 10px; top: 10px; bottom: 10px; width: 2px; background: var(--card-border); }
    .eta::after {
        content: ''; position: absolute; left: 10px; top: 10px; width: 2px; height: calc(100% - 20px); background: linear-gradient(180deg, var(--gold), var(--gold-bright));
        box-shadow: 0 0 10px rgba(198, 161, 91, .6); transform-origin: top; transform: scaleY(0); transition: transform 1.2s var(--ease-out) .2s;
    }
    .summary-card.ready .eta::after { transform: scaleY(1); }
    .eta li { position: relative; display: flex; gap: 16px; align-items: flex-start; padding: 8px 0; }
    .eta .dot {
        position: relative; z-index: 1; width: 14px; height: 14px; margin: 3px 0 0 3px; border-radius: 50%; flex-shrink: 0;
        background: var(--midnight); border: 2px solid var(--card-border); transition: all .5s var(--ease-out);
    }
    .summary-card.ready .eta .dot { background: var(--gold-bright); border-color: var(--gold-bright); box-shadow: 0 0 0 5px rgba(198, 161, 91, .15), 0 0 14px var(--gold); }
    .summary-card.ready .eta li:nth-child(2) .dot { transition-delay: .35s; }
    .summary-card.ready .eta li:nth-child(3) .dot { transition-delay: .7s; }
    .eta b { display: block; font-size: .86rem; line-height: 1.3; }
    .eta small { font-size: .78rem; color: var(--slate); }

    .secure { display: flex; gap: 10px; align-items: flex-start; font-size: .76rem; color: var(--slate); padding-top: 16px; border-top: 1px solid var(--card-border); }
    .secure .icon { width: 15px; height: 15px; color: var(--gold); margin-top: 2px; }

    @media (max-width: 860px) {
        .withdraw-grid { grid-template-columns: 1fr; }
        .summary-card { position: static; }
        .withdraw-card { padding: 22px 18px; }
        .balance-amount { font-size: 1.7rem; }
    }
</style>
@endpush

@section('content')
@php
    $balance = (float) ($user->balance ?? 0);
    $banks = collect($bankAccounts)->values();
    $selectedId = old('external_account_id')
        ?? data_get($banks->first(fn ($b) => ! empty($b['default_for_currency'])), 'id')
        ?? data_get($banks->first(), 'id');
    $selectedBank = $banks->first(fn ($b) => (string) $b['id'] === (string) $selectedId) ?? $banks->first();
    $canSubmit = $payoutsReady && $balance >= 10 && $banks->count() > 0;
    $maxCents = (int) floor(round($balance * 100, 4));
    $maxAmount = number_format($maxCents / 100, 2, '.', '');
@endphp
    <div class="withdraw-wrap">
        <a href="{{ route('account.index') }}" class="back-link muted">
            <svg class="icon"><use href="#icon-arrow-left"/></svg> Back to Account
        </a>

        <div class="grid withdraw-grid">
            <div class="card withdraw-card">
                <div class="wd-head">
                    <div class="wd-icon" aria-hidden="true">
                        <svg class="icon" viewBox="0 0 24 24"><path d="M3 10l9-6 9 6"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/><path d="M3 20h18"/></svg>
                    </div>
                    <div>
                        <h2>Withdraw Funds</h2>
                        <p class="muted">Transfer funds securely from your account balance to your verified bank account via Stripe.</p>
                    </div>
                </div>

                @if($errors->has('withdrawal'))
                    <div class="alert alert-error" role="alert">
                        <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/></svg>
                        <div>{{ $errors->first('withdrawal') }}</div>
                    </div>
                @endif

                <!-- Balance Info -->
                <div class="balance-box">
                    <div>
                        <div class="stat-label">Available cash</div>
                        <div class="balance-amount stat-value">€{{ number_format($balance, 2) }}</div>
                    </div>
                    @if(! $payoutsReady)
                        <span class="badge neutral">Setup needed</span>
                    @elseif($balance < 10)
                        <span class="badge muted">Below €10 minimum</span>
                    @else
                        <span class="badge positive">Ready</span>
                    @endif
                </div>

                @if(!$payoutsReady)
                    <div class="callout callout-block">
                        <svg class="icon" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <div>
                            Your payout account isn't verified with Stripe yet.
                            <a href="{{ route('account.stripe.onboarding') }}">Finish setup</a> to enable withdrawals.
                        </div>
                    </div>
                @endif

                <form action="{{ route('withdraw.process') }}" method="POST" id="withdrawForm" data-balance="{{ $balance }}" data-min="10" novalidate>
                    @csrf

                    <!-- Select Destination Account -->
                    <div class="field" role="radiogroup" aria-labelledby="destLabel">
                        <div class="field-title" id="destLabel"><span class="step-n">1</span> Select Destination Bank Account</div>
                        @forelse($banks as $bank)
                            <label class="bank-option {{ (string) $bank['id'] === (string) $selectedId ? 'selected' : '' }}">
                                <input type="radio" name="external_account_id" value="{{ $bank['id'] }}"
                                       data-name="{{ $bank['bank_name'] }}" data-last4="{{ $bank['last4'] }}"
                                       {{ (string) $bank['id'] === (string) $selectedId ? 'checked' : '' }}>
                                <span class="bank-ico" aria-hidden="true">
                                    <svg class="icon" viewBox="0 0 24 24"><path d="M3 10l9-6 9 6"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/><path d="M3 20h18"/></svg>
                                </span>
                                <div class="bank-info">
                                    <div class="bank-name">{{ $bank['bank_name'] }}@if(! empty($bank['default_for_currency'])) <span class="badge neutral bank-default">Default</span>@endif</div>
                                    <div class="bank-meta muted">•••• {{ $bank['last4'] }} · {{ $bank['currency'] }}</div>
                                </div>
                                <span class="bank-tick" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                            </label>
                        @empty
                            <div class="callout">
                                <svg class="icon" viewBox="0 0 24 24"><path d="M3 10l9-6 9 6"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/><path d="M3 20h18"/></svg>
                                <div>
                                    No bank account connected. Please add one in your
                                    <a href="{{ route('account.index') }}">account settings</a> first.
                                </div>
                            </div>
                        @endforelse
                        @if($errors->has('external_account_id'))
                            <div class="field-error" role="alert">{{ $errors->first('external_account_id') }}</div>
                        @endif
                    </div>

                    <!-- Amount Input -->
                    <div class="field {{ $errors->has('amount') ? 'is-error' : '' }}" id="amountField">
                        <label for="amount"><span class="step-n">2</span> Withdrawal Amount (€)</label>
                        <div class="amount-wrap">
                            <span class="cur" aria-hidden="true">€</span>
                            <input
                                type="number"
                                id="amount"
                                name="amount"
                                step="0.01"
                                min="10"
                                max="{{ $user->balance ?? 0 }}"
                                placeholder="100.00"
                                inputmode="decimal"
                                autocomplete="off"
                                value="{{ old('amount') }}"
                                aria-describedby="amtHint"
                                required
                                {{ $balance < 10 ? 'disabled' : '' }}
                            >
                        </div>
                        <div class="quick" id="quick">
                            @foreach([50, 100, 250, 500] as $q)
                                <button type="button" data-amount="{{ $q }}" {{ ! $canSubmit || $q > $balance ? 'disabled' : '' }}>€{{ $q }}</button>
                            @endforeach
                            <button type="button" data-amount="{{ $maxAmount }}" {{ ! $canSubmit ? 'disabled' : '' }}>Max</button>
                        </div>
                        <div class="meter" aria-hidden="true"><i id="meterFill"></i></div>
                        <div class="hint" id="amtHint" aria-live="polite">
                            <span id="hintText">{{ $errors->has('amount') ? $errors->first('amount') : 'Minimum withdrawal amount: €10.00' }}</span>
                            <span class="pct" id="pctText"></span>
                        </div>
                    </div>

                    <!-- Processing Time Note -->
                    <div class="note muted">
                        <svg class="icon" viewBox="0 0 24 24"><path d="M13 3L5 13.5h6L10 21l8-10.5h-6L13 3z"/></svg>
                        <div>Payouts are processed through Stripe and typically arrive in your bank account within 1–3 business days.</div>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-gold btn-block submit-btn"
                        id="submitBtn"
                        {{ $canSubmit ? '' : 'disabled' }}
                    >
                        <span class="btn-label">Confirm Withdrawal</span>
                    </button>
                </form>
            </div>

            <!-- Live summary -->
            <aside class="card summary-card" id="summary" aria-label="Withdrawal summary">
                <div class="stat-label">Withdrawing</div>
                <div class="receive" id="sumReceive">€0.00</div>
                <div class="sum-status" id="sumStatus" aria-live="polite">Enter an amount to see the details.</div>

                <dl class="sum-rows">
                    <div><dt>To</dt><dd id="sumBank">@if($banks->count()){{ data_get($selectedBank, 'bank_name') }} •••• {{ data_get($selectedBank, 'last4') }}@else — @endif</dd></div>
                    <div><dt>Balance now</dt><dd>€{{ number_format($balance, 2) }}</dd></div>
                    <div><dt>Balance after</dt><dd id="sumRemain">€{{ number_format($balance, 2) }}</dd></div>
                </dl>

                <ol class="eta" aria-label="What happens next">
                    <li><span class="dot"></span><div><b>Requested</b><small id="etaToday">Today</small></div></li>
                    <li><span class="dot"></span><div><b>Processed by Stripe</b><small>Automatic, no action needed</small></div></li>
                    <li><span class="dot"></span><div><b>In your bank</b><small id="etaRange">Within 1–3 business days</small></div></li>
                </ol>

                <p class="secure">
                    <svg class="icon" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <span>Payouts go only to bank accounts verified with Stripe. Nothing leaves your balance until you confirm.</span>
                </p>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';
    const form = document.getElementById('withdrawForm');
    if (!form) return;

    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const balance = parseFloat(form.dataset.balance) || 0;
    const MIN = parseFloat(form.dataset.min) || 10;
    const amt = document.getElementById('amount');
    const field = document.getElementById('amountField');
    const hintText = document.getElementById('hintText');
    const pctText = document.getElementById('pctText');
    const meter = document.getElementById('meterFill');
    const summary = document.getElementById('summary');
    const sumReceive = document.getElementById('sumReceive');
    const sumStatus = document.getElementById('sumStatus');
    const sumRemain = document.getElementById('sumRemain');
    const sumBank = document.getElementById('sumBank');
    const quick = document.getElementById('quick');
    const submitBtn = document.getElementById('submitBtn');
    const DEFAULT_HINT = 'Minimum withdrawal amount: €10.00';

    // Keep a server-side validation message on screen until the user changes the amount
    const serverMsg = field.classList.contains('is-error') ? hintText.textContent : '';
    let pristine = !!serverMsg;

    const fmt = (v) => '€' + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // Smoothly count the big number up or down
    let cur = 0, raf = 0;
    function tween(to) {
        cancelAnimationFrame(raf);
        if (reduce) { cur = to; sumReceive.textContent = fmt(to); return; }
        const from = cur, t0 = performance.now(), dur = 380;
        (function frame(now) {
            const p = Math.min(1, (now - t0) / dur);
            const e = 1 - Math.pow(1 - p, 3);
            cur = from + (to - from) * e;
            sumReceive.textContent = fmt(cur);
            if (p < 1) raf = requestAnimationFrame(frame);
        })(t0);
    }

    function update() {
        const raw = amt.value.trim();
        const num = parseFloat(raw);
        const cents = Math.round(num * 100);
        const has = raw !== '' && isFinite(cents);
        const v = has ? cents / 100 : 0;
        const balCents = Math.round(balance * 100);
        let state = 'idle', msg = DEFAULT_HINT;

        if (has) {
            if (cents < MIN * 100) { state = 'error'; msg = 'The minimum withdrawal is €10.00.'; }
            else if (cents > balCents) { state = 'error'; msg = 'That is more than your available cash (' + fmt(balance) + ').'; }
            else { state = 'ok'; msg = 'You can withdraw this amount.'; }
        }

        field.classList.toggle('is-error', pristine || state === 'error');
        amt.setAttribute('aria-invalid', pristine || state === 'error' ? 'true' : 'false');
        hintText.textContent = pristine ? serverMsg : msg;

        const pct = balance > 0 && has ? Math.min(100, (cents / balCents) * 100) : 0;
        meter.style.setProperty('--pct', pct.toFixed(1) + '%');
        pctText.textContent = state === 'ok' ? Math.round(pct) + '% of your balance' : '';

        summary.classList.toggle('ready', state === 'ok');
        tween(state === 'ok' ? v : 0);
        sumRemain.textContent = fmt(state === 'ok' ? balance - v : balance);
        sumStatus.textContent = state === 'ok' ? 'Review the details, then confirm.' : (state === 'error' ? 'Adjust the amount to continue.' : 'Enter an amount to see the details.');

        quick.querySelectorAll('button').forEach((b) => b.classList.toggle('active', has && Math.round(parseFloat(b.dataset.amount) * 100) === cents));
    }

    amt.addEventListener('input', () => { pristine = false; update(); });
    quick.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-amount]');
        if (!b || b.disabled) return;
        pristine = false;
        amt.value = b.dataset.amount;
        update();
        amt.focus();
    });

    // Bank selection
    const radios = Array.from(form.querySelectorAll('input[name="external_account_id"]'));
    function syncBank() {
        radios.forEach((r) => r.closest('.bank-option').classList.toggle('selected', r.checked));
        const sel = radios.find((r) => r.checked);
        if (sel) sumBank.textContent = sel.dataset.name + ' •••• ' + sel.dataset.last4;
    }
    radios.forEach((r) => r.addEventListener('change', syncBank));
    syncBank();

    // Estimated arrival window: 1 to 3 business days from today
    function addBiz(d, n) {
        const x = new Date(d);
        while (n > 0) { x.setDate(x.getDate() + 1); const g = x.getDay(); if (g !== 0 && g !== 6) n--; }
        return x;
    }
    try {
        const f = (d) => d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
        const now = new Date();
        document.getElementById('etaToday').textContent = f(now);
        document.getElementById('etaRange').textContent = 'Typically ' + f(addBiz(now, 1)) + ' to ' + f(addBiz(now, 3));
    } catch (e) {}

    // Validate before sending, and never send twice
    let sent = false;
    form.addEventListener('submit', (e) => {
        if (sent) { e.preventDefault(); return; }
        pristine = false;
        update();
        if (!form.checkValidity() || field.classList.contains('is-error')) {
            e.preventDefault();
            amt.focus();
            if (!field.classList.contains('is-error')) form.reportValidity();
            return;
        }
        sent = true;
        submitBtn.classList.add('is-loading');
        submitBtn.setAttribute('aria-busy', 'true');
        submitBtn.querySelector('.btn-label').textContent = 'Processing…';
    });
    addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        sent = false;
        submitBtn.classList.remove('is-loading');
        submitBtn.removeAttribute('aria-busy');
        submitBtn.querySelector('.btn-label').textContent = 'Confirm Withdrawal';
    });

    update();
})();
</script>
@endpush