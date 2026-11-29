@extends('layouts.app')

@section('title', 'Activity')

@push('styles')
<style>
    .act { --line: rgba(255,255,255,.07); --ease: cubic-bezier(.2,.75,.25,1); position: relative; isolation: isolate; }
    .act::before { content: ""; position: absolute; z-index: -1; pointer-events: none; top: -200px; left: 50%; width: min(1100px, 120vw); height: 620px; transform: translateX(-50%);
        background: radial-gradient(ellipse at 50% 30%, rgba(198,161,91,.09), transparent 66%); }
    .act .num { font-variant-numeric: tabular-nums; }
    .act .eyebrow { font-size: .66rem; text-transform: uppercase; letter-spacing: .16em; color: var(--slate); font-weight: 600; }
    .act [data-scramble] { font-variant-numeric: tabular-nums; }
    .act.is-enhanced [data-scramble]:not(.sc) { opacity: 0; }

    /* Surfaces */
    .plate { border: 1px solid var(--line); border-radius: 18px; background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.012));
        box-shadow: inset 0 1px 0 rgba(255,255,255,.06), 0 40px 70px -40px rgba(0,0,0,.7); }
    .table-plate { overflow: hidden; }

    /* Motion: all CSS, so each tab replays its entrance when it opens */
    @keyframes rise { from { opacity: 0; transform: translateY(14px); } }
    .act [data-reveal] { animation: rise .85s var(--ease) both; animation-delay: calc(var(--i, 0) * 70ms); }

    /* Tabs */
    .act .tabs { position: relative; display: flex; gap: 36px; margin-bottom: 40px; border-bottom: 1px solid var(--line); overflow-x: auto; }
    .act .tab-btn { padding: 14px 0; font-size: .86rem; font-weight: 600; letter-spacing: .02em; color: var(--muted, #8E98AB); border-bottom-color: transparent; text-shadow: none; transition: color .25s; white-space: nowrap; }
    .act .tab-btn:hover { color: var(--ivory); }
    .act .tab-btn.active { color: var(--ivory); border-bottom-color: transparent; text-shadow: none; }
    .tab-ink { position: absolute; bottom: 0; left: 0; height: 2px; width: 0; border-radius: 2px; background: var(--gold); box-shadow: 0 0 16px rgba(198,161,91,.8);
        transition: transform .55s var(--ease), width .55s var(--ease); }

    /* Summary strip */
    .act-stats { display: grid; grid-template-columns: repeat(3, 1fr); margin-bottom: 26px; }
    .act-stat { padding: 26px 30px; }
    .act-stat + .act-stat { border-left: 1px solid var(--line); }
    .act-stat .v { margin-top: 10px; font-size: 1.7rem; font-weight: 300; letter-spacing: -.03em; line-height: 1; white-space: nowrap; }
    .act-stat .sub { margin-top: 10px; font-size: .74rem; color: var(--slate); }

    /* Toolbar */
    .act-toolbar { display: grid; grid-template-columns: 1.6fr 1fr auto; gap: 22px; align-items: end; padding: 22px 26px; }
    .field label { display: block; margin-bottom: 8px; font-size: .62rem; text-transform: uppercase; letter-spacing: .14em; color: var(--slate); font-weight: 700; }
    .field input, .field select { width: 100%; padding: 9px 2px; border: 0; border-bottom: 1px solid rgba(255,255,255,.12); border-radius: 0; background: transparent; color: var(--ivory); font-family: inherit; font-size: .86rem; outline: none; transition: border-color .25s; }
    .field select option { background: var(--midnight); color: var(--ivory); }
    .field input:focus, .field select:focus { border-bottom-color: var(--gold); }
    .link-btn { padding: 8px 4px; border: 0; background: none; color: var(--gold); font-family: inherit; font-size: .8rem; font-weight: 700; cursor: pointer; white-space: nowrap; transition: color .2s; }
    .link-btn:hover:not(:disabled) { color: var(--gold-bright, #EAD08F); }
    .link-btn:disabled { color: var(--slate); opacity: .45; cursor: default; }
    .result-count { margin: 18px 4px 12px; font-size: .76rem; letter-spacing: .06em; color: var(--slate); }

    /* Transactions */
    .tx-row { display: grid; grid-template-columns: 104px minmax(0, 1fr) 160px 150px; gap: 20px; align-items: center; padding: 18px 26px; border-bottom: 1px solid var(--line); transition: background .2s, box-shadow .2s; }
    .tx-row:last-of-type { border-bottom: 0; }
    .tx-row:hover { background: rgba(198,161,91,.05); box-shadow: inset 2px 0 0 var(--gold); }
    .tx-date { font-size: .8rem; color: var(--slate); }
    .tx-main { display: flex; align-items: center; gap: 16px; min-width: 0; }
    .tx-ico { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 40px; height: 40px; border-radius: 50%; border: 1px solid var(--line); background: rgba(255,255,255,.025); color: var(--slate); }
    .tx-ico svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .tx-ico.in { color: var(--green); border-color: rgba(74,222,128,.28); background: rgba(74,222,128,.06); }
    .tx-ico.out { color: var(--red); border-color: rgba(248,113,113,.28); background: rgba(248,113,113,.06); }
    .tx-title { font-weight: 700; font-size: .92rem; letter-spacing: -.01em; }
    .tx-sub { margin-top: 3px; font-size: .74rem; color: var(--slate); }
    .tx-amt { text-align: right; font-size: 1.05rem; font-weight: 300; letter-spacing: -.02em; }
    .pager { margin-top: 22px; }

    /* Orders */
    .seg { display: inline-flex; gap: 2px; padding: 4px; margin-bottom: 26px; border: 1px solid var(--line); border-radius: 100px; background: rgba(255,255,255,.025); max-width: 100%; overflow-x: auto; }
    .seg button { padding: 9px 20px; border: 0; border-radius: 100px; background: none; color: var(--muted, #8E98AB); font-family: inherit; font-size: .8rem; font-weight: 700; cursor: pointer; white-space: nowrap; transition: color .25s, background .25s; }
    .seg button:hover { color: var(--ivory); }
    .seg button.active { background: var(--gold-dim, rgba(198,161,91,.12)); color: var(--gold-bright, #EAD08F); box-shadow: inset 0 0 0 1px var(--gold-border, rgba(198,161,91,.3)); }
    .ord-table { width: 100%; border-collapse: collapse; }
    .ord-table th { padding: 16px 20px; border-bottom: 1px solid var(--line); background: rgba(255,255,255,.02); font-size: .62rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--slate); text-align: left; }
    .ord-table th.r, .ord-table td.r { text-align: right; }
    .ord-table td { padding: 20px; border-bottom: 1px solid var(--line); font-size: .88rem; vertical-align: middle; transition: background .2s, box-shadow .2s; }
    .ord-table tbody tr:last-child td { border-bottom: 0; }
    .ord-table tbody tr:hover td { background: rgba(198,161,91,.05); }
    .ord-table tbody tr:hover td:first-child { box-shadow: inset 2px 0 0 var(--gold); }
    .asset-cell { display: flex; align-items: center; gap: 16px; font-weight: 700; letter-spacing: -.01em; }
    .mono { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 42px; height: 42px; border: 1px solid var(--gold-border, rgba(198,161,91,.3)); border-radius: 12px; font-size: 1.05rem; font-weight: 300; color: var(--gold-bright, #EAD08F);
        background: radial-gradient(circle at 28% 20%, rgba(198,161,91,.22), transparent 65%), rgba(255,255,255,.02); }
    .btn-cancel { background: transparent; color: var(--red); border: 1px solid rgba(248,113,113,.3); }
    .btn-cancel:hover { background: var(--red-dim); }

    .empty { padding: 60px 16px; text-align: center; font-size: .88rem; color: var(--slate); }
    .empty strong { display: block; margin-bottom: 6px; font-size: 1rem; color: var(--ivory); }
    .empty .link-btn { margin-top: 10px; }

    @media (max-width: 980px) {
        .act-stats { grid-template-columns: 1fr; }
        .act-stat + .act-stat { border-left: 0; border-top: 1px solid var(--line); }
    }
    @media (max-width: 680px) {
        .act .tabs { gap: 24px; }
        .act-stat { padding: 20px; }
        .act-toolbar { grid-template-columns: 1fr 1fr; gap: 18px; padding: 18px; }
        .act-toolbar .field.search { grid-column: 1 / -1; }
        .tx-row { grid-template-columns: 1fr auto; gap: 6px 12px; padding: 18px 20px; }
        .tx-row .tx-main { grid-column: 1; grid-row: 1; }
        .tx-row .tx-date { grid-column: 1; grid-row: 2; padding-left: 56px; }
        .tx-row .tx-type { grid-column: 1; grid-row: 3; padding-left: 56px; margin-top: 4px; }
        .tx-row .tx-amt { grid-column: 2; grid-row: 1 / span 3; align-self: center; }
        .ord-table thead { display: none; }
        .ord-table, .ord-table tbody, .ord-table tr, .ord-table td { display: block; width: 100%; }
        .ord-table tr { display: grid; grid-template-columns: 1fr auto; gap: 6px 12px; padding: 18px 20px; border-bottom: 1px solid var(--line); }
        .ord-table tbody tr:last-child { border-bottom: 0; }
        .ord-table td { padding: 0; border: 0; text-align: left !important; }
        .ord-table tbody tr:hover td, .ord-table tbody tr:hover td:first-child { background: none; box-shadow: none; }
        .ord-table td.c-status { text-align: right !important; }
        .ord-table td.c-side, .ord-table td.c-shares, .ord-table td.c-price { grid-column: 1 / -1; font-size: .78rem; color: var(--slate); }
        .ord-table td[data-label]::before { content: attr(data-label) "  "; margin-right: 6px; font-size: .64rem; text-transform: uppercase; letter-spacing: .1em; }
        .ord-table td.c-action { grid-column: 1 / -1; margin-top: 6px; }
        .ord-table td.c-action .btn { width: 100%; }
    }
    @media (prefers-reduced-motion: reduce) {
        .act *, .act *::before, .act *::after { animation: none !important; transition: none !important; }
    }
</style>
@endpush

@section('content')
@php
    $inflowTypes  = ['deposit', 'distribution', 'sell', 'sell_equity', 'sell_secondary', 'income'];
    $outflowTypes = ['buy', 'buy_equity', 'buy_secondary', 'withdrawal'];

    $typeLabel = fn($t) => match($t) {
        'buy_equity' => 'Buy equity', 'buy_secondary' => 'Buy secondary',
        'sell_equity' => 'Sell equity', 'sell_secondary' => 'Sell secondary',
        'cancel_listing' => 'Cancel listing',
        default => ucfirst(str_replace('_', ' ', $t)),
    };

    $txTypes = $transactions->getCollection()->map(fn($t) => strtolower($t->type))->unique()->sort()->values();
    $ordersCol = collect($orders);

    // Summary figures. Transaction totals cover the current page only, and are labelled that way.
    $pageIn  = (float) $transactions->getCollection()->filter(fn($tx) => in_array(strtolower($tx->type), $inflowTypes))->sum(fn($tx) => abs($tx->amount));
    $pageOut = (float) $transactions->getCollection()->filter(fn($tx) => in_array(strtolower($tx->type), $outflowTypes))->sum(fn($tx) => abs($tx->amount));
    $activeOrders = $ordersCol->where('status', 'active')->count();
    $showStats = $transactions->count() > 0 || $ordersCol->isNotEmpty();
@endphp

<div class="act">
    <div class="tabs" data-panels="#activity-panels">
        <button class="tab-btn active" data-tab="transactions">Transactions</button>
        <button class="tab-btn" data-tab="orders">Orders</button>
    </div>

    <div id="activity-panels">

        {{-- ================= TRANSACTIONS ================= --}}
        <div class="tab-panel active" id="transactions">
            @if($showStats)
            <div class="plate act-stats" data-reveal>
                <div class="act-stat">
                    <div class="eyebrow">Money in</div>
                    <div class="v num positive" data-scramble>+€{{ number_format($pageIn, 2) }}</div>
                    <div class="sub">on this page</div>
                </div>
                <div class="act-stat">
                    <div class="eyebrow">Money out</div>
                    <div class="v num negative" data-scramble>−€{{ number_format($pageOut, 2) }}</div>
                    <div class="sub">on this page</div>
                </div>
                <div class="act-stat">
                    <div class="eyebrow">Active orders</div>
                    <div class="v num" data-scramble>{{ $activeOrders }}</div>
                    <div class="sub">of {{ $ordersCol->count() }} {{ Str::plural('order', $ordersCol->count()) }}</div>
                </div>
            </div>
            @endif

            {{-- Hardcoded: filters apply to the current page only. Searching across all pages needs server-side filtering in the controller. --}}
            <div class="plate act-toolbar" id="txToolbar" role="search" data-reveal style="--i:1">
                <div class="field search"><label for="tx-q">Search</label><input id="tx-q" type="search" placeholder="Asset or description" autocomplete="off"></div>
                <div class="field"><label for="tx-type">Type</label>
                    <select id="tx-type">
                        <option value="">All types</option>
                        <option value="@in">Money in</option>
                        <option value="@out">Money out</option>
                        @foreach($txTypes as $t)<option value="{{ $t }}">{{ $typeLabel($t) }}</option>@endforeach
                    </select></div>
                <button type="button" class="link-btn" id="txReset" disabled>Reset</button>
            </div>
            <div class="result-count" id="txCount" aria-live="polite"></div>

            @if($transactions->count())
            <div class="plate table-plate tx-list" id="txList" data-reveal style="--i:2">
                @foreach($transactions as $tx)
                    @php
                        $t = strtolower($tx->type);
                        $flow = in_array($t, $inflowTypes) ? 'in' : (in_array($t, $outflowTypes) ? 'out' : 'other');
                        $badge = $flow === 'in' ? 'positive' : ($flow === 'out' ? 'negative' : 'neutral');
                        $title = $tx->asset->title ?? $tx->description ?? $typeLabel($t);
                        $amount = abs($tx->amount);
                    @endphp
                    <div class="tx-row" data-search="{{ Str::lower($title . ' ' . ($tx->description ?? '')) }}" data-type="{{ $t }}" data-flow="{{ $flow }}">
                        <div class="tx-date num">{{ $tx->created_at->format('M j, Y') }}</div>
                        <div class="tx-main">
                            <span class="tx-ico {{ $flow }}" aria-hidden="true">
                                @if($flow === 'in')<svg viewBox="0 0 24 24"><path d="M12 5v14"/><path d="m6 13 6 6 6-6"/></svg>
                                @elseif($flow === 'out')<svg viewBox="0 0 24 24"><path d="M12 19V5"/><path d="m6 11 6-6 6 6"/></svg>
                                @else<svg viewBox="0 0 24 24"><path d="M5 12h14"/></svg>@endif
                            </span>
                            <div>
                                <div class="tx-title">{{ $title }}</div>
                                @if($tx->shares)<div class="tx-sub num">{{ number_format($tx->shares) }} {{ Str::plural('share', $tx->shares) }}</div>@endif
                            </div>
                        </div>
                        <div class="tx-type"><span class="badge {{ $badge }}">{{ $typeLabel($t) }}</span></div>
                        <div class="tx-amt num {{ $flow === 'in' ? 'positive' : ($flow === 'out' ? 'negative' : 'muted') }}">
                            @if($flow === 'other' && $amount == 0)—@else<span data-scramble>{{ $flow === 'in' ? '+' : ($flow === 'out' ? '−' : '') }}€{{ number_format($amount, 2) }}</span>@endif
                        </div>
                    </div>
                @endforeach
                <div class="empty" id="txNoMatch" style="display:none;">
                    <strong>No transactions match these filters</strong>Try widening your search.
                    <div><button type="button" class="link-btn" id="txReset2">Reset filters</button></div>
                </div>
            </div>
            @else
                <div class="plate empty" data-reveal style="--i:2"><strong>No transactions yet</strong>Deposits, purchases, sales and payouts will be listed here.</div>
            @endif

            @if($transactions->hasPages())
                <div class="pager">{{ $transactions->links() }}</div>
            @endif
        </div>

        {{-- ================= ORDERS ================= --}}
        <div class="tab-panel" id="orders">
            <div class="seg" id="orderStatus" role="tablist" data-reveal>
                <button type="button" class="active" data-status="">All ({{ $ordersCol->count() }})</button>
                <button type="button" data-status="active">Active ({{ $ordersCol->where('status', 'active')->count() }})</button>
                <button type="button" data-status="past">Past ({{ $ordersCol->where('status', '!=', 'active')->count() }})</button>
            </div>

            <div class="plate table-plate" id="orderPlate" data-reveal style="--i:1;@if($ordersCol->isEmpty()) display:none;@endif">
                <table class="ord-table" id="orderTable">
                    <thead>
                        <tr><th>Asset</th><th>Side</th><th class="r">Shares</th><th class="r">Price / share</th><th>Status</th><th class="r">Action</th></tr>
                    </thead>
                    <tbody>
                        @foreach($ordersCol as $order)
                            <tr data-status="{{ $order->status === 'active' ? 'active' : 'past' }}">
                                <td class="c-asset">
                                    <div class="asset-cell">
                                        <span class="mono" aria-hidden="true">{{ Str::upper(Str::substr($order->asset->title ?? '–', 0, 1)) }}</span>
                                        <span>{{ $order->asset->title ?? 'N/A' }}</span>
                                    </div>
                                </td>
                                {{-- Hardcoded: every order is a sell listing in the current data model. --}}
                                <td class="c-side" data-label="Side"><span class="badge positive">Sell</span></td>
                                <td class="c-shares r num" data-label="Shares">{{ number_format($order->shares) }}</td>
                                <td class="c-price r num" data-label="Price">€{{ number_format($order->price_per_share, 2) }}</td>
                                <td class="c-status"><span class="badge {{ $order->status === 'active' ? 'positive' : 'muted' }}">{{ ucfirst($order->status) }}</span></td>
                                <td class="c-action r">
                                    @if($order->status === 'active')
                                        <form action="{{ route('listings.cancel', $order->id) }}" method="POST" style="display:inline;"
                                              onsubmit="return confirm('Cancel this order? Your shares will be returned to your portfolio.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-cancel">Cancel</button>
                                        </form>
                                    @else
                                        <span class="muted num" style="font-size:.82rem;">{{ $order->updated_at->format('M j') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="plate empty" id="orderEmpty" @if($ordersCol->isNotEmpty()) style="display:none;" @endif>
                @if($ordersCol->isEmpty())
                    <strong>No orders yet</strong>Orders you place on the secondary market will appear here.
                @endif
            </div>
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
    const root = $('.act');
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
    // Each figure rolls the first time it is actually on screen, so rows further down and the Orders tab play when reached.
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
    const tabs = $('.act .tabs');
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

    /* ---------- Transactions: search + type filter (current page) ---------- */
    const rows = $$('#txList .tx-row');
    const count = document.getElementById('txCount');
    if (rows.length) {
        const q = document.getElementById('tx-q'), type = document.getElementById('tx-type');
        const noMatch = document.getElementById('txNoMatch'), reset1 = document.getElementById('txReset'), reset2 = document.getElementById('txReset2');

        function apply() {
            const term = q.value.trim().toLowerCase(), t = type.value;
            let shown = 0;
            rows.forEach(r => {
                const typeOk = !t || (t === '@in' ? r.dataset.flow === 'in' : t === '@out' ? r.dataset.flow === 'out' : r.dataset.type === t);
                const ok = typeOk && (!term || r.dataset.search.includes(term));
                r.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });
            noMatch.style.display = shown ? 'none' : 'block';
            count.textContent = shown + ' of ' + rows.length + ' on this page';
            reset1.disabled = !(q.value || type.value);
        }
        function reset() { q.value = ''; type.value = ''; apply(); }
        q.addEventListener('input', apply);
        type.addEventListener('change', apply);
        reset1.addEventListener('click', reset);
        reset2.addEventListener('click', reset);
        apply();
    } else if (count) {
        count.style.display = 'none';
    }

    /* ---------- Orders: status filter ---------- */
    const seg = document.getElementById('orderStatus'), table = document.getElementById('orderTable');
    const plate = document.getElementById('orderPlate'), box = document.getElementById('orderEmpty');
    if (seg && table) {
        const orows = Array.from(table.tBodies[0].rows);
        seg.querySelectorAll('button').forEach(btn => btn.addEventListener('click', () => {
            seg.querySelectorAll('button').forEach(b => b.classList.toggle('active', b === btn));
            const s = btn.dataset.status;
            let shown = 0;
            orows.forEach(r => { const ok = !s || r.dataset.status === s; r.style.display = ok ? '' : 'none'; if (ok) shown++; });
            plate.style.display = shown ? '' : 'none';
            box.style.display = shown ? 'none' : 'block';
            if (!shown && orows.length) box.innerHTML = '<strong>Nothing in this view</strong>No orders with this status.';
        }));
    }
})();
</script>
@endpush