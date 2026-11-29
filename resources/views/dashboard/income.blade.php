@extends('layouts.app')

@section('title', 'Income')

@push('styles')
<style>
    .inc { --line: rgba(255,255,255,.07); --ease: cubic-bezier(.2,.75,.25,1); position: relative; isolation: isolate; }
    .inc::before { content: ""; position: absolute; z-index: -1; pointer-events: none; top: -200px; left: 50%; width: min(1100px, 120vw); height: 620px; transform: translateX(-50%);
        background: radial-gradient(ellipse at 50% 30%, rgba(198,161,91,.09), transparent 66%); }
    .inc .num { font-variant-numeric: tabular-nums; }
    .inc .eyebrow { font-size: .66rem; text-transform: uppercase; letter-spacing: .16em; color: var(--slate); font-weight: 600; }
    .inc [data-scramble] { font-variant-numeric: tabular-nums; }
    .inc.is-enhanced [data-scramble]:not(.sc) { opacity: 0; }

    /* Surfaces */
    .plate { border: 1px solid var(--line); border-radius: 18px; background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.012));
        box-shadow: inset 0 1px 0 rgba(255,255,255,.06), 0 40px 70px -40px rgba(0,0,0,.7); }

    /* Motion: all CSS, so each tab replays its entrance when it opens */
    @keyframes rise { from { opacity: 0; transform: translateY(14px); } }
    @keyframes growX { from { transform: scaleX(0); } }
    @keyframes growY { from { transform: scaleY(0); } }
    .inc [data-reveal] { animation: rise .85s var(--ease) both; animation-delay: calc(var(--i, 0) * 90ms); }

    /* Tabs */
    .inc .tabs { position: relative; display: flex; gap: 36px; margin-bottom: 44px; border-bottom: 1px solid var(--line); overflow-x: auto; }
    .inc .tab-btn { padding: 14px 0; font-size: .86rem; font-weight: 600; letter-spacing: .02em; color: var(--muted, #8E98AB); border-bottom-color: transparent; text-shadow: none; transition: color .25s; white-space: nowrap; }
    .inc .tab-btn:hover { color: var(--ivory); }
    .inc .tab-btn.active { color: var(--ivory); border-bottom-color: transparent; text-shadow: none; }
    .tab-ink { position: absolute; bottom: 0; left: 0; height: 2px; width: 0; border-radius: 2px; background: var(--gold); box-shadow: 0 0 16px rgba(198,161,91,.8);
        transition: transform .55s var(--ease), width .55s var(--ease); }

    /* Hero */
    .inc-hero { display: grid; grid-template-columns: 1.25fr 1fr; gap: 64px; align-items: center; padding-bottom: 48px; }
    .inc-total { display: flex; align-items: baseline; margin: 14px 0 20px; font-size: clamp(3rem, 8vw, 5.6rem); font-weight: 300; letter-spacing: -.045em; line-height: 1;
        background: linear-gradient(180deg, #fff 10%, #F1E7CC 55%, #C6A15B 135%); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .inc-total .cur { margin-right: .08em; font-size: .38em; font-weight: 400; letter-spacing: 0; align-self: flex-start; padding-top: .28em; color: var(--gold); -webkit-text-fill-color: var(--gold); }
    .inc-total .cents { font-size: .4em; font-weight: 400; letter-spacing: -.02em; -webkit-text-fill-color: var(--slate); }
    .inc-total .money-major, .inc-total .money-cents { display: inline-block; }
    .inc-hero p { margin: 0; font-size: .88rem; color: var(--muted, #8E98AB); }
    .inc-metrics { display: grid; grid-template-columns: 1fr 1fr; }
    .inc-metric { padding: 28px 30px; }
    .inc-metric:nth-child(even) { border-left: 1px solid var(--line); }
    .inc-metric:nth-child(n+3) { border-top: 1px solid var(--line); }
    .inc-metric .v { margin-top: 10px; font-size: 1.7rem; font-weight: 300; letter-spacing: -.03em; line-height: 1; white-space: nowrap; }
    .inc-metric .sub { margin-top: 10px; font-size: .74rem; color: var(--slate); }

    /* Sections */
    .inc-section { padding-top: 12px; }
    .inc-section + .inc-section { padding-top: 40px; }
    .card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 8px; }
    .inc-section h2 { margin: 0 0 6px; font-size: 1.1rem; font-weight: 700; letter-spacing: -.02em; }
    .inc-section .lede { max-width: 62ch; margin-bottom: 26px; font-size: .84rem; line-height: 1.6; color: var(--slate); }
    .pill { display: inline-flex; align-items: center; padding: 6px 14px; border: 1px solid var(--gold-border, rgba(198,161,91,.3)); border-radius: 100px; background: var(--gold-dim, rgba(198,161,91,.1)); color: var(--gold-bright, #EAD08F); font-size: .7rem; font-weight: 800; letter-spacing: .1em; }
    .note { max-width: 70ch; margin-top: 22px; font-size: .76rem; line-height: 1.6; color: var(--slate); }
    .empty { padding: 60px 16px; text-align: center; font-size: .88rem; color: var(--slate); }
    .empty strong { display: block; margin-bottom: 6px; font-size: 1rem; color: var(--ivory); }

    /* Monthly chart */
    .chart-plate { padding: 32px 36px 28px; }
    .mwrap { padding-left: 54px; }
    .mplot { position: relative; height: 270px; }
    .mgrid { position: absolute; inset: 0; pointer-events: none; }
    .mgrid i { position: absolute; left: 0; right: 0; border-top: 1px dashed rgba(255,255,255,.07); }
    .mgrid i:last-child { border-top: 1px solid rgba(255,255,255,.12); }
    .mgrid i span { position: absolute; left: -54px; top: -8px; width: 44px; text-align: right; font-size: .62rem; font-style: normal; letter-spacing: .05em; color: var(--slate); font-variant-numeric: tabular-nums; }
    .mavg { position: absolute; left: 0; right: 0; z-index: 1; border-top: 1px dashed var(--gold); opacity: .8; pointer-events: none; }
    .mavg span { position: absolute; right: 0; bottom: 6px; padding: 2px 9px; border: 1px solid var(--gold-border, rgba(198,161,91,.3)); border-radius: 100px; background: rgba(11,18,32,.85); color: var(--gold-bright, #EAD08F); font-size: .58rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
    .mchart { position: absolute; inset: 0; z-index: 2; display: flex; align-items: stretch; gap: 10px; }
    .mcol { position: relative; flex: 1; min-width: 0; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; outline: none; cursor: default; }
    .mcol .mbar { position: relative; width: 100%; max-width: 38px; min-height: 2px; border-radius: 6px 6px 0 0; border: 1px solid rgba(198,161,91,.25); border-bottom: 0;
        background: linear-gradient(180deg, rgba(198,161,91,.55), rgba(198,161,91,.1)); transform-origin: bottom;
        animation: growY 1.3s var(--ease) both; animation-delay: calc(var(--i, 0) * 55ms + .2s); transition: background .3s, box-shadow .3s; }
    .mcol:hover .mbar, .mcol:focus-visible .mbar { background: linear-gradient(180deg, #F3DFA6, var(--gold)); box-shadow: 0 0 28px rgba(198,161,91,.45); }
    .mcol.top .mbar { border-color: rgba(243,223,166,.6); background: linear-gradient(180deg, #F3DFA6, var(--gold) 60%, #8f6a30); box-shadow: 0 0 32px rgba(198,161,91,.4); }
    .mcol.zero .mbar { background: var(--line); border-color: transparent; box-shadow: none; }
    .mcol .mtip { position: absolute; bottom: calc(100% + 8px); left: 50%; z-index: 5; padding: 8px 12px; border: 1px solid var(--gold-border, rgba(198,161,91,.3)); border-radius: 10px; background: rgba(11,18,32,.92); backdrop-filter: blur(12px); box-shadow: 0 16px 40px rgba(0,0,0,.5);
        font-size: .76rem; font-weight: 700; white-space: nowrap; pointer-events: none; opacity: 0; transform: translateX(-50%) translateY(4px); transition: opacity .2s, transform .25s var(--ease); }
    .mtip small { display: block; margin-bottom: 2px; font-size: .6rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--slate); }
    .mcol:hover .mtip, .mcol:focus-visible .mtip { opacity: 1; transform: translateX(-50%); }
    .mlabels { display: flex; gap: 10px; margin-top: 16px; }
    .mlabels span { flex: 1; min-width: 0; text-align: center; font-size: .68rem; letter-spacing: .06em; color: var(--slate); }

    /* Upcoming */
    .table-plate { overflow: hidden; }
    .up-row { display: grid; grid-template-columns: minmax(0, 1.6fr) 170px 150px; gap: 20px; align-items: center; padding: 20px 26px; border-bottom: 1px solid var(--line); transition: background .2s, box-shadow .2s; }
    .up-row:hover { background: rgba(198,161,91,.05); box-shadow: inset 2px 0 0 var(--gold); }
    .up-asset { display: flex; align-items: center; gap: 16px; min-width: 0; }
    .mono { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 42px; height: 42px; border: 1px solid var(--gold-border, rgba(198,161,91,.3)); border-radius: 12px; font-size: 1.05rem; font-weight: 300; color: var(--gold-bright, #EAD08F);
        background: radial-gradient(circle at 28% 20%, rgba(198,161,91,.22), transparent 65%), rgba(255,255,255,.02); }
    .up-row .name { font-weight: 700; font-size: .94rem; letter-spacing: -.01em; }
    .up-row .date { font-size: .84rem; color: var(--muted, #8E98AB); }
    .up-row .amt { text-align: right; font-size: 1.08rem; font-weight: 600; letter-spacing: -.02em; color: var(--gold-bright, #EAD08F); }
    .up-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 18px 26px; background: rgba(255,255,255,.02); font-size: .8rem; color: var(--slate); }
    .up-foot strong { font-size: 1.1rem; font-weight: 300; letter-spacing: -.02em; color: var(--ivory); }

    /* Cash flow */
    .flow-plate { padding: 12px 36px 8px; }
    .flow { display: grid; grid-template-columns: 120px minmax(0, 1fr) 170px; gap: 28px; align-items: center; padding: 26px 0; border-bottom: 1px solid var(--line); }
    .flow .lbl { display: flex; align-items: center; gap: 12px; font-size: .88rem; font-weight: 700; }
    .flow .lbl i { width: 8px; height: 8px; border-radius: 50%; background: currentColor; box-shadow: 0 0 12px currentColor; }
    .flow .bar { position: relative; height: 4px; border-radius: 4px; background: rgba(255,255,255,.07); }
    .flow .bar b { position: relative; display: block; height: 100%; width: var(--w, 0%); border-radius: 4px; transform-origin: left; animation: growX 1.5s var(--ease) both; animation-delay: calc(var(--i, 0) * 120ms + .3s); }
    .flow .bar b::after { content: ""; position: absolute; right: -4px; top: 50%; width: 9px; height: 9px; border-radius: 50%; transform: translateY(-50%); background: #fff; }
    .flow .bar .in-b { background: linear-gradient(90deg, #1f6b43, var(--green)); box-shadow: 0 0 16px rgba(74,222,128,.35); }
    .flow .bar .in-b::after { box-shadow: 0 0 12px 3px rgba(74,222,128,.75); }
    .flow .bar .out-b { background: linear-gradient(90deg, #7a2f2f, var(--red)); box-shadow: 0 0 16px rgba(248,113,113,.3); }
    .flow .bar .out-b::after { box-shadow: 0 0 12px 3px rgba(248,113,113,.75); }
    .flow .amt { text-align: right; font-size: 1.1rem; font-weight: 300; letter-spacing: -.02em; }
    .flow.net { grid-template-columns: 1fr auto; padding: 30px 0 26px; border-bottom: 0; }
    .flow.net .v { margin-top: 10px; font-size: clamp(1.9rem, 4vw, 2.7rem); font-weight: 300; letter-spacing: -.04em; line-height: 1; }

    @media (max-width: 1100px) { .inc-hero { grid-template-columns: 1fr; gap: 40px; } }
    @media (max-width: 760px) {
        .inc .tabs { gap: 24px; }
        .inc-metric { padding: 22px 20px; }
        .inc-metric .v { white-space: normal; font-size: 1.45rem; }
        .chart-plate { padding: 22px 16px 20px; }
        .mwrap { padding-left: 40px; }
        .mgrid i span { left: -40px; width: 32px; font-size: .56rem; }
        .mplot { height: 210px; }
        .mchart, .mlabels { gap: 4px; }
        .mlabels span { font-size: .56rem; letter-spacing: 0; }
        .up-row { grid-template-columns: 1fr auto; gap: 4px 14px; padding: 18px 20px; }
        .up-row .date { grid-column: 1; grid-row: 2; padding-left: 58px; }
        .up-row .amt { grid-column: 2; grid-row: 1 / span 2; align-self: center; }
        .up-foot { padding: 16px 20px; }
        .flow-plate { padding: 8px 20px; }
        .flow { grid-template-columns: 1fr auto; gap: 14px 12px; padding: 22px 0; }
        .flow .bar { grid-column: 1 / -1; grid-row: 2; }
    }
    @media (prefers-reduced-motion: reduce) {
        .inc *, .inc *::before, .inc *::after { animation: none !important; transition: none !important; }
    }
</style>
@endpush

@section('content')
@php
    $fmt = fn($n) => '€' . number_format($n, 2);
    $short = function ($n) {
        if ($n >= 1000000) return '€' . round($n / 1000000, 1) . 'M';
        if ($n >= 1000) return '€' . round($n / 1000, 1) . 'k';
        return '€' . round($n);
    };
    $year = date('Y');

    $bars = collect($chartData);
    $maxBar = (float) $bars->max('value');
    $topIndex = $maxBar > 0 ? $bars->search(fn($b) => (float) $b['value'] === $maxBar) : null;
    $hasIncome = $maxBar > 0;
    $activeMonths = $bars->filter(fn($b) => (float) $b['value'] > 0)->count();
    $avgMonthly = (float) $averageMonthlyIncome;
    $avgPos = ($hasIncome && $avgMonthly > 0) ? min(100, round(($avgMonthly / $maxBar) * 100, 1)) : null;

    $upcoming = collect($upcomingDistributions);
    $upcomingTotal = (float) $upcoming->sum('payout');

    $income = (float) $totalIncome;
    $fees = (float) $totalFees;
    $net = $income - $fees;
    $balance = (float) ($user->balance ?? 0);
    $flowMax = max($income, $fees, 0.01);
    $feeRatio = $income > 0 ? number_format(($fees / $income) * 100, 1) . '%' : '—';

    [$whole, $cents] = explode('.', number_format($income, 2));
    [$bw, $bc] = explode('.', number_format($balance, 2));
@endphp

<div class="inc">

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
                    <div class="inc-total num" aria-label="€{{ $whole }}.{{ $cents }}">
                        <span class="cur">€</span><span class="money-major" data-scramble>{{ $whole }}</span><span class="cents">.<span class="money-cents" data-scramble>{{ $cents }}</span></span>
                    </div>
                    <p>Distributions received so far this year.</p>
                </div>
                <div class="plate inc-metrics">
                    <div class="inc-metric">
                        <div class="eyebrow">Average monthly</div>
                        <div class="v num" data-scramble>{{ $fmt($avgMonthly) }}</div>
                        <div class="sub">across {{ $year }}</div>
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
                    <div class="inc-metric">
                        <div class="eyebrow">Paying months</div>
                        <div class="v num" data-scramble>{{ $activeMonths }}</div>
                        <div class="sub">of {{ $bars->count() }} {{ Str::plural('month', $bars->count()) }}</div>
                    </div>
                    @endif
                </div>
            </section>

            <section class="inc-section" data-reveal style="--i:2">
                <div class="card-head">
                    <div>
                        <h2>Monthly income</h2>
                        <div class="lede">Distributions received each month of {{ $year }}.</div>
                    </div>
                    @if($hasIncome)<span class="pill">{{ $year }}</span>@endif
                </div>

                @if($hasIncome)
                    <div class="plate chart-plate">
                        <div class="mwrap">
                            <div class="mplot">
                                <div class="mgrid" aria-hidden="true">
                                    <i style="bottom:100%"><span>{{ $short($maxBar) }}</span></i>
                                    <i style="bottom:75%"><span>{{ $short($maxBar * .75) }}</span></i>
                                    <i style="bottom:50%"><span>{{ $short($maxBar * .5) }}</span></i>
                                    <i style="bottom:25%"><span>{{ $short($maxBar * .25) }}</span></i>
                                    <i style="bottom:0"><span>€0</span></i>
                                </div>
                                @if($avgPos !== null)<div class="mavg" style="bottom: {{ $avgPos }}%;" aria-hidden="true"><span>Avg</span></div>@endif
                                <div class="mchart" role="img" aria-label="Monthly income for {{ $year }}">
                                    @foreach($bars as $i => $bar)
                                        @php
                                            $v = (float) $bar['value'];
                                            $h = round(($v / $maxBar) * 100, 1);
                                        @endphp
                                        <div class="mcol {{ $v <= 0 ? 'zero' : '' }} {{ $i === $topIndex ? 'top' : '' }}" tabindex="0" aria-label="{{ $bar['label'] }}: {{ $fmt($v) }}">
                                            <span class="mtip num"><small>{{ $bar['label'] }}</small>{{ $fmt($v) }}</span>
                                            <div class="mbar" style="height: {{ $h }}%; --i: {{ $i }};"></div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="mlabels">@foreach($bars as $bar)<span>{{ $bar['label'] }}</span>@endforeach</div>
                        </div>
                    </div>
                @else
                    <div class="plate empty"><strong>No income received yet in {{ $year }}</strong>Distributions will be charted here once your assets begin paying out.</div>
                @endif
            </section>

            <section class="inc-section" data-reveal style="--i:3">
                <div class="card-head">
                    <div>
                        <h2>Upcoming distributions</h2>
                        <div class="lede">Scheduled payouts. Amounts may change until the payment date.</div>
                    </div>
                </div>

                @if($upcoming->isNotEmpty())
                    <div class="plate table-plate">
                        @foreach($upcoming as $dist)
                            <div class="up-row" data-reveal style="--i: {{ $loop->index + 4 }};">
                                <div class="up-asset">
                                    <span class="mono" aria-hidden="true">{{ Str::upper(Str::substr($dist['asset_name'] ?? '?', 0, 1)) }}</span>
                                    <div class="name">{{ $dist['asset_name'] }}</div>
                                </div>
                                <div class="date">{{ $dist['date'] }}</div>
                                <div class="amt num" data-scramble>{{ $fmt($dist['payout']) }}</div>
                            </div>
                        @endforeach
                        @if($upcoming->count() > 1)
                            <div class="up-foot"><span>Total scheduled</span><strong class="num" data-scramble>{{ $fmt($upcomingTotal) }}</strong></div>
                        @endif
                    </div>
                @else
                    <div class="plate empty"><strong>No upcoming distributions</strong>When a payout is scheduled for one of your assets, it will appear here.</div>
                @endif
            </section>
        </div>

        {{-- ================= CASH FLOW ================= --}}
        <div class="tab-panel" id="cashflow">
            <section class="inc-hero" data-reveal>
                <div>
                    <div class="eyebrow">Available balance</div>
                    <div class="inc-total num" aria-label="€{{ $bw }}.{{ $bc }}">
                        <span class="cur">€</span><span class="money-major" data-scramble>{{ $bw }}</span><span class="cents">.<span class="money-cents" data-scramble>{{ $bc }}</span></span>
                    </div>
                    <p>Cash ready to invest or withdraw.</p>
                </div>
                <div class="plate inc-metrics">
                    <div class="inc-metric">
                        <div class="eyebrow">Income · {{ $year }}</div>
                        <div class="v num positive" data-scramble>+{{ $fmt($income) }}</div>
                    </div>
                    <div class="inc-metric">
                        <div class="eyebrow">Fees · {{ $year }}</div>
                        <div class="v num negative" data-scramble>−{{ $fmt($fees) }}</div>
                    </div>
                    <div class="inc-metric">
                        <div class="eyebrow">Net · {{ $year }}</div>
                        <div class="v num {{ $net >= 0 ? 'positive' : 'negative' }}" data-scramble>{{ $net >= 0 ? '+' : '−' }}{{ $fmt(abs($net)) }}</div>
                    </div>
                    <div class="inc-metric">
                        <div class="eyebrow">Fees to income</div>
                        <div class="v num" data-scramble>{{ $feeRatio }}</div>
                    </div>
                </div>
            </section>

            <section class="inc-section" data-reveal style="--i:2">
                <div class="card-head">
                    <div>
                        <h2>Income versus fees</h2>
                        <div class="lede">What you earned from distributions against what you paid in fees this year.</div>
                    </div>
                    @if($income > 0 || $fees > 0)<span class="pill">{{ $year }}</span>@endif
                </div>

                @if($income > 0 || $fees > 0)
                    <div class="plate flow-plate">
                        <div class="flow">
                            <span class="lbl positive"><i></i><span style="color:var(--ivory)">Income</span></span>
                            <span class="bar"><b class="in-b" style="--w: {{ round(($income / $flowMax) * 100, 1) }}%; --i:0;"></b></span>
                            <span class="amt num positive" data-scramble>+{{ $fmt($income) }}</span>
                        </div>
                        <div class="flow">
                            <span class="lbl negative"><i></i><span style="color:var(--ivory)">Fees</span></span>
                            <span class="bar"><b class="out-b" style="--w: {{ round(($fees / $flowMax) * 100, 1) }}%; --i:1;"></b></span>
                            <span class="amt num negative" data-scramble>−{{ $fmt($fees) }}</span>
                        </div>
                        <div class="flow net">
                            <div>
                                <div class="eyebrow">Net</div>
                                <div class="v num {{ $net >= 0 ? 'positive' : 'negative' }}" data-scramble>{{ $net >= 0 ? '+' : '−' }}{{ $fmt(abs($net)) }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="note">Net is income minus fees for {{ $year }}. It does not include deposits, withdrawals or changes in asset value.</div>
                @else
                    <div class="plate empty"><strong>No cash movements yet in {{ $year }}</strong>Income and fees will be compared here once there is activity.</div>
                @endif
            </section>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const $ = (s, r) => (r || document).querySelector(s);
    const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const root = $('.inc');
    if (!root) return;

    /* ---------- Odometer reveal: digits roll, then lock in from the right ---------- */
    function scrambleText(node, finalText, duration = 1120) {
        const finalValue = String(finalText);
        node.setAttribute('aria-label', finalValue);
        node.classList.add('sc');
        if (reducedMotion || !/\d/.test(finalValue)) { node.textContent = finalValue; return; }

        const positions = [];
        Array.from(finalValue).forEach((ch, i) => { if (/\d/.test(ch)) positions.push(i); });
        const startedAt = performance.now(), totalDigits = positions.length;

        function tick(now) {
            const elapsed = now - startedAt, frame = Array.from(finalValue);
            positions.forEach((pos, idx) => {
                const fromRight = totalDigits - idx - 1;
                if (elapsed < duration - fromRight * 42) frame[pos] = String(Math.floor(Math.random() * 10));
            });
            node.textContent = frame.join('');
            if (elapsed < duration) requestAnimationFrame(tick); else node.textContent = finalValue;
        }
        requestAnimationFrame(tick);
    }

    root.classList.add('is-enhanced');
    // Each figure rolls the first time it is actually on screen, so figures in the other tab play when it opens.
    const targets = $$('[data-scramble]', root);
    targets.forEach(n => n.dataset.final = n.textContent.trim());
    if (!('IntersectionObserver' in window)) {
        targets.forEach(n => scrambleText(n, n.dataset.final));
    } else {
        const io = new IntersectionObserver((entries) => {
            let k = 0;
            entries.filter(e => e.isIntersecting).forEach(e => {
                io.unobserve(e.target);
                const node = e.target;
                window.setTimeout(() => scrambleText(node, node.dataset.final), Math.min(k++ * 32, 420));
            });
        }, { threshold: 0.01 });
        targets.forEach(n => io.observe(n));
    }

    /* ---------- Tabs: a gold line glides under the active tab ---------- */
    const tabs = $('.inc .tabs');
    if (tabs) {
        const ink = document.createElement('span'); ink.className = 'tab-ink'; tabs.appendChild(ink);
        let first = true;
        function place() {
            const a = $('.tab-btn.active', tabs); if (!a) return;
            if (first) ink.style.transition = 'none';
            ink.style.width = a.offsetWidth + 'px';
            ink.style.transform = 'translateX(' + a.offsetLeft + 'px)';
            if (first) { void ink.offsetWidth; ink.style.transition = ''; first = false; }
        }
        $$('.tab-btn', tabs).forEach(b => new MutationObserver(place).observe(b, { attributes: true, attributeFilter: ['class'] }));
        window.addEventListener('resize', place);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(place);
        place();
    }
})();
</script>
@endpush