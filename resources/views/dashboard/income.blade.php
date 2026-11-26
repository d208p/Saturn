@extends('layouts.app')

@section('title', 'Income')

@push('styles')
<style>
    .inc { --line: rgba(255,255,255,.075); }
    .inc .tabs { border-bottom: 1px solid var(--line); gap: 28px; margin-bottom: 40px; }
    .inc .tab-btn { padding: 12px 0; font-size: .88rem; letter-spacing: .01em; }
    .inc .num { font-variant-numeric: tabular-nums; }
    .inc .eyebrow { font-size: .68rem; text-transform: uppercase; letter-spacing: .14em; color: var(--slate); font-weight: 600; }

    /* Hero */
    .inc-hero { position: relative; display: grid; grid-template-columns: 1.4fr 1fr; gap: 56px; padding: 8px 0 40px; border-bottom: 1px solid var(--line); overflow: hidden; }
    .inc-hero:after { content: ""; position: absolute; width: 230px; height: 230px; right: -120px; top: -160px; border: 1px solid rgba(198,161,91,.17); border-radius: 50%; box-shadow: 0 0 0 28px rgba(198,161,91,.025), 0 0 0 58px rgba(198,161,91,.018); pointer-events: none; }
    .inc-total { font-size: clamp(2.4rem, 6vw, 3.8rem); font-weight: 300; letter-spacing: -.04em; line-height: 1.05; margin: 10px 0 14px; text-shadow: 0 0 34px rgba(198,161,91,.13); }
    .inc-total .cents { font-size: .45em; color: var(--slate); font-weight: 400; }
    .inc-metrics { position: relative; z-index: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 28px 32px; align-content: center; }
    .inc-metric .v { font-size: 1.2rem; font-weight: 600; margin-top: 6px; }
    .inc-metric .sub { font-size: .76rem; color: var(--slate); margin-top: 2px; }

    /* Sections */
    .inc-section { padding-top: 36px; }
    .inc-section h2 { font-size: .95rem; font-weight: 700; margin: 0 0 4px; }
    .inc-section .lede { font-size: .82rem; color: var(--slate); margin-bottom: 24px; max-width: 60ch; }

    /* Monthly chart */
    .mplot { position: relative; height: 220px; border-bottom: 1px solid var(--line); }
    .mgrid { position: absolute; inset: 0; pointer-events: none; }
    .mgrid i { position: absolute; left: 0; right: 0; border-top: 1px solid rgba(255,255,255,.055); }
    .mchart { position: absolute; inset: 0; display: flex; align-items: stretch; gap: 10px; padding-top: 8px; }
    .mcol { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; position: relative; cursor: default; outline: none; }
    .mcol .mbar { width: 100%; max-width: 32px; min-height: 2px; background: rgba(198,161,91,.4); border-radius: 3px 3px 0 0; transition: background .15s, height 1.2s cubic-bezier(.2,.7,.2,1); }
    .mcol:hover .mbar, .mcol:focus-visible .mbar, .mcol.top .mbar { background: var(--gold); }
    .mcol.zero .mbar { background: var(--line); }
    .inc.js .mchart:not(.in) .mbar { height: 0 !important; }
    .mcol .mtip { position: absolute; bottom: calc(100% + 6px); left: 50%; transform: translateX(-50%); background: var(--midnight); border: 1px solid var(--gold-border); border-radius: 6px; padding: 6px 9px; font-size: .74rem; font-weight: 700; white-space: nowrap; display: none; z-index: 2; }
    .mcol:hover .mtip, .mcol:focus-visible .mtip { display: block; }
    .mlabels { display: flex; gap: 10px; margin-top: 10px; }
    .mlabels span { flex: 1; text-align: center; font-size: .7rem; color: var(--slate); }

    /* Upcoming list */
    .up-row { display: grid; grid-template-columns: minmax(0, 1.6fr) 150px 140px; gap: 20px; align-items: center; padding: 18px 0; border-top: 1px solid var(--line); transition: padding .2s, background .2s; }
    .up-list > .up-row:last-of-type { border-bottom: 1px solid var(--line); }
    .up-row:hover { padding-left: 8px; background: rgba(255,255,255,.018); }
    .up-row .name { font-weight: 700; font-size: .92rem; }
    .up-row .date { font-size: .84rem; color: var(--slate); }
    .up-row .amt { text-align: right; font-weight: 700; }

    /* Cash flow */
    .flow { display: grid; grid-template-columns: 160px 1fr 140px; gap: 20px; align-items: center; padding: 16px 0; border-top: 1px solid var(--line); font-size: .88rem; }
    .flow:last-of-type { border-bottom: 1px solid var(--line); }
    .flow .bar { height: 4px; background: var(--line); border-radius: 3px; overflow: hidden; }
    .flow .bar b { display: block; height: 100%; width: var(--w, 0%); border-radius: 3px; transition: width 1.2s cubic-bezier(.2,.7,.2,1); }
    .inc.js .flow-list:not(.in) .bar b { width: 0; }
    .flow .amt { text-align: right; font-weight: 700; }
    .flow.net { font-weight: 700; }

    .empty { text-align: center; padding: 48px 16px; color: var(--slate); font-size: .88rem; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
    .empty strong { display: block; color: var(--ivory); font-size: .95rem; margin-bottom: 6px; }
    .note { font-size: .76rem; color: var(--slate); margin-top: 20px; max-width: 70ch; }

    /* One gentle reveal */
    @keyframes reveal { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
    .inc [data-reveal] { animation: reveal .65s both; }
    .inc [data-reveal="2"] { animation-delay: .1s; }
    .inc [data-reveal="3"] { animation-delay: .2s; }

    @media (max-width: 980px) { .inc-hero { grid-template-columns: 1fr; gap: 32px; } }
    @media (max-width: 680px) {
        .inc .tabs { gap: 20px; }
        .inc-hero { padding-bottom: 30px; }
        .inc-metrics { gap: 22px 20px; }
        .mplot { height: 170px; }
        .mchart, .mlabels { gap: 5px; }
        .mlabels span { font-size: .6rem; }
        .up-row { grid-template-columns: 1fr auto; gap: 4px 12px; }
        .up-row .date { grid-column: 1; grid-row: 2; }
        .up-row .amt { grid-column: 2; grid-row: 1 / span 2; align-self: center; }
        .flow { grid-template-columns: 1fr auto; gap: 8px 12px; }
        .flow .bar { grid-column: 1 / -1; grid-row: 2; }
    }
    @media (prefers-reduced-motion: reduce) {
        .inc * { animation: none !important; transition: none !important; }
        .inc.js .mchart:not(.in) .mbar { height: auto !important; }
        .inc.js .flow-list:not(.in) .bar b { width: var(--w, 0%); }
    }
</style>
@endpush

@section('content')
@php
    $fmt = fn($n) => '€' . number_format($n, 2);
    $year = date('Y');

    $bars = collect($chartData);
    $maxBar = (float) $bars->max('value');
    $topIndex = $maxBar > 0 ? $bars->search(fn($b) => (float) $b['value'] === $maxBar) : null;
    $hasIncome = $maxBar > 0;

    $upcoming = collect($upcomingDistributions);
    $upcomingTotal = (float) $upcoming->sum('payout');

    $income = (float) $totalIncome;
    $fees = (float) $totalFees;
    $net = $income - $fees;
    $balance = (float) ($user->balance ?? 0);
    $flowMax = max($income, $fees, 0.01);

    [$whole, $cents] = explode('.', number_format($income, 2));
    [$bw, $bc] = explode('.', number_format($balance, 2));
@endphp

<div class="inc">
    <script>document.currentScript.parentNode.classList.add('js');</script>

    <div class="tabs" data-panels="#income-panels">
        <button class="tab-btn active" data-tab="distributions">Distributions</button>
        <button class="tab-btn" data-tab="cashflow">Cash Flow</button>
    </div>

    <div id="income-panels">

        {{-- ================= DISTRIBUTIONS ================= --}}
        <div class="tab-panel active" id="distributions">
            <section class="inc-hero" data-reveal>
                <div>
                    <div class="eyebrow">Total income · {{ $year }}</div>
                    <div class="inc-total num">€{{ $whole }}<span class="cents">.{{ $cents }}</span></div>
                    <div class="muted" style="font-size:.88rem;">Distributions received so far this year.</div>
                </div>
                <div class="inc-metrics">
                    <div class="inc-metric">
                        <div class="eyebrow">Average monthly</div>
                        <div class="v num" data-scramble>{{ $fmt($averageMonthlyIncome) }}</div>
                    </div>
                    <div class="inc-metric">
                        <div class="eyebrow">Upcoming</div>
                        <div class="v num" data-scramble>{{ $fmt($upcomingTotal) }}</div>
                        <div class="sub">{{ $upcoming->count() }} scheduled {{ Str::plural('payout', $upcoming->count()) }}</div>
                    </div>
                    @if($hasIncome)
                    <div class="inc-metric">
                        <div class="eyebrow">Best month</div>
                        <div class="v num" data-scramble>{{ $fmt($maxBar) }}</div>
                        <div class="sub">{{ $bars[$topIndex]['label'] }}</div>
                    </div>
                    @endif
                </div>
            </section>

            <section class="inc-section" data-reveal="2">
                <h2>Monthly income</h2>
                <div class="lede">Distributions received each month of {{ $year }}.</div>

                @if($hasIncome)
                    <div class="mplot">
                        <div class="mgrid" aria-hidden="true"><i style="bottom:75%"></i><i style="bottom:50%"></i><i style="bottom:25%"></i></div>
                        <div class="mchart" role="img" aria-label="Monthly income for {{ $year }}">
                            @foreach($bars as $i => $bar)
                                @php
                                    $v = (float) $bar['value'];
                                    $h = $maxBar > 0 ? round(($v / $maxBar) * 100, 1) : 0;
                                @endphp
                                <div class="mcol {{ $v <= 0 ? 'zero' : '' }} {{ $i === $topIndex ? 'top' : '' }}" tabindex="0" aria-label="{{ $bar['label'] }}: {{ $fmt($v) }}">
                                    <span class="mtip num">{{ $bar['label'] }} · {{ $fmt($v) }}</span>
                                    <div class="mbar" style="height: {{ $h }}%;"></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="mlabels">@foreach($bars as $bar)<span>{{ $bar['label'] }}</span>@endforeach</div>
                @else
                    <div class="empty"><strong>No income received yet in {{ $year }}</strong>Distributions will be charted here once your assets begin paying out.</div>
                @endif
            </section>

            <section class="inc-section" data-reveal="3">
                <h2>Upcoming distributions</h2>
                <div class="lede">Scheduled payouts. Amounts may change until the payment date.</div>

                <div class="up-list">
                    @forelse($upcoming as $dist)
                        <div class="up-row">
                            <div class="name">{{ $dist['asset_name'] }}</div>
                            <div class="date">{{ $dist['date'] }}</div>
                            <div class="amt num">{{ $fmt($dist['payout']) }}</div>
                        </div>
                    @empty
                        <div class="empty"><strong>No upcoming distributions</strong>When a payout is scheduled for one of your assets, it will appear here.</div>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- ================= CASH FLOW ================= --}}
        <div class="tab-panel" id="cashflow">
            <section class="inc-hero">
                <div>
                    <div class="eyebrow">Available balance</div>
                    <div class="inc-total num">€{{ $bw }}<span class="cents">.{{ $bc }}</span></div>
                    <div class="muted" style="font-size:.88rem;">Cash ready to invest or withdraw.</div>
                </div>
                <div class="inc-metrics">
                    <div class="inc-metric">
                        <div class="eyebrow">Income · {{ $year }}</div>
                        <div class="v num positive" data-scramble>+{{ $fmt($income) }}</div>
                    </div>
                    <div class="inc-metric">
                        <div class="eyebrow">Fees · {{ $year }}</div>
                        <div class="v num negative" data-scramble>−{{ $fmt($fees) }}</div>
                    </div>
                </div>
            </section>

            <section class="inc-section">
                <h2>Income versus fees</h2>
                <div class="lede">What you earned from distributions against what you paid in fees this year.</div>

                @if($income > 0 || $fees > 0)
                    <div class="flow-list">
                        <div class="flow">
                            <span>Income</span>
                            <span class="bar"><b style="--w: {{ round(($income / $flowMax) * 100, 1) }}%; background: var(--green);"></b></span>
                            <span class="amt num positive">+{{ $fmt($income) }}</span>
                        </div>
                        <div class="flow">
                            <span>Fees</span>
                            <span class="bar"><b style="--w: {{ round(($fees / $flowMax) * 100, 1) }}%; background: var(--red);"></b></span>
                            <span class="amt num negative">−{{ $fmt($fees) }}</span>
                        </div>
                        <div class="flow net">
                            <span>Net</span>
                            <span></span>
                            <span class="amt num {{ $net >= 0 ? 'positive' : 'negative' }}">{{ $net >= 0 ? '+' : '−' }}{{ $fmt(abs($net)) }}</span>
                        </div>
                    </div>
                    <div class="note">Net is income minus fees for {{ $year }}. It does not include deposits, withdrawals or changes in asset value.</div>
                @else
                    <div class="empty"><strong>No cash movements yet in {{ $year }}</strong>Income and fees will be compared here once there is activity.</div>
                @endif
            </section>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Digits settle left to right, the same touch the dashboard uses. Runs when the figure first becomes visible. */
    function scramble(el, n) {
        const target = el.textContent.trim();
        const slots = [...target].map((c, i) => /\d/.test(c) ? i : -1).filter(i => i >= 0);
        const start = performance.now() + n * 55, duration = 720;
        (function spin(now) {
            if (now < start) { requestAnimationFrame(spin); return; }
            const p = Math.min(1, (now - start) / duration), locked = Math.floor(p * slots.length), out = [...target];
            slots.forEach((pos, i) => { if (i >= locked) out[pos] = Math.floor(Math.random() * 10); });
            el.textContent = out.join('');
            if (p < 1) requestAnimationFrame(spin); else el.textContent = target;
        })(performance.now());
    }

    const watch = [...document.querySelectorAll('.mchart, .flow-list, [data-scramble]')];
    if (!('IntersectionObserver' in window) || reduced) {
        watch.forEach(el => el.classList.add('in'));
        return;
    }
    let n = 0;
    const io = new IntersectionObserver(entries => {
        entries.filter(e => e.isIntersecting).forEach(e => {
            io.unobserve(e.target);
            if (e.target.hasAttribute('data-scramble')) scramble(e.target, n++ % 4);
            else e.target.classList.add('in');
        });
    }, { threshold: 0.15 });
    watch.forEach(el => io.observe(el));
})();
</script>
@endpush