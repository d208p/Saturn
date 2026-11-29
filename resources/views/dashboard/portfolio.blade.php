@extends('layouts.app')

@section('title', 'Portfolio')

@php
    $holdings = $user->holdings ?? collect();
    $availableCash = (float) ($user->balance ?? 0);

    // Normalised rows used by the Holdings and Allocation tabs.
    $rows = $holdings->map(function ($h) {
        $a = $h->asset;
        $price = (float) ($a->share_price ?? 0);
        $value = $h->shares_owned * $price;
        // Cost basis: only shown when the data exists. Hardcoded field names — adjust to the real schema.
        $avg = $h->average_price ?? $h->purchase_price ?? null;
        $cost = $avg !== null ? $h->shares_owned * (float) $avg : null;
        return [
            'id'       => $a->id ?? null,
            'title'    => $a->title ?? 'Unknown asset',
            'category' => $a->category ?? 'Other',
            'country'  => $a->country ?? 'Unspecified', // Hardcoded fallback: asset country field name may differ
            'shares'   => (float) $h->shares_owned,
            'value'    => $value,
            'cost'     => $cost,
            'gain'     => $cost !== null ? $value - $cost : null,
            'gainPct'  => ($cost !== null && $cost > 0) ? (($value - $cost) / $cost) * 100 : null,
        ];
    })->values();

    $holdingsValue = (float) $rows->sum('value');
    $portfolioValue = $holdingsValue + $availableCash;
    $rows = $rows->map(function ($r) use ($holdingsValue) {
        $r['weight'] = $holdingsValue > 0 ? ($r['value'] / $holdingsValue) * 100 : 0;
        return $r;
    });

    $categories = $rows->pluck('category')->unique()->sort()->values();
    $countries  = $rows->pluck('country')->unique()->sort()->values();
    $byCategory = $rows->groupBy('category')->map(fn($g) => $g->sum('value'))->sortDesc();

    // Total unrealised gain, only if every position has a cost basis.
    $allHaveCost = $rows->count() > 0 && $rows->every(fn($r) => $r['cost'] !== null);
    $totalGain = $allHaveCost ? $rows->sum('gain') : null;
    $totalCost = $allHaveCost ? $rows->sum('cost') : null;
    $totalGainPct = ($allHaveCost && $totalCost > 0) ? ($totalGain / $totalCost) * 100 : null;

    // Real history must be provided by the controller as [['date' => 'Y-m-d', 'value' => float], ...].
    // Hardcoded: no historical snapshots source exists in this view, so the chart shows an empty state until supplied.
    $history = collect($performanceHistory ?? [])->map(fn($p) => ['d' => $p['date'], 'v' => (float) $p['value']])->values();
    // Optional benchmark in the same shape (e.g. $benchmarkHistory). Hardcoded: omitted when absent.
    $benchmark = collect($benchmarkHistory ?? [])->map(fn($p) => ['d' => $p['date'], 'v' => (float) $p['value']])->values();

    $fmt = fn($n) => '€' . number_format($n, 2);

    // Tonal gold palette shared by the composition strip and the donuts.
    $pal = ['#F3DFA6', '#C6A15B', '#A07F44', '#7C6237', '#5A4829', '#3F3322'];

    // Hero composition strip: asset classes plus cash, as a share of total portfolio value.
    $comp = $byCategory->map(fn($v, $k) => ['n' => $k, 'v' => (float) $v])->values()
        ->map(fn($x, $i) => $x + ['c' => $pal[$i % count($pal)]]);
    if ($availableCash > 0) { $comp->push(['n' => 'Cash', 'v' => $availableCash, 'c' => 'rgba(142,152,171,.5)']); }

    // Donut arcs for the Allocation tab (r = 84, circumference ≈ 527.8).
    $arcs = function ($items) use ($pal) {
        $C = 2 * M_PI * 84; $cum = 0; $out = [];
        foreach ($items as $i => $it) {
            $len = max(0, $it['pct'] / 100 * $C);
            $out[] = $it + ['c' => $pal[$i % count($pal)], 'len' => max(0, $len - 3), 'off' => -$cum];
            $cum += $len;
        }
        return collect($out);
    };
    $classItems = $arcs($byCategory->map(fn($v, $k) => ['name' => $k, 'pct' => $holdingsValue > 0 ? $v / $holdingsValue * 100 : 0, 'val' => $v])->values());
    $geoItems   = $arcs(collect($geographicAllocation)->map(fn($g) => ['name' => $g['country'], 'pct' => (float) $g['percentage'], 'val' => $holdingsValue * $g['percentage'] / 100])->values());
@endphp

@push('styles')
<style>
    .pf { --line: rgba(255,255,255,.07); --ease: cubic-bezier(.2,.75,.25,1); position: relative; isolation: isolate; }
    .pf::before { content: ""; position: absolute; z-index: -1; pointer-events: none; top: -200px; left: 50%; width: min(1100px, 120vw); height: 620px; transform: translateX(-50%);
        background: radial-gradient(ellipse at 50% 30%, rgba(198,161,91,.09), transparent 66%); }
    .pf .num { font-variant-numeric: tabular-nums; }
    .pf .eyebrow { font-size: .66rem; text-transform: uppercase; letter-spacing: .16em; color: var(--slate); font-weight: 600; }
    .pf [data-scramble] { font-variant-numeric: tabular-nums; }
    .pf.is-enhanced [data-scramble]:not(.sc) { opacity: 0; }

    /* Surfaces */
    .plate { border: 1px solid var(--line); border-radius: 18px; background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.012));
        box-shadow: inset 0 1px 0 rgba(255,255,255,.06), 0 40px 70px -40px rgba(0,0,0,.7); }

    /* Motion: all CSS, so every tab replays its entrance when it opens */
    @keyframes rise { from { opacity: 0; transform: translateY(14px); } }
    @keyframes grow { from { transform: scaleX(0); } }
    @keyframes dIn { from { stroke-dasharray: 0 528; } }
    @keyframes draw { to { stroke-dashoffset: 0; } }
    @keyframes ping { to { transform: translate(-50%,-50%) scale(3.2); opacity: 0; } }
    .pf [data-reveal] { animation: rise .85s var(--ease) both; animation-delay: calc(var(--i, 0) * 90ms); }
    .pf .bar b, .pf .comp i, .pf .meter i.on { transform-origin: left; animation: grow 1.2s var(--ease) both; animation-delay: calc(var(--i, 0) * 45ms + .25s); }

    /* Tabs */
    .pf .tabs { position: relative; display: flex; gap: 36px; margin-bottom: 44px; border-bottom: 1px solid var(--line); overflow-x: auto; }
    .pf .tab-btn { padding: 14px 0; font-size: .86rem; font-weight: 600; letter-spacing: .02em; color: var(--muted, #8E98AB); border-bottom-color: transparent; text-shadow: none; transition: color .25s; white-space: nowrap; }
    .pf .tab-btn:hover { color: var(--ivory); }
    .pf .tab-btn.active { color: var(--ivory); border-bottom-color: transparent; text-shadow: none; }
    .tab-ink { position: absolute; bottom: 0; left: 0; height: 2px; width: 0; border-radius: 2px; background: var(--gold); box-shadow: 0 0 16px rgba(198,161,91,.8);
        transition: transform .55s var(--ease), width .55s var(--ease); }

    /* Hero */
    .pf-hero { display: grid; grid-template-columns: 1.25fr 1fr; gap: 64px; align-items: center; padding-bottom: 48px; }
    .pf-total { display: flex; align-items: baseline; margin: 14px 0 20px; font-size: clamp(3rem, 8vw, 5.6rem); font-weight: 300; letter-spacing: -.045em; line-height: 1;
        background: linear-gradient(180deg, #fff 10%, #F1E7CC 55%, #C6A15B 135%); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .pf-total .cur { margin-right: .08em; font-size: .38em; font-weight: 400; letter-spacing: 0; align-self: flex-start; padding-top: .28em; color: var(--gold); -webkit-text-fill-color: var(--gold); }
    .pf-total .cents { font-size: .4em; font-weight: 400; letter-spacing: -.02em; -webkit-text-fill-color: var(--slate); }
    .pf-total .money-major, .pf-total .money-cents { display: inline-block; }
    .pf-delta { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; font-size: .9rem; }
    .pf-delta .chip { display: inline-flex; align-items: center; gap: 8px; padding: 7px 14px; border: 1px solid var(--line); border-radius: 100px; background: rgba(255,255,255,.03); font-weight: 700; }
    .pf-delta .muted { font-weight: 500; font-size: .84rem; }
    .comp { display: flex; gap: 3px; height: 6px; margin: 34px 0 14px; max-width: 520px; }
    .comp i { display: block; height: 100%; min-width: 3px; border-radius: 3px; }
    .comp-legend { display: flex; flex-wrap: wrap; gap: 8px 22px; max-width: 520px; font-size: .74rem; color: var(--slate); }
    .comp-legend span { display: inline-flex; align-items: center; gap: 8px; }
    .comp-legend u { width: 7px; height: 7px; border-radius: 50%; }
    .comp-legend b { color: var(--ivory); font-weight: 600; }

    .pf-metrics { display: grid; grid-template-columns: 1fr 1fr; }
    .pf-metric { padding: 28px 30px; }
    .pf-metric:nth-child(even) { border-left: 1px solid var(--line); }
    .pf-metric:nth-child(n+3) { border-top: 1px solid var(--line); }
    .pf-metric .v { margin-top: 10px; font-size: 1.7rem; font-weight: 300; letter-spacing: -.03em; line-height: 1; }
    .pf-metric .sub { margin-top: 10px; font-size: .74rem; color: var(--slate); }

    .pf-section { padding-top: 12px; }
    .pf-section h2 { margin: 0 0 6px; font-size: 1.1rem; font-weight: 700; letter-spacing: -.02em; }
    .pf-section .lede { margin-bottom: 4px; max-width: 62ch; font-size: .84rem; line-height: 1.6; color: var(--slate); }
    .note { margin-top: 22px; max-width: 70ch; font-size: .76rem; line-height: 1.6; color: var(--slate); }

    /* Risk */
    .risk { padding: 36px 40px 28px; }
    .risk-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
    .meter { display: flex; gap: 5px; margin: 26px 0 30px; max-width: 420px; }
    .meter i { flex: 1; height: 5px; border-radius: 3px; background: var(--line); }
    .meter i.on { background: linear-gradient(90deg, #A07F44, var(--gold)); box-shadow: 0 0 12px rgba(198,161,91,.35); }
    .assess { display: grid; grid-template-columns: 210px 150px 1fr; gap: 20px; align-items: baseline; padding: 18px 0; border-top: 1px solid var(--line); transition: padding .25s var(--ease), background .25s; }
    .assess:hover { padding-left: 10px; background: rgba(255,255,255,.015); }
    .assess .name { font-weight: 600; font-size: .88rem; }
    .assess .val { font-weight: 700; font-size: .88rem; }
    .assess .why { font-size: .82rem; color: var(--slate); line-height: 1.55; }

    /* Holdings */
    .toolbar { display: grid; grid-template-columns: 1.4fr repeat(5, 1fr); gap: 18px; align-items: end; padding: 22px 26px; }
    .field label { display: block; margin-bottom: 8px; font-size: .62rem; text-transform: uppercase; letter-spacing: .14em; color: var(--slate); font-weight: 700; }
    .field input, .field select { width: 100%; padding: 9px 2px; border: 0; border-bottom: 1px solid rgba(255,255,255,.12); border-radius: 0; background: transparent; color: var(--ivory); font-family: inherit; font-size: .86rem; outline: none; transition: border-color .25s; }
    .field select option { background: var(--midnight); color: var(--ivory); }
    .field input:focus, .field select:focus { border-bottom-color: var(--gold); }
    .link-btn { padding: 8px 4px; border: 0; background: none; color: var(--gold); font-family: inherit; font-size: .8rem; font-weight: 700; cursor: pointer; white-space: nowrap; transition: color .2s; }
    .link-btn:hover:not(:disabled) { color: var(--gold-bright, #EAD08F); }
    .link-btn:disabled { color: var(--slate); opacity: .45; cursor: default; }
    .count-row { display: flex; justify-content: space-between; align-items: center; margin: 18px 4px 12px; }
    .result-count { font-size: .76rem; letter-spacing: .06em; color: var(--slate); }

    .table-plate { overflow: hidden; }
    .hold-table { width: 100%; border-collapse: collapse; }
    .hold-table th { padding: 16px 20px; border-bottom: 1px solid var(--line); background: rgba(255,255,255,.02); font-size: .62rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--slate); text-align: left; }
    .hold-table th.r, .hold-table td.r { text-align: right; }
    .hold-table td { padding: 20px; border-bottom: 1px solid var(--line); vertical-align: middle; transition: background .2s, box-shadow .2s; }
    .hold-table tbody tr:last-child td { border-bottom: 0; }
    .hold-table tbody tr { cursor: pointer; }
    .hold-table tbody tr:hover td { background: rgba(198,161,91,.05); }
    .hold-table tbody tr:hover td:first-child { box-shadow: inset 2px 0 0 var(--gold); }
    .hold-table tbody tr:focus-visible { outline: 1px solid var(--gold-border); outline-offset: -1px; }
    .asset-cell { display: flex; align-items: center; gap: 16px; }
    .mono { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 42px; height: 42px; border: 1px solid var(--gold-border, rgba(198,161,91,.3)); border-radius: 12px; font-size: 1.05rem; font-weight: 300; color: var(--gold-bright, #EAD08F);
        background: radial-gradient(circle at 28% 20%, rgba(198,161,91,.22), transparent 65%), rgba(255,255,255,.02); }
    .asset-name { font-weight: 700; font-size: .92rem; letter-spacing: -.01em; }
    .asset-meta { margin-top: 3px; font-size: .74rem; color: var(--slate); }
    .weight { display: flex; align-items: center; gap: 12px; justify-content: flex-end; }
    .bar { height: 3px; border-radius: 3px; background: var(--line); overflow: hidden; }
    .weight .bar { width: 64px; }
    .bar b { display: block; height: 100%; border-radius: 3px; background: linear-gradient(90deg, #A07F44, var(--gold)); }
    .empty { padding: 60px 16px; text-align: center; font-size: .88rem; color: var(--slate); }
    .empty strong { display: block; margin-bottom: 6px; font-size: 1rem; color: var(--ivory); }

    /* Allocation */
    .seg { display: inline-flex; gap: 2px; padding: 4px; margin-bottom: 30px; border: 1px solid var(--line); border-radius: 100px; background: rgba(255,255,255,.025); }
    .seg button { padding: 9px 20px; border: 0; border-radius: 100px; background: none; color: var(--muted, #8E98AB); font-family: inherit; font-size: .8rem; font-weight: 700; cursor: pointer; transition: color .25s, background .25s; }
    .seg button:hover { color: var(--ivory); }
    .seg button.active { background: var(--gold-dim, rgba(198,161,91,.12)); color: var(--gold-bright, #EAD08F); box-shadow: inset 0 0 0 1px var(--gold-border, rgba(198,161,91,.3)); }
    .alloc-view { display: none; }
    .alloc-view.active { display: grid; grid-template-columns: 340px 1fr; gap: 64px; align-items: center; }
    .donut { position: relative; width: 100%; max-width: 340px; aspect-ratio: 1; margin: 0 auto; }
    .donut svg { width: 100%; height: 100%; transform: rotate(-90deg); }
    .donut circle { fill: none; stroke-width: 12; stroke-linecap: butt; }
    .donut .track { stroke: rgba(255,255,255,.05); }
    .donut .arc { animation: dIn 1.6s var(--ease) both; animation-delay: calc(var(--i, 0) * 110ms + .1s); }
    .donut .mid { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; text-align: center; }
    .donut .mid .v { font-size: 1.7rem; font-weight: 300; letter-spacing: -.03em; }
    .alloc { display: grid; grid-template-columns: 14px 170px 1fr 64px 120px; gap: 18px; align-items: center; padding: 18px 0; border-bottom: 1px solid var(--line); font-size: .88rem; transition: padding .25s var(--ease), background .25s; }
    .alloc:first-child { border-top: 1px solid var(--line); }
    .alloc:hover { padding-left: 8px; background: rgba(255,255,255,.015); }
    .alloc .dot { width: 8px; height: 8px; border-radius: 50%; }
    .alloc .name { font-weight: 600; }
    .alloc .bar { height: 4px; }
    .alloc .bar b { background: var(--c); }
    .alloc .pct { text-align: right; font-weight: 700; }
    .alloc .amt { text-align: right; color: var(--slate); }

    /* Performance */
    .perf-head { display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap; margin-bottom: 26px; }
    .range { display: inline-flex; gap: 2px; padding: 4px; border: 1px solid var(--line); border-radius: 100px; background: rgba(255,255,255,.025); }
    .range button { padding: 8px 16px; border: 0; border-radius: 100px; background: none; color: var(--muted, #8E98AB); font-family: inherit; font-size: .76rem; font-weight: 700; cursor: pointer; transition: color .25s, background .25s; }
    .range button:hover { color: var(--ivory); }
    .range button.active { background: var(--gold-dim, rgba(198,161,91,.12)); color: var(--gold-bright, #EAD08F); box-shadow: inset 0 0 0 1px var(--gold-border, rgba(198,161,91,.3)); }
    .perf-stats { display: grid; grid-template-columns: repeat(4, 1fr); margin-bottom: 22px; }
    .perf-stats > div { padding: 26px 30px; }
    .perf-stats > div + div { border-left: 1px solid var(--line); }
    .perf-stats .v { margin-top: 10px; font-size: 1.55rem; font-weight: 300; letter-spacing: -.03em; line-height: 1; }
    .chart-plate { padding: 30px 34px 26px; }
    .chart-wrap { position: relative; height: 320px; margin-right: 8px; }
    .yg { position: absolute; inset: 0; pointer-events: none; }
    .yg i { position: absolute; left: 0; right: 0; border-top: 1px dashed rgba(255,255,255,.07); }
    .yg i span { position: absolute; left: 0; top: -17px; font-size: .62rem; font-style: normal; letter-spacing: .06em; color: var(--slate); font-variant-numeric: tabular-nums; }
    #perfChart { position: absolute; inset: 0; width: 100%; height: 100%; display: block; overflow: visible; }
    #perfChart .chart-line { stroke-dasharray: 100; stroke-dashoffset: 100; animation: draw 1.6s var(--ease) forwards; filter: drop-shadow(0 0 6px rgba(198,161,91,.4)); }
    #perfChart .chart-area { animation: rise 1.2s ease .3s both; }
    .hl { position: absolute; top: 0; bottom: 0; width: 0; border-left: 1px dashed rgba(245,242,234,.3); display: none; pointer-events: none; }
    .pt { position: absolute; width: 9px; height: 9px; border-radius: 50%; transform: translate(-50%,-50%); background: #fff3cf; box-shadow: 0 0 16px 3px rgba(234,208,143,.8); pointer-events: none; }
    .pt::after { content: ""; position: absolute; inset: 0; border-radius: 50%; background: #fff3cf; animation: ping 2.6s ease-out infinite; }
    .pt.hov { display: none; width: 11px; height: 11px; border: 2px solid var(--midnight); }
    .pt.hov::after { display: none; }
    .tip { position: absolute; top: 0; z-index: 3; display: none; padding: 9px 13px; border: 1px solid var(--gold-border, rgba(198,161,91,.3)); border-radius: 10px; background: rgba(11,18,32,.92); backdrop-filter: blur(12px); box-shadow: 0 16px 40px rgba(0,0,0,.5); font-size: .76rem; white-space: nowrap; pointer-events: none; transform: translateX(-50%); }
    .xrow { display: flex; justify-content: space-between; margin-top: 16px; font-size: .68rem; letter-spacing: .06em; color: var(--slate); }
    .legend { display: flex; gap: 22px; flex-wrap: wrap; margin-top: 14px; font-size: .74rem; color: var(--slate); }
    .legend i { display: inline-block; width: 16px; height: 2px; margin-right: 8px; vertical-align: middle; }

    @media (max-width: 1100px) {
        .pf-hero { grid-template-columns: 1fr; gap: 40px; }
        .alloc-view.active { grid-template-columns: 1fr; gap: 36px; }
        .toolbar { grid-template-columns: repeat(3, 1fr); }
        .toolbar .field.search { grid-column: 1 / -1; }
    }
    @media (max-width: 980px) {
        .assess { grid-template-columns: 1fr auto; gap: 4px 12px; }
        .assess .why { grid-column: 1 / -1; }
        .perf-stats { grid-template-columns: 1fr 1fr; }
        .perf-stats > div:nth-child(3) { border-left: 0; }
        .perf-stats > div:nth-child(n+3) { border-top: 1px solid var(--line); }
    }
    @media (max-width: 680px) {
        .pf .tabs { gap: 24px; }
        .pf-metric { padding: 22px 20px; }
        .risk { padding: 26px 22px 20px; }
        .toolbar { grid-template-columns: 1fr 1fr; padding: 18px; }
        .hold-table thead { display: none; }
        .hold-table, .hold-table tbody, .hold-table tr, .hold-table td { display: block; width: 100%; }
        .hold-table tr { display: grid; grid-template-columns: 1fr auto; gap: 6px 12px; padding: 18px 20px; border-bottom: 1px solid var(--line); }
        .hold-table tbody tr:last-child { border-bottom: 0; }
        .hold-table td { padding: 0; border: 0; text-align: left !important; }
        .hold-table tbody tr:hover td, .hold-table tbody tr:hover td:first-child { background: none; box-shadow: none; }
        .hold-table td.c-value { grid-column: 2; grid-row: 1; text-align: right !important; font-weight: 700; }
        .hold-table td.c-cat, .hold-table td.c-qty, .hold-table td.c-weight, .hold-table td.c-perf { grid-column: 1 / -1; font-size: .78rem; color: var(--slate); }
        .hold-table td[data-label]::before { content: attr(data-label) "  "; margin-right: 6px; font-size: .64rem; text-transform: uppercase; letter-spacing: .1em; }
        .weight { justify-content: flex-start; }
        .alloc { grid-template-columns: 14px 1fr auto; gap: 8px 12px; }
        .alloc .bar { grid-column: 1 / -1; grid-row: 2; }
        .alloc .amt { grid-column: 1 / -1; text-align: left; }
        .chart-plate { padding: 22px 16px 20px; }
        .chart-wrap { height: 230px; }
        .perf-stats > div { padding: 20px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .pf *, .pf *::before, .pf *::after { animation: none !important; transition: none !important; }
        #perfChart .chart-line { stroke-dashoffset: 0; }
    }
</style>
@endpush

@section('content')
<div class="pf">

    <div class="tabs" data-panels="#portfolio-panels">
        <button class="tab-btn active" data-tab="overview">Overview</button>
        <button class="tab-btn" data-tab="holdings">Holdings</button>
        <button class="tab-btn" data-tab="allocation">Allocation</button>
        <button class="tab-btn" data-tab="performance">Performance</button>
    </div>

    <div id="portfolio-panels">

        {{-- ================= OVERVIEW ================= --}}
        <div class="tab-panel active" id="overview">
            <section class="pf-hero" data-reveal>
                <div>
                    <div class="eyebrow">Total portfolio value</div>
                    @php [$whole, $cents] = explode('.', number_format($portfolioValue, 2)); @endphp
                    <div class="pf-total num" aria-label="€{{ $whole }}.{{ $cents }}">
                        <span class="cur">€</span><span class="money-major" data-scramble>{{ $whole }}</span><span class="cents">.<span class="money-cents" data-scramble>{{ $cents }}</span></span>
                    </div>
                    <div class="pf-delta">
                        @if($totalGain !== null)
                            <span class="chip num {{ $totalGain >= 0 ? 'positive' : 'negative' }}"><span data-scramble>{{ $totalGain >= 0 ? '+' : '−' }}{{ $fmt(abs($totalGain)) }}@if($totalGainPct !== null) ({{ $totalGain >= 0 ? '+' : '−' }}{{ number_format(abs($totalGainPct), 2) }}%)@endif</span></span>
                            <span class="muted">unrealised, versus purchase cost</span>
                        @else
                            <span class="muted">Gain and loss will appear once purchase cost is available for your positions.</span>
                        @endif
                    </div>

                    @if($portfolioValue > 0 && $comp->isNotEmpty())
                        <div class="comp" aria-hidden="true">
                            @foreach($comp as $i => $x)<i style="flex: {{ $x['v'] }}; background: {{ $x['c'] }}; --i: {{ $i }};"></i>@endforeach
                        </div>
                        <div class="comp-legend">
                            @foreach($comp as $x)<span><u style="background: {{ $x['c'] }};"></u>{{ $x['n'] }} <b class="num">{{ number_format($x['v'] / $portfolioValue * 100, 1) }}%</b></span>@endforeach
                        </div>
                    @endif
                </div>

                <div class="plate pf-metrics">
                    <div class="pf-metric">
                        <div class="eyebrow">Invested</div>
                        <div class="v num" data-scramble>{{ $fmt($holdingsValue) }}</div>
                        <div class="sub">{{ $portfolioValue > 0 ? number_format(($holdingsValue / $portfolioValue) * 100, 1) : '0.0' }}% of portfolio</div>
                    </div>
                    <div class="pf-metric">
                        <div class="eyebrow">Available cash</div>
                        <div class="v num" data-scramble>{{ $fmt($availableCash) }}</div>
                        <div class="sub">{{ $portfolioValue > 0 ? number_format(($availableCash / $portfolioValue) * 100, 1) : '0.0' }}% of portfolio</div>
                    </div>
                    <div class="pf-metric">
                        <div class="eyebrow">Positions</div>
                        <div class="v num" data-scramble>{{ $rows->count() }}</div>
                        <div class="sub">{{ $categories->count() }} {{ Str::plural('asset class', $categories->count()) }}</div>
                    </div>
                    <div class="pf-metric">
                        <div class="eyebrow">Countries</div>
                        <div class="v num" data-scramble>{{ $countries->reject(fn($c) => $c === 'Unspecified')->count() }}</div>
                        <div class="sub">geographic exposure</div>
                    </div>
                </div>
            </section>

            <section class="pf-section" data-reveal style="--i:2">
                <div class="plate risk">
                    <div class="risk-head">
                        <div>
                            <h2>Portfolio risk</h2>
                            <div class="lede">How your current positions behave together. A description of today's mix, not a recommendation.</div>
                        </div>
                        <span class="badge {{ $riskBadgeClass }}">{{ $riskLabel }} · <span data-scramble>{{ $riskScore }}</span> / 10</span>
                    </div>
                    <div class="meter" aria-hidden="true">
                        @for($i = 1; $i <= 10; $i++)<i class="{{ $i <= (int) round($riskScore) ? 'on' : '' }}" style="--i: {{ $i }};"></i>@endfor
                    </div>

                    {{-- Explanations are static copy describing each measure. --}}
                    <div class="assess">
                        <div class="name">Diversification</div>
                        <div class="val {{ $diversification['class'] }}">{{ $diversification['label'] }}</div>
                        <div class="why">How widely your capital is spread across assets and asset classes.</div>
                    </div>
                    <div class="assess">
                        <div class="name">Liquidity</div>
                        <div class="val {{ $liquidity['class'] }}">{{ $liquidity['label'] }}</div>
                        <div class="why">How easily positions can be sold on the secondary market without waiting for a buyer.</div>
                    </div>
                    <div class="assess">
                        <div class="name">Asset concentration</div>
                        <div class="val {{ $concentration['class'] }}">{{ $concentration['label'] }}</div>
                        <div class="why">How much of the portfolio rests on a small number of positions.</div>
                    </div>
                    <div class="assess">
                        <div class="name">Geographic exposure</div>
                        <div class="val {{ $geographicRisk['class'] }}">{{ $geographicRisk['label'] }}</div>
                        <div class="why">How dependent your holdings are on the economy and regulation of a single country.</div>
                    </div>
                    <div class="assess" style="border-bottom:1px solid var(--line);">
                        <div class="name">Development exposure</div>
                        <div class="val {{ $devExposure['class'] }}">{{ $devExposure['label'] }}</div>
                        <div class="why">The share of value tied to projects still under development, which carry completion risk.</div>
                    </div>
                    <div class="note">This score does not guarantee any outcome. Past composition is not an indicator of future results.</div>
                </div>
            </section>
        </div>

        {{-- ================= HOLDINGS ================= --}}
        <div class="tab-panel" id="holdings">
            <div class="plate toolbar" role="search" data-reveal>
                <div class="field search"><label for="f-search">Search</label><input id="f-search" type="search" placeholder="Asset name" autocomplete="off"></div>
                <div class="field"><label for="f-cat">Category</label>
                    <select id="f-cat"><option value="">All</option>@foreach($categories as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select></div>
                <div class="field"><label for="f-country">Country</label>
                    <select id="f-country"><option value="">All</option>@foreach($countries as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select></div>
                <div class="field"><label for="f-perf">Performance</label>
                    <select id="f-perf"><option value="">All</option><option value="gain">In gain</option><option value="loss">In loss</option><option value="na">Not available</option></select></div>
                <div class="field"><label for="f-size">Position size</label>
                    <select id="f-size"><option value="">All</option><option value="large">Large (10%+)</option><option value="medium">Medium (2–10%)</option><option value="small">Small (under 2%)</option></select></div>
                <div class="field"><label for="f-sort">Sort by</label>
                    <select id="f-sort">
                        <option value="value-desc">Value, high to low</option>
                        <option value="value-asc">Value, low to high</option>
                        <option value="weight-desc">Weight</option>
                        <option value="perf-desc">Performance, best first</option>
                        <option value="perf-asc">Performance, worst first</option>
                        <option value="name-asc">Name, A–Z</option>
                    </select></div>
            </div>
            <div class="count-row">
                <div class="result-count" id="holdCount" aria-live="polite"></div>
                <button type="button" class="link-btn" id="resetFilters" disabled>Reset filters</button>
            </div>

            @if($rows->isEmpty())
                <div class="plate empty"><strong>No positions yet</strong>Your holdings will appear here after your first purchase.
                    <div><a class="link-btn" href="/market">Explore the market →</a></div></div>
            @else
            <div class="plate table-plate" data-reveal style="--i:1">
                <table class="hold-table" id="holdTable">
                    <thead>
                        <tr><th>Asset</th><th>Category</th><th class="r">Shares</th><th class="r">Value</th><th class="r">Weight</th><th class="r">Return</th></tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $r)
                            <tr tabindex="0" role="link" data-href="/asset/{{ $r['id'] }}"
                                data-name="{{ Str::lower($r['title']) }}" data-cat="{{ $r['category'] }}" data-country="{{ $r['country'] }}"
                                data-value="{{ round($r['value'], 2) }}" data-weight="{{ round($r['weight'], 4) }}"
                                data-perf="{{ $r['gainPct'] !== null ? round($r['gainPct'], 4) : '' }}">
                                <td class="c-asset">
                                    <div class="asset-cell">
                                        <span class="mono" aria-hidden="true">{{ Str::upper(Str::substr($r['title'], 0, 1)) }}</span>
                                        <div><div class="asset-name">{{ $r['title'] }}</div><div class="asset-meta">{{ $r['country'] }}</div></div>
                                    </div>
                                </td>
                                <td class="c-cat muted" data-label="Category">{{ $r['category'] }}</td>
                                <td class="c-qty r num" data-label="Shares"><span data-scramble>{{ number_format($r['shares']) }}</span></td>
                                <td class="c-value r num" style="font-weight:700;"><span data-scramble>{{ $fmt($r['value']) }}</span></td>
                                <td class="c-weight r num" data-label="Weight">
                                    <div class="weight"><span data-scramble>{{ number_format($r['weight'], 1) }}%</span><span class="bar"><b style="width: {{ min($r['weight'], 100) }}%"></b></span></div>
                                </td>
                                <td class="c-perf r num" data-label="Return">
                                    @if($r['gainPct'] !== null)
                                        <span class="{{ $r['gainPct'] >= 0 ? 'positive' : 'negative' }}" data-scramble>{{ $r['gainPct'] >= 0 ? '+' : '−' }}{{ number_format(abs($r['gainPct']), 2) }}%</span>
                                    @else
                                        <span class="muted" title="Purchase price unavailable">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="empty" id="holdEmpty" style="display:none;"><strong>No positions match these filters</strong>Try widening your search.
                    <div><button type="button" class="link-btn" id="resetFilters2">Reset filters</button></div></div>
            </div>
            @endif
        </div>

        {{-- ================= ALLOCATION ================= --}}
        <div class="tab-panel" id="allocation">
            <div class="seg" role="tablist" data-reveal>
                <button type="button" class="active" data-alloc="class">Asset class</button>
                <button type="button" data-alloc="geo">Geography</button>
            </div>

            @foreach(['class' => $classItems, 'geo' => $geoItems] as $key => $items)
                <div class="alloc-view {{ $loop->first ? 'active' : '' }}" id="alloc-{{ $key }}">
                    @if($items->isEmpty())
                        <div class="empty" style="grid-column:1/-1;"><strong>Nothing to allocate yet</strong>{{ $key === 'class' ? 'Allocation' : 'Geographic allocation' }} appears once you hold a position.</div>
                    @else
                        <div class="donut" aria-hidden="true">
                            <svg viewBox="0 0 200 200">
                                <circle class="track" cx="100" cy="100" r="84"/>
                                @foreach($items as $i => $it)
                                    <circle class="arc" cx="100" cy="100" r="84" stroke="{{ $it['c'] }}" style="--i: {{ $i }};"
                                            stroke-dasharray="{{ round($it['len'], 2) }} 527.8" stroke-dashoffset="{{ round($it['off'], 2) }}"/>
                                @endforeach
                            </svg>
                            <div class="mid"><div class="eyebrow">Invested</div><div class="v num" data-scramble>{{ $fmt($holdingsValue) }}</div></div>
                        </div>
                        <div>
                            @foreach($items as $i => $it)
                                <div class="alloc" data-reveal style="--i: {{ $i }};">
                                    <span class="dot" style="background: {{ $it['c'] }};"></span>
                                    <span class="name">{{ $it['name'] }}</span>
                                    <span class="bar" style="--c: {{ $it['c'] }};"><b style="width: {{ min($it['pct'], 100) }}%; --i: {{ $i }};"></b></span>
                                    <span class="pct num" data-scramble>{{ rtrim(rtrim(number_format($it['pct'], 1), '0'), '.') }}%</span>
                                    <span class="amt num" data-scramble>{{ $fmt($it['val']) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
            <div class="note">Allocation is calculated on invested holdings at current share prices and excludes available cash.</div>
        </div>

        {{-- ================= PERFORMANCE ================= --}}
        <div class="tab-panel" id="performance">
            <div class="perf-head" data-reveal>
                <div class="eyebrow">Portfolio value over time</div>
                <div class="range" id="perfRange">
                    <button type="button" data-range="1m">1M</button>
                    <button type="button" data-range="6m">6M</button>
                    <button type="button" class="active" data-range="1y">1Y</button>
                    <button type="button" data-range="all">All</button>
                </div>
            </div>

            <div id="perfContent">
                <div class="plate perf-stats" data-reveal style="--i:1">
                    <div><div class="eyebrow">Return</div><div class="v num" id="ps-ret">—</div></div>
                    <div><div class="eyebrow">Gain / loss</div><div class="v num" id="ps-abs">—</div></div>
                    <div><div class="eyebrow">Start value</div><div class="v num" id="ps-start">—</div></div>
                    <div><div class="eyebrow">Benchmark</div><div class="v num" id="ps-bench">—</div></div>
                </div>
                <div class="plate chart-plate" data-reveal style="--i:2">
                    <div class="chart-wrap" id="chartWrap">
                        <div class="yg" id="yg"><i><span></span></i><i><span></span></i><i><span></span></i><i><span></span></i></div>
                        <svg id="perfChart" preserveAspectRatio="none" role="img" aria-label="Portfolio value over time"></svg>
                        <div class="hl" id="perfHl"></div>
                        <div class="pt" id="ptEnd"></div>
                        <div class="pt hov" id="ptHov"></div>
                        <div class="tip" id="perfTip"></div>
                    </div>
                    <div class="xrow"><span id="xa"></span><span id="xb"></span></div>
                    <div class="legend" id="perfLegend"></div>
                </div>
            </div>

            <div class="plate empty" id="perfEmpty" style="display:none;"><strong>Performance history isn't available yet</strong>
                We'll chart your portfolio here as soon as historical valuations are recorded. No estimated figures are shown.</div>

            <div class="note">Portfolio value includes deposits and withdrawals made in the period, so the change shown is not purely investment return. Past performance does not predict future results.</div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const eur = (n) => '€' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const eur0 = (n) => '€' + Math.round(n).toLocaleString('en-US');
    const signed = (n, f) => (n >= 0 ? '+' : '−') + f(Math.abs(n));
    const cls = (n) => n >= 0 ? 'positive' : 'negative';
    const $ = (s, r) => (r || document).querySelector(s);
    const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const root = $('.pf');

    /* ---------- Odometer reveal: digits roll, then lock in from the right ---------- */
    function scrambleText(node, finalText, duration = 1120) {
        if (!node) return;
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

    if (root) {
        root.classList.add('is-enhanced');
        // Each figure rolls the first time it is actually on screen, so figures in other tabs play when that tab opens.
        const targets = $$('[data-scramble]', root);
        targets.forEach(n => n.dataset.final = n.textContent.trim());
        if (!('IntersectionObserver' in window)) { targets.forEach(n => scrambleText(n, n.dataset.final)); }
        else {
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
    }

    /* ---------- Tabs: a gold line glides under the active tab ---------- */
    (function () {
        const tabs = $('.pf .tabs'); if (!tabs) return;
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
    })();

    /* ---------- Holdings: filter, sort, reset ---------- */
    const table = document.getElementById('holdTable');
    if (table) {
        const tbody = table.tBodies[0], rows = Array.from(tbody.rows), el = (id) => document.getElementById(id);
        const f = { search: el('f-search'), cat: el('f-cat'), country: el('f-country'), perf: el('f-perf'), size: el('f-size'), sort: el('f-sort') };
        const defaults = { search: '', cat: '', country: '', perf: '', size: '', sort: 'value-desc' };

        function apply() {
            const q = f.search.value.trim().toLowerCase();
            let visible = 0;
            rows.forEach(r => {
                const d = r.dataset, w = parseFloat(d.weight), p = d.perf === '' ? null : parseFloat(d.perf);
                let ok = (!q || d.name.includes(q)) && (!f.cat.value || d.cat === f.cat.value) && (!f.country.value || d.country === f.country.value);
                if (ok && f.perf.value) ok = f.perf.value === 'na' ? p === null : p !== null && (f.perf.value === 'gain' ? p >= 0 : p < 0);
                if (ok && f.size.value) ok = f.size.value === 'large' ? w >= 10 : f.size.value === 'medium' ? (w >= 2 && w < 10) : w < 2;
                r.style.display = ok ? '' : 'none';
                if (ok) visible++;
            });
            const [key, dir] = f.sort.value.split('-'), m = dir === 'asc' ? 1 : -1;
            rows.sort((a, b) => {
                if (key === 'name') return a.dataset.name.localeCompare(b.dataset.name) * m;
                const get = (r) => key === 'perf' ? (r.dataset.perf === '' ? null : parseFloat(r.dataset.perf)) : parseFloat(r.dataset[key]);
                const x = get(a), y = get(b);
                if (x === null && y === null) return 0;
                if (x === null) return 1;   // missing data always last
                if (y === null) return -1;
                return (x - y) * m;
            }).forEach(r => tbody.appendChild(r));

            el('holdCount').textContent = visible + ' of ' + rows.length + ' ' + (rows.length === 1 ? 'position' : 'positions');
            el('holdEmpty').style.display = visible ? 'none' : 'block';
            table.style.display = visible ? '' : 'none';
            el('resetFilters').disabled = Object.keys(f).every(k => f[k].value === defaults[k]);
        }
        function reset() { Object.keys(f).forEach(k => f[k].value = defaults[k]); apply(); }

        Object.values(f).forEach(i => i.addEventListener(i.tagName === 'INPUT' ? 'input' : 'change', apply));
        el('resetFilters').addEventListener('click', reset);
        el('resetFilters2').addEventListener('click', reset);
        rows.forEach(r => {
            const go = () => { if (r.dataset.href && !r.dataset.href.endsWith('/')) window.location.href = r.dataset.href; };
            r.addEventListener('click', go);
            r.addEventListener('keydown', e => { if (e.key === 'Enter') go(); });
        });
        apply();
    }

    /* ---------- Allocation view switch (the donut and bars replay when a view opens) ---------- */
    $$('[data-alloc]').forEach(b => b.addEventListener('click', () => {
        $$('[data-alloc]').forEach(x => x.classList.toggle('active', x === b));
        $('#alloc-class').classList.toggle('active', b.dataset.alloc === 'class');
        $('#alloc-geo').classList.toggle('active', b.dataset.alloc === 'geo');
    }));

    /* ---------- Performance (real data only) ---------- */
    const history = @json($history);
    const benchmark = @json($benchmark);
    const svg = document.getElementById('perfChart'), tip = document.getElementById('perfTip');

    if (history.length < 2) {
        document.getElementById('perfContent').style.display = 'none';
        document.getElementById('perfRange').style.display = 'none';
        document.getElementById('perfEmpty').style.display = 'block';
        return;
    }

    const days = { '1m': 30, '6m': 182, '1y': 365, 'all': null };
    const slice = (series, range) => {
        if (!days[range]) return series;
        const last = new Date(series[series.length - 1].d), cut = new Date(last);
        cut.setDate(cut.getDate() - days[range]);
        return series.filter(p => new Date(p.d) >= cut);
    };

    function draw(range) {
        const s = slice(history, range);
        const ptEnd = $('#ptEnd'), ptHov = $('#ptHov'), hl = $('#perfHl');
        if (s.length < 2) {
            svg.innerHTML = ''; ptEnd.style.display = 'none';
            ['ps-ret', 'ps-abs', 'ps-start', 'ps-bench'].forEach(i => document.getElementById(i).textContent = '—');
            document.getElementById('perfLegend').textContent = 'Not enough history for this period.';
            return;
        }
        ptEnd.style.display = '';
        const first = s[0].v, last = s[s.length - 1].v, abs = last - first, ret = first > 0 ? abs / first * 100 : 0;
        const r = document.getElementById('ps-ret'), a = document.getElementById('ps-abs');
        scrambleText(r, signed(ret, n => n.toFixed(2) + '%')); r.className = 'v num ' + cls(ret);
        scrambleText(a, signed(abs, eur)); a.className = 'v num ' + cls(abs);
        scrambleText(document.getElementById('ps-start'), eur(first));

        const b = benchmark.length ? slice(benchmark, range) : [];
        const bEl = document.getElementById('ps-bench');
        const hasBench = b.length >= 2 && b[0].v > 0;
        if (hasBench) {
            const br = (b[b.length - 1].v - b[0].v) / b[0].v * 100;
            scrambleText(bEl, signed(br, n => n.toFixed(2) + '%')); bEl.className = 'v num ' + cls(br);
        } else { bEl.textContent = 'Not available'; bEl.className = 'v muted'; }

        // The benchmark is drawn rebased to the portfolio's start value so the two lines are comparable.
        const bn = hasBench ? b.map(p => p.v / b[0].v * first) : [];
        const all = s.map(p => p.v).concat(bn);
        const min = Math.min(...all), max = Math.max(...all), span = (max - min) || 1;
        const W = 800, H = 300;
        const x = (i, n) => (i / (n - 1)) * W;
        const y = (v) => (1 - (v - min) / span) * H;
        const pathOf = (vals) => vals.map((v, i) => `${i === 0 ? 'M' : 'L'} ${x(i, vals.length).toFixed(1)} ${y(v).toFixed(1)}`).join(' ');
        const line = pathOf(s.map(p => p.v));

        $$('#yg i span').forEach((sp, k) => sp.textContent = eur0(max - span * k / 3));
        svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
        svg.innerHTML =
            '<defs><linearGradient id="pfArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#C6A15B" stop-opacity=".26"/><stop offset="100%" stop-color="#C6A15B" stop-opacity="0"/></linearGradient></defs>' +
            '<path class="chart-area" d="' + line + ' L ' + W + ' ' + H + ' L 0 ' + H + ' Z" fill="url(#pfArea)"/>' +
            (hasBench ? '<path d="' + pathOf(bn) + '" fill="none" stroke="#8E98AB" stroke-width="1.5" stroke-dasharray="4 5" vector-effect="non-scaling-stroke" opacity=".8"/>' : '') +
            '<path class="chart-line" pathLength="100" d="' + line + '" fill="none" stroke="#C6A15B" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>';

        ptEnd.style.left = '100%'; ptEnd.style.top = (y(last) / H * 100) + '%';
        document.getElementById('xa').textContent = s[0].d;
        document.getElementById('xb').textContent = s[s.length - 1].d;

        const legend = document.getElementById('perfLegend');
        legend.innerHTML = '<span><i style="background:#C6A15B"></i>Portfolio value</span>' +
            (hasBench ? '<span><i style="background:#8E98AB"></i>Benchmark, rebased</span>' : '');

        svg.parentNode.onmousemove = svg.parentNode.ontouchmove = (e) => {
            const pt = e.touches ? e.touches[0] : e, box = svg.getBoundingClientRect();
            const i = Math.max(0, Math.min(s.length - 1, Math.round(((pt.clientX - box.left) / box.width) * (s.length - 1))));
            const px = x(i, s.length) / W * 100;
            hl.style.display = 'block'; hl.style.left = px + '%';
            ptHov.style.display = 'block'; ptHov.style.left = px + '%'; ptHov.style.top = (y(s[i].v) / H * 100) + '%';
            tip.style.display = 'block'; tip.style.left = Math.max(60, Math.min(box.width - 60, px / 100 * box.width)) + 'px';
            tip.replaceChildren();
            const d = document.createElement('div'); d.className = 'muted'; d.textContent = s[i].d;
            const v = document.createElement('div'); v.className = 'num'; v.style.fontWeight = '700'; v.textContent = eur(s[i].v);
            tip.append(d, v);
        };
        svg.parentNode.onmouseleave = () => { tip.style.display = 'none'; hl.style.display = 'none'; ptHov.style.display = 'none'; };
    }

    $$('#perfRange button').forEach(btn => btn.addEventListener('click', () => {
        $$('#perfRange button').forEach(x => x.classList.toggle('active', x === btn));
        draw(btn.dataset.range);
    }));
    draw('1y');
})();
</script>
@endpush