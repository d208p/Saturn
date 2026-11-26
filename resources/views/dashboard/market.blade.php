@extends('layouts.app')

@section('title', 'Market')

@push('styles')
<style>
    .mk { --line: rgba(255,255,255,0.07); --card-edge: linear-gradient(145deg, rgba(198,161,91,.42), rgba(255,255,255,.05) 38%, rgba(198,161,91,.12)); position: relative; }
    .mk .num { font-variant-numeric: tabular-nums; }
    .mk .eyebrow { font-size: .64rem; text-transform: uppercase; letter-spacing: .14em; color: var(--slate); font-weight: 700; }

    /* ======================================================================
       Loader: characters that hunt for each other until the page is ready
       ====================================================================== */
    .mk.loading { height: calc(100svh - 150px); min-height: 480px; overflow: hidden; }
    .mk.loading .mk-inner { opacity: 0; }
    .mk-loader {
        position: absolute; z-index: 50; top: 0; left: 0; right: 0; height: calc(100svh - 150px); min-height: 480px; overflow: hidden;
        transition: opacity .9s ease, transform .9s var(--ease-out, ease), filter .9s ease;
    }
    .mk-loader.done { opacity: 0; transform: scale(1.04); filter: blur(10px); pointer-events: none; }
    .mk-loader[hidden] { display: none; }
    #mkLoaderCanvas { position: absolute; inset: 0; width: 100%; height: 100%; }
    .ml-meta {
        position: absolute; left: 0; right: 0; bottom: 15%; display: flex; flex-direction: column; align-items: center; gap: 14px; pointer-events: none;
        font-size: .68rem; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; color: var(--muted, #8E98AB);
    }
    .ml-row { display: flex; align-items: center; gap: 14px; }
    #mlPct { min-width: 3.4em; text-align: left; color: var(--gold-bright, #EAD08F); font-variant-numeric: tabular-nums; }
    .ml-bar { width: min(260px, 60vw); height: 2px; border-radius: 2px; overflow: hidden; background: rgba(255,255,255,.08); }
    .ml-bar b { display: block; width: 0; height: 100%; background: linear-gradient(90deg, #8f6a30, var(--gold-bright, #EAD08F)); box-shadow: 0 0 12px rgba(234,208,143,.8); }

    /* Entrance choreography once the loader dissolves */
    .mk-inner { transition: opacity .5s ease; }
    .mk:not(.loading) .rv { animation: rv 1s var(--ease-out, cubic-bezier(.2,.8,.2,1)) var(--d, 0s) backwards; }
    @keyframes rv { from { opacity: 0; transform: translateY(26px); filter: blur(6px); } to { opacity: 1; transform: none; filter: blur(0); } }

    /* ======================================================================
       Hero
       ====================================================================== */
    .mk-hero { position: relative; display: grid; grid-template-columns: 1.05fr 1fr; gap: 48px; align-items: end; padding: 6px 0 38px; }
    .mk-orbit { position: absolute; z-index: -1; right: -60px; top: -90px; width: 560px; max-width: 80%; opacity: .55; pointer-events: none; }
    .mk-orbit ellipse { fill: none; stroke: var(--gold); stroke-width: 1; vector-effect: non-scaling-stroke; }
    .mk-orbit .o1 { opacity: .35; }
    .mk-orbit .o2 { opacity: .22; stroke-dasharray: 2 9; animation: dash 28s linear infinite; }
    .mk-orbit .o3 { opacity: .14; }
    .mk-orbit circle { fill: var(--gold-bright, #EAD08F); filter: drop-shadow(0 0 8px rgba(234,208,143,.9)); }
    @keyframes dash { to { stroke-dashoffset: -220; } }
    .mk-eyebrow { display: inline-flex; align-items: center; gap: 12px; font-size: .68rem; font-weight: 800; letter-spacing: .2em; text-transform: uppercase; color: var(--gold); }
    .mk-eyebrow::before { content: ''; width: 34px; height: 1px; background: linear-gradient(90deg, transparent, var(--gold)); }
    .mk-hero h1 { margin: 16px 0 14px; font-size: clamp(2.3rem, 5.2vw, 3.9rem); font-weight: 300; letter-spacing: -.045em; line-height: 1.02; }
    .mk-hero h1 em { font-style: normal; font-weight: 700; background: linear-gradient(100deg, #F6E5B4 10%, var(--gold) 55%, #EAD08F 90%); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .mk-hero p { margin: 0; max-width: 46ch; font-size: .95rem; line-height: 1.7; color: var(--muted, #8E98AB); }
    .mk-metrics { display: grid; grid-template-columns: repeat(4, 1fr); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); background: linear-gradient(180deg, rgba(255,255,255,.025), transparent); }
    .mk-metric { padding: 20px 0 18px 18px; border-left: 1px solid var(--line); }
    .mk-metric:first-child { border-left: 0; padding-left: 0; }
    .mk-metric .v { margin-top: 8px; font-size: clamp(1.5rem, 2.6vw, 2.1rem); font-weight: 300; letter-spacing: -.03em; line-height: 1; }
    .mk-metric .v small { font-size: .5em; color: var(--gold); font-weight: 600; margin-left: 2px; }

    /* ======================================================================
       Tabs: a gold pill that glides
       ====================================================================== */
    .mk .tabs {
        position: relative; display: flex; width: fit-content; max-width: 100%; gap: 2px; padding: 5px; margin-bottom: 26px; overflow-x: auto;
        border: 1px solid var(--line); border-radius: 100px; background: rgba(255,255,255,.03); backdrop-filter: blur(12px);
    }
    .mk .tab-btn {
        position: relative; z-index: 1; display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: 0; border-radius: 100px;
        font-family: inherit; font-size: .82rem; font-weight: 700; letter-spacing: .01em; color: var(--muted, #8E98AB); text-shadow: none; transition: color .3s;
    }
    .mk .tab-btn:hover { color: var(--ivory); }
    .mk .tab-btn.active { color: var(--midnight); border-bottom-color: transparent; text-shadow: none; }
    .mk .tab-btn .n { min-width: 22px; padding: 2px 7px; border-radius: 100px; background: rgba(255,255,255,.08); font-size: .68rem; text-align: center; font-variant-numeric: tabular-nums; transition: background .3s; }
    .mk .tab-btn.active .n { background: rgba(11,18,32,.16); }
    .tab-ink {
        position: absolute; z-index: 0; top: 5px; bottom: 5px; left: 0; width: 0; border-radius: 100px; background: linear-gradient(180deg, #F0D99A, var(--gold));
        box-shadow: 0 8px 26px rgba(198,161,91,.38), inset 0 1px 0 rgba(255,255,255,.5);
        transition: transform .55s var(--ease-out, cubic-bezier(.2,.8,.2,1)), width .55s var(--ease-out, cubic-bezier(.2,.8,.2,1));
    }

    /* ======================================================================
       Toolbar
       ====================================================================== */
    .mk-toolbar {
        display: grid; grid-template-columns: 1.6fr 1fr 1fr auto; gap: 16px; align-items: end; padding: 16px 18px;
        border: 1px solid var(--line); border-radius: 18px; background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.015)); backdrop-filter: blur(14px);
    }
    .mk-toolbar.no-cat { grid-template-columns: 1.6fr 1fr auto; }
    .field { position: relative; min-width: 0; }
    .field label { display: block; margin-bottom: 7px; font-size: .62rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--slate); }
    .field input, .field select {
        width: 100%; height: 42px; padding: 0 14px; border: 1px solid var(--line); border-radius: 11px; background: rgba(0,0,0,.22); color: var(--ivory);
        font-family: inherit; font-size: .86rem; outline: none; transition: border-color .25s, box-shadow .3s, background .25s;
    }
    .field select { appearance: none; -webkit-appearance: none; padding-right: 36px; cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23C6A15B' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 12px center; background-size: 16px; }
    .field select option { background: var(--midnight); color: var(--ivory); }
    .field.search input { padding-left: 38px; }
    .field.search .ico { position: absolute; left: 13px; bottom: 13px; width: 16px; height: 16px; fill: none; stroke: var(--slate); stroke-width: 2; stroke-linecap: round; pointer-events: none; transition: stroke .25s; }
    .field.search:focus-within .ico { stroke: var(--gold); }
    .field input:focus, .field select:focus { border-color: var(--gold-border); box-shadow: 0 0 0 4px rgba(198,161,91,.1); background-color: rgba(0,0,0,.3); }
    .link-btn { height: 42px; padding: 0 6px; border: 0; background: none; color: var(--gold); font-family: inherit; font-size: .8rem; font-weight: 700; cursor: pointer; white-space: nowrap; transition: color .2s, opacity .2s; }
    .link-btn:hover:not(:disabled) { color: var(--gold-bright, #EAD08F); }
    .link-btn:disabled { color: var(--slate); opacity: .45; cursor: default; }
    .result-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 22px 0 22px; }
    .result-count { font-size: .74rem; letter-spacing: .06em; color: var(--slate); font-variant-numeric: tabular-nums; }

    .view-switch { display: inline-flex; padding: 3px; gap: 2px; border: 1px solid var(--line); border-radius: 11px; background: rgba(255,255,255,.02); }
    .view-switch button { display: flex; align-items: center; justify-content: center; width: 34px; height: 30px; border: 0; border-radius: 8px; background: transparent; color: var(--slate); cursor: pointer; transition: color .2s, background .2s; }
    .view-switch button:hover { color: var(--ivory); }
    .view-switch button.active { background: var(--gold-dim); color: var(--gold-bright, #EAD08F); }
    .view-switch svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

    .seg { display: inline-flex; flex-wrap: wrap; gap: 2px; padding: 4px; margin-bottom: 22px; border: 1px solid var(--line); border-radius: 100px; background: rgba(255,255,255,.025); }
    .seg button { padding: 8px 16px; border: 0; border-radius: 100px; background: none; color: var(--muted, #8E98AB); font-family: inherit; font-size: .78rem; font-weight: 700; cursor: pointer; transition: color .25s, background .25s; }
    .seg button:hover { color: var(--ivory); }
    .seg button.active { background: var(--gold-dim); color: var(--gold-bright, #EAD08F); box-shadow: inset 0 0 0 1px var(--gold-border); }

    /* ======================================================================
       Cards
       ====================================================================== */
    .mk-grid { display: grid; gap: 26px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mk-grid[data-view="3"] { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 22px; }
    .mk-grid[data-view="list"] { grid-template-columns: 1fr; gap: 18px; }

    .mk-card {
        position: relative; display: flex; flex-direction: column; overflow: hidden; border: 1px solid transparent; border-radius: 20px;
        background: linear-gradient(180deg, rgba(19,28,48,.97), rgba(12,19,35,.97)) padding-box, var(--card-edge) border-box;
        transition: transform .6s var(--ease-out, cubic-bezier(.2,.8,.2,1)), box-shadow .5s;
    }
    .mk-card.tilting { transition: transform .12s linear, box-shadow .5s; }
    .mk-card::before {
        content: ''; position: absolute; inset: 0; z-index: 4; border-radius: inherit; pointer-events: none; opacity: 0; transition: opacity .4s;
        background: radial-gradient(440px circle at var(--mx, 50%) var(--my, 0%), rgba(234,208,143,.13), transparent 55%);
    }
    .mk-card:hover { box-shadow: 0 34px 80px rgba(0,0,0,.5), 0 0 70px rgba(198,161,91,.09); }
    .mk-card:hover::before { opacity: 1; }

    .mk.js .mk-item:not(.in) { opacity: 0; }
    .mk-item.in { animation: card-in 1s var(--ease-out, cubic-bezier(.2,.8,.2,1)) var(--d, 0s) backwards; }
    @keyframes card-in { from { opacity: 0; transform: translateY(34px) scale(.985); } to { opacity: 1; transform: none; } }

    .mk-media { position: relative; display: block; flex-shrink: 0; aspect-ratio: 16 / 10; overflow: hidden; background: #0f1729; }
    .mk-carousel { position: absolute; inset: 0; overflow: hidden; }
    .mk-carousel-track { display: flex; width: 100%; height: 100%; transform: translateX(0); transition: transform .7s var(--ease-out, cubic-bezier(.2,.8,.2,1)); }
    .mk-carousel-slide { position: relative; flex: 0 0 100%; width: 100%; height: 100%; min-width: 0; }
    .mk-carousel-slide img { width: 100%; height: 100%; display: block; object-fit: cover; transform: scale(1.001); transition: transform 1.8s var(--ease-out, cubic-bezier(.2,.8,.2,1)), filter .6s; }
    .mk-card:hover .mk-carousel-slide img { transform: scale(1.07); }
    .mk-media::after { content: ''; position: absolute; inset: 0; z-index: 1; pointer-events: none; background: linear-gradient(to top, rgba(8,13,25,.85), rgba(8,13,25,.1) 52%, rgba(8,13,25,.25)); }
    .mk-ph {
        display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; font-size: 4rem; font-weight: 200; color: var(--gold-bright, #EAD08F);
        background: radial-gradient(circle at 28% 20%, rgba(198,161,91,.22), transparent 60%), radial-gradient(circle at 80% 90%, rgba(198,161,91,.1), transparent 55%), #0f1729;
    }
    .mk-carousel-nav {
        position: absolute; z-index: 3; top: 50%; transform: translateY(-50%) scale(.9); display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; padding: 0;
        border: 1px solid rgba(255,255,255,.18); border-radius: 50%; color: var(--ivory); background: rgba(11,18,32,.7); backdrop-filter: blur(10px); cursor: pointer;
        opacity: 0; transition: opacity .3s, transform .3s var(--ease-out, ease), background .2s, border-color .2s, color .2s;
    }
    .mk-media:hover .mk-carousel-nav, .mk-carousel:focus-within .mk-carousel-nav { opacity: 1; transform: translateY(-50%) scale(1); }
    .mk-carousel-nav:hover { background: var(--gold); border-color: var(--gold); color: var(--midnight); }
    .mk-carousel-nav.prev { left: 12px; }
    .mk-carousel-nav.next { right: 12px; }
    .mk-carousel-nav svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .mk-carousel-dots { position: absolute; z-index: 3; bottom: 14px; left: 50%; transform: translateX(-50%); display: flex; align-items: center; justify-content: center; gap: 5px; max-width: calc(100% - 110px); }
    .mk-carousel-dot { width: 5px; height: 5px; padding: 0; border: 0; border-radius: 50px; background: rgba(245,242,234,.5); cursor: pointer; transition: width .35s var(--ease-out, ease), background .3s; }
    .mk-carousel-dot.active { width: 20px; background: var(--gold-bright, #EAD08F); }
    .mk-carousel-count { position: absolute; z-index: 3; right: 12px; bottom: 12px; padding: 3px 9px; border-radius: 20px; background: rgba(11,18,32,.7); backdrop-filter: blur(8px); color: var(--ivory); font-size: .64rem; letter-spacing: .06em; font-variant-numeric: tabular-nums; }
    @media (hover: none) { .mk-carousel-nav { opacity: 1; transform: translateY(-50%); } }
    @media (prefers-reduced-motion: reduce) { .mk-carousel-track { transition: none; } .mk-carousel-slide img { transition: none; } }

    .mk-chip {
        position: absolute; z-index: 2; top: 14px; display: inline-flex; align-items: center; gap: 7px; padding: 5px 11px; border-radius: 100px; border: 1px solid rgba(255,255,255,.12);
        background: rgba(11,18,32,.62); backdrop-filter: blur(12px); color: var(--ivory); font-size: .62rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase;
    }
    .mk-chip.l { left: 14px; }
    .mk-chip.r { right: 14px; }
    .mk-chip .dot { position: relative; width: 6px; height: 6px; border-radius: 50%; background: var(--green); box-shadow: 0 0 10px var(--green); }
    .mk-chip .dot::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: var(--green); animation: ping 2.4s ease-out infinite; }
    @keyframes ping { to { transform: scale(3.4); opacity: 0; } }

    .mk-body { display: flex; flex-direction: column; flex: 1; gap: 18px; min-width: 0; padding: 22px 24px 24px; }
    .mk-title { display: block; font-size: 1.2rem; font-weight: 700; letter-spacing: -.025em; line-height: 1.25; transition: color .25s; }
    a.mk-title:hover { color: var(--gold-bright, #EAD08F); }
    .mk-sub { margin-top: 7px; font-size: .64rem; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; color: var(--slate); }

    .mk-progress .top { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; margin-bottom: 10px; font-size: .78rem; }
    .mk-progress .top strong { font-size: 1.05rem; font-weight: 700; color: var(--gold-bright, #EAD08F); letter-spacing: -.01em; }
    .mk-progress .bar { position: relative; height: 5px; border-radius: 5px; background: rgba(255,255,255,.07); }
    .mk-progress .bar b {
        position: relative; display: block; height: 100%; border-radius: 5px; background: linear-gradient(90deg, #8f6a30, var(--gold) 55%, #EAD08F);
        box-shadow: 0 0 16px rgba(198,161,91,.5); transition: width 1.7s var(--ease-out, cubic-bezier(.2,.8,.2,1)) .3s;
    }
    .mk-progress .bar b::after { content: ''; position: absolute; right: -4px; top: 50%; width: 9px; height: 9px; border-radius: 50%; transform: translateY(-50%); background: #fff3cf; box-shadow: 0 0 14px 3px rgba(234,208,143,.85); }
    .mk.js .mk-item:not(.in) .mk-progress .bar b { width: 0 !important; }

    .mk-stats { display: grid; grid-template-columns: 1fr 1fr; padding-top: 18px; border-top: 1px solid var(--line); }
    .mk-stat + .mk-stat { padding-left: 20px; border-left: 1px solid var(--line); }
    .mk-stat .v { margin-top: 6px; font-size: 1.12rem; font-weight: 600; letter-spacing: -.02em; }
    .mk-cta { margin-top: auto; }
    .mk-cta .btn { display: flex; align-items: center; justify-content: center; gap: 9px; width: 100%; padding: 14px 18px; border-radius: 13px; font-size: .84rem; font-weight: 800; letter-spacing: .01em; }
    .mk-cta .btn svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; transition: transform .3s var(--ease-out, ease); }
    .mk-cta .btn:hover svg { transform: translateX(4px); }
    .mk-cta .btn-outline { border-color: rgba(255,255,255,.14); }
    .mk-cta .btn-outline:hover { border-color: var(--gold-border); color: var(--gold-bright, #EAD08F); background: var(--gold-dim); }

    /* List layout */
    .mk-grid[data-view="list"] .mk-card { flex-direction: row; }
    .mk-grid[data-view="list"] .mk-media { width: 300px; aspect-ratio: auto; min-height: 210px; }
    .mk-grid[data-view="list"] .mk-body { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) auto; align-items: center; gap: 28px; }
    .mk-grid[data-view="list"] .mk-stats { padding-top: 0; border-top: 0; }
    .mk-grid[data-view="list"] .mk-cta { margin-top: 0; }
    .mk-grid[data-view="list"] .mk-cta .btn { width: auto; }
    .mk-grid[data-view="list"] .mk-card.has-progress .mk-body { grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr) minmax(0, 1fr) auto; }

    .mk-grid .empty { grid-column: 1 / -1; }
    .empty {
        padding: 64px 20px; text-align: center; border: 1px dashed rgba(198,161,91,.25); border-radius: 20px; color: var(--slate); font-size: .88rem;
        background: radial-gradient(60% 80% at 50% 0%, rgba(198,161,91,.07), transparent 70%);
    }
    .empty strong { display: block; margin-bottom: 8px; color: var(--ivory); font-size: 1.02rem; letter-spacing: -.01em; }
    .empty .link-btn { margin-top: 12px; }

    /* ======================================================================
       My listings table
       ====================================================================== */
    .mk-table { width: 100%; overflow: hidden; border-collapse: separate; border-spacing: 0; border: 1px solid var(--line); border-radius: 20px; background: rgba(255,255,255,.02); }
    .mk-table th { padding: 16px 16px; border-bottom: 1px solid var(--line); background: rgba(255,255,255,.02); font-size: .62rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--slate); text-align: left; }
    .mk-table td { padding: 16px; border-bottom: 1px solid var(--line); font-size: .88rem; vertical-align: middle; transition: background .25s; }
    .mk-table tr:last-child td { border-bottom: 0; }
    .mk-table tbody tr:hover td { background: rgba(198,161,91,.045); }
    .mk-table .r { text-align: right; }
    .asset-cell { display: flex; align-items: center; gap: 14px; font-weight: 700; }
    .thumb { width: 48px; height: 48px; flex-shrink: 0; border-radius: 12px; object-fit: cover; background: #0f1729; border: 1px solid var(--line); }
    .thumb.ph { display: flex; align-items: center; justify-content: center; color: var(--gold-bright, #EAD08F); font-weight: 600; }
    .btn-cancel { background: transparent; color: var(--red); border: 1px solid rgba(248,113,113,.3); }
    .btn-cancel:hover { background: var(--red-dim); }

    @media (max-width: 1100px) {
        .mk-hero { grid-template-columns: 1fr; gap: 30px; }
        .mk-grid[data-view="3"] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .mk-grid[data-view="list"] .mk-body, .mk-grid[data-view="list"] .mk-card.has-progress .mk-body { grid-template-columns: 1fr; gap: 16px; }
        .mk-grid[data-view="list"] .mk-media { width: 240px; }
    }
    @media (max-width: 980px) {
        .mk-toolbar, .mk-toolbar.no-cat { grid-template-columns: 1fr 1fr; }
        .mk-toolbar .field.search { grid-column: 1 / -1; }
    }
    @media (max-width: 680px) {
        .mk.loading, .mk-loader { height: calc(100svh - 190px); }
        .mk-metrics { grid-template-columns: 1fr 1fr; }
        .mk-metric:nth-child(3) { border-left: 0; padding-left: 0; }
        .mk-metric:nth-child(n+3) { border-top: 1px solid var(--line); }
        .mk .tabs { width: 100%; }
        .mk-grid, .mk-grid[data-view="3"] { grid-template-columns: 1fr; gap: 20px; }
        .mk-grid[data-view="list"] .mk-card { flex-direction: column; }
        .mk-grid[data-view="list"] .mk-media { width: 100%; aspect-ratio: 16 / 10; min-height: 0; }
        .mk-grid[data-view="list"] .mk-cta .btn { width: 100%; }
        .mk-body { padding: 20px; }
        .view-switch { display: none; }
        .mk-table { border: 0; background: none; }
        .mk-table thead { display: none; }
        .mk-table, .mk-table tbody, .mk-table tr, .mk-table td { display: block; width: 100%; }
        .mk-table tr { display: grid; grid-template-columns: 1fr auto; gap: 6px 12px; padding: 18px; margin-bottom: 12px; border: 1px solid var(--line); border-radius: 16px; background: rgba(255,255,255,.025); }
        .mk-table td { padding: 0; border: 0; text-align: left !important; }
        .mk-table tbody tr:hover td { background: none; }
        .mk-table td.c-status { align-self: center; text-align: right !important; }
        .mk-table td.c-units, .mk-table td.c-price, .mk-table td.c-date { grid-column: 1 / -1; font-size: .78rem; color: var(--slate); }
        .mk-table td[data-label]::before { content: attr(data-label) "  "; margin-right: 6px; font-size: .64rem; letter-spacing: .1em; text-transform: uppercase; }
        .mk-table td.c-action { grid-column: 1 / -1; margin-top: 8px; }
        .mk-table td.c-action .btn { width: 100%; }
    }
    @media (prefers-reduced-motion: reduce) {
        .mk-orbit .o2 { animation: none; }
        .mk:not(.loading) .rv, .mk-item.in { animation: none; }
    }
</style>
@endpush

@section('content')
@php
    $fmt = fn($n) => '€' . number_format($n, 2);

    // Supports an `images` JSON/array column and the legacy single `image` column.
    // Relative paths are expected to live on Laravel's public storage disk.
    $images = function ($asset) {
        $raw = $asset->images ?? [];
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [$raw];
        }
        if (!is_array($raw)) {
            $raw = [];
        }
        if (!empty($asset->image)) {
            array_unshift($raw, $asset->image);
        }
        $raw = array_values(array_unique(array_filter($raw, function ($path) {
            return is_string($path) && trim($path) !== '';
        })));
        return array_map(function ($path) {
            $path = trim($path);
            if (preg_match('#^https?://#i', $path)) {
                return $path;
            }
            $path = ltrim($path, '/');
            if (Str::startsWith($path, 'storage/')) {
                return asset($path);
            }
            if (Str::startsWith($path, 'public/')) {
                $path = substr($path, 7);
            }
            return asset('storage/' . $path);
        }, $raw);
    };
    $img = function ($asset) use ($images) {
        $sources = $images($asset);
        return $sources[0] ?? null;
    };
    $initial = fn($a) => Str::upper(Str::substr($a->title ?? '?', 0, 1));
    $discover = collect($newProjects)->map(function ($p) {
        $total = (float) ($p->total_valuation ?? 0);
        $funded = ($p->total_shares - $p->available_shares) * $p->share_price;
        return [
            'p' => $p, 'funded' => $funded, 'total' => $total,
            'progress' => $total > 0 ? min(100, round(($funded / $total) * 100)) : 0,
        ];
    });
    $discoverCats  = $discover->pluck('p.category')->filter()->unique()->sort()->values();
    $secondary     = collect($secondaryAssets);
    $secondaryCats = $secondary->pluck('category')->filter()->unique()->sort()->values();
    $watch         = collect($watchlist);
    $listings      = collect($userListings);

    // Hero figures, all derived from the data already on this page.
    $avgFunded      = $discover->count() ? (int) round($discover->sum('progress') / $discover->count()) : 0;
    $openOffers     = (int) $secondary->sum('active_listings_count');
    $activeListings = $listings->where('status', 'active')->count();

    // Compact icons for the view switch (2-up, 3-up, list).
    $icoTwo   = '<svg viewBox="0 0 24 24"><rect x="4" y="5" width="7" height="14" rx="1.5"/><rect x="13" y="5" width="7" height="14" rx="1.5"/></svg>';
    $icoThree = '<svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="5" height="14" rx="1.2"/><rect x="9.5" y="5" width="5" height="14" rx="1.2"/><rect x="15.5" y="5" width="5" height="14" rx="1.2"/></svg>';
    $icoList  = '<svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="5.5" rx="1.5"/><rect x="4" y="13.5" width="16" height="5.5" rx="1.5"/></svg>';
    $icoArrow = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>';
    $icoSearch = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
@endphp
<div class="mk" id="mk">
    {{-- Marks the page as JS-enabled before first paint, so the loader and reveals never leave content hidden without JS. --}}
    <script>
        (function () {
    const m = document.currentScript.parentNode;

    m.classList.add('js');

    const reduce = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    const KEY = 'saturn.marketLoader';
    const INTERVAL = 5 * 60 * 1000;

    let shouldShow = false;

    try {
        const lastShown = Number(localStorage.getItem(KEY) || 0);
        const now = Date.now();

        shouldShow = !lastShown || now - lastShown >= INTERVAL;

        if (shouldShow) {
            localStorage.setItem(KEY, String(now));
        }
    } catch (e) {
        // If storage is unavailable, show the loader normally.
        shouldShow = true;
    }

    if (!reduce && shouldShow) {
        m.classList.add('loading');
    } else {
        m.classList.add('skip-loader');
    }
})();
    </script>

    {{-- ================= LOADER ================= --}}
    <div class="mk-loader" id="mkLoader" role="status" aria-label="Loading market">
        <canvas id="mkLoaderCanvas" aria-hidden="true"></canvas>
        <div class="ml-meta" aria-hidden="true">
            <div class="ml-row"><span id="mlLabel">Scanning listings</span><span id="mlPct">0%</span></div>
            <div class="ml-bar"><b id="mlBar"></b></div>
        </div>
    </div>

    <div class="mk-inner">

        {{-- ================= HERO ================= --}}
        <header class="mk-hero">
            <svg class="mk-orbit" viewBox="0 0 560 360" aria-hidden="true">
                <g transform="rotate(-16 280 180)">
                    <ellipse class="o1" cx="280" cy="180" rx="270" ry="82"/>
                    <ellipse class="o2" cx="280" cy="180" rx="226" ry="66"/>
                    <ellipse class="o3" cx="280" cy="180" rx="182" ry="50"/>
                    <circle cx="550" cy="180" r="3.2"/>
                </g>
            </svg>
            <div class="rv" style="--d:.05s">
                <div class="mk-eyebrow">Saturn Market</div>
                <h1>Own a share of what is <em>being built.</em></h1>
                <p>New projects open for funding, units that shareholders put up for sale, and the listings you manage, all in one place.</p>
            </div>
            <div class="mk-metrics rv" style="--d:.18s">
                <div class="mk-metric"><div class="eyebrow">Open projects</div><div class="v num"><span class="cnt" data-to="{{ $discover->count() }}">{{ $discover->count() }}</span></div></div>
                <div class="mk-metric"><div class="eyebrow">Avg. funded</div><div class="v num"><span class="cnt" data-to="{{ $avgFunded }}">{{ $avgFunded }}</span><small>%</small></div></div>
                <div class="mk-metric"><div class="eyebrow">Open offers</div><div class="v num"><span class="cnt" data-to="{{ $openOffers }}">{{ $openOffers }}</span></div></div>
                <div class="mk-metric"><div class="eyebrow">Your listings</div><div class="v num"><span class="cnt" data-to="{{ $activeListings }}">{{ $activeListings }}</span></div></div>
            </div>
        </header>

        <div class="tabs rv" style="--d:.28s" data-panels="#market-panels">
            <button class="tab-btn active" data-tab="discover">Discover <span class="n">{{ $discover->count() }}</span></button>
            <button class="tab-btn" data-tab="secondary">Secondary Market <span class="n">{{ $secondary->count() }}</span></button>
            <button class="tab-btn" data-tab="watchlist">Watchlist <span class="n">{{ $watch->count() }}</span></button>
            <button class="tab-btn" data-tab="my-listings">My Listings <span class="n">{{ $listings->count() }}</span></button>
        </div>
        <div id="market-panels" class="rv" style="--d:.36s">

        {{-- ================= DISCOVER ================= --}}
        <div class="tab-panel active" id="discover">
            <div class="mk-filterable" data-scope="discover">
                <div class="mk-toolbar" role="search">
                    <div class="field search"><label for="d-q">Search</label><input id="d-q" data-f="q" type="search" placeholder="Project name" autocomplete="off">{!! $icoSearch !!}</div>
                    <div class="field"><label for="d-cat">Category</label>
                        <select id="d-cat" data-f="cat"><option value="">All</option>@foreach($discoverCats as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select></div>
                    <div class="field"><label for="d-sort">Sort by</label>
                        <select id="d-sort" data-f="sort">
                            <option value="new-desc">Newest</option>
                            <option value="progress-desc">Most funded</option>
                            <option value="progress-asc">Least funded</option>
                            <option value="price-asc">Share price, low to high</option>
                            <option value="price-desc">Share price, high to low</option>
                            <option value="name-asc">Name, A–Z</option>
                        </select></div>
                    <button type="button" class="link-btn" data-reset disabled>Reset</button>
                </div>
                <div class="result-bar">
                    <div class="result-count" data-count aria-live="polite"></div>
                    <div class="view-switch" role="group" aria-label="Layout">
                        <button type="button" data-view="2" title="2 columns" aria-label="2 columns">{!! $icoTwo !!}</button>
                        <button type="button" data-view="3" title="3 columns" aria-label="3 columns">{!! $icoThree !!}</button>
                        <button type="button" data-view="list" title="List" aria-label="List">{!! $icoList !!}</button>
                    </div>
                </div>
                <div class="mk-grid mk-list" data-view="2">
                    @foreach($discover as $i => $d)
                        @php $p = $d['p']; $src = $img($p); @endphp
                        <article class="mk-card mk-item has-progress" data-name="{{ Str::lower($p->title) }}" data-cat="{{ $p->category }}"
                                 data-price="{{ $p->share_price }}" data-progress="{{ $d['progress'] }}" data-new="{{ count($discover) - $i }}">

                            {{-- Hardcoded: image and title link to /asset/{id}. Adjust if your asset page route differs. --}}
                            <div class="mk-media">
                                @if(count($srcs = $images($p)) > 0)
                                    <div class="mk-carousel" data-carousel>
                                        <div class="mk-carousel-track" data-carousel-track>
                                            @foreach($srcs as $source)
                                                <div class="mk-carousel-slide"><img src="{{ $source }}" alt="{{ $p->title }}" loading="lazy"></div>
                                            @endforeach
                                        </div>
                                        @if(count($srcs) > 1)
                                            <button type="button" class="mk-carousel-nav prev" data-carousel-prev aria-label="Previous image">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                                            </button>
                                            <button type="button" class="mk-carousel-nav next" data-carousel-next aria-label="Next image">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                            </button>
                                            <div class="mk-carousel-dots" aria-label="Choose image">
                                                @foreach($srcs as $dotIndex => $source)
                                                    <button type="button" class="mk-carousel-dot{{ $dotIndex === 0 ? ' active' : '' }}" data-carousel-dot="{{ $dotIndex }}" aria-label="Show image {{ $dotIndex + 1 }}"></button>
                                                @endforeach
                                            </div>
                                            <span class="mk-carousel-count"><span data-carousel-current>1</span> / {{ count($srcs) }}</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="mk-ph">{{ $initial($p) }}</div>
                                @endif
                                @if($p->category)<span class="mk-chip l">{{ $p->category }}</span>@endif
                                <span class="mk-chip r"><span class="dot"></span>{{ ucfirst($p->status) }}</span>
                            </div>
                            <div class="mk-body">
                                <div>
                                    <a href="/asset/{{ $p->id }}" class="mk-title">{{ $p->title }}</a>
                                    <div class="mk-sub">{{ $p->country ?? 'Global' }}</div>
                                </div>
                                <div class="mk-progress">
                                    <div class="top"><span class="muted num">{{ $fmt($d['funded']) }} of {{ $fmt($d['total']) }}</span><strong class="num">{{ $d['progress'] }}%</strong></div>
                                    <div class="bar"><b style="width: {{ $d['progress'] }}%"></b></div>
                                </div>
                                <div class="mk-stats">
                                    <div class="mk-stat"><div class="eyebrow">Share price</div><div class="v num">{{ $fmt($p->share_price) }}</div></div>
                                    <div class="mk-stat"><div class="eyebrow">Available</div><div class="v num">{{ number_format($p->available_shares) }}</div></div>
                                </div>
                                <div class="mk-cta"><a href="{{ route('trade.show', $p->id) }}" class="btn btn-gold btn-sm">Invest {!! $icoArrow !!}</a></div>
                            </div>
                        </article>
                    @endforeach
                    <div class="empty" data-empty @if($discover->isNotEmpty()) style="display:none;" @endif>
                        @if($discover->isEmpty())
                            <strong>No new projects right now</strong>New opportunities will appear here as they open.
                        @else
                            <strong>No projects match these filters</strong>Try widening your search.
                            <div><button type="button" class="link-btn" data-reset>Reset filters</button></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= SECONDARY ================= --}}

        <div class="tab-panel" id="secondary">
            <div class="mk-filterable" data-scope="secondary">
                <div class="mk-toolbar" role="search">
                    <div class="field search"><label for="s-q">Search</label><input id="s-q" data-f="q" type="search" placeholder="Asset name" autocomplete="off">{!! $icoSearch !!}</div>
                    <div class="field"><label for="s-cat">Category</label>
                        <select id="s-cat" data-f="cat"><option value="">All</option>@foreach($secondaryCats as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select></div>
                    <div class="field"><label for="s-sort">Sort by</label>
                        <select id="s-sort" data-f="sort">
                            <option value="price-asc">Lowest ask</option>
                            <option value="price-desc">Highest ask</option>
                            <option value="units-desc">Most units available</option>
                            <option value="offers-desc">Most offers</option>
                            <option value="name-asc">Name, A–Z</option>
                        </select></div>
                    <button type="button" class="link-btn" data-reset disabled>Reset</button>
                </div>
                <div class="result-bar">
                    <div class="result-count" data-count aria-live="polite"></div>
                    <div class="view-switch" role="group" aria-label="Layout">
                        <button type="button" data-view="2" title="2 columns" aria-label="2 columns">{!! $icoTwo !!}</button>
                        <button type="button" data-view="3" title="3 columns" aria-label="3 columns">{!! $icoThree !!}</button>
                        <button type="button" data-view="list" title="List" aria-label="List">{!! $icoList !!}</button>
                    </div>
                </div>
                <div class="mk-grid mk-list" data-view="2">
                    @foreach($secondary as $asset)
                        @php $src = $img($asset); @endphp
                        <article class="mk-card mk-item" data-name="{{ Str::lower($asset->title) }}" data-cat="{{ $asset->category ?? 'General' }}"
                                 data-price="{{ $asset->min_price }}" data-units="{{ $asset->total_secondary_shares }}" data-offers="{{ $asset->active_listings_count }}">
                            <div class="mk-media">
                                @if(count($srcs = $images($asset)) > 0)
                                    <div class="mk-carousel" data-carousel>
                                        <div class="mk-carousel-track" data-carousel-track>
                                            @foreach($srcs as $source)
                                                <div class="mk-carousel-slide"><img src="{{ $source }}" alt="{{ $asset->title }}" loading="lazy"></div>
                                            @endforeach
                                        </div>
                                        @if(count($srcs) > 1)
                                            <button type="button" class="mk-carousel-nav prev" data-carousel-prev aria-label="Previous image">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                                            </button>
                                            <button type="button" class="mk-carousel-nav next" data-carousel-next aria-label="Next image">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                            </button>
                                            <div class="mk-carousel-dots" aria-label="Choose image">
                                                @foreach($srcs as $dotIndex => $source)
                                                    <button type="button" class="mk-carousel-dot{{ $dotIndex === 0 ? ' active' : '' }}" data-carousel-dot="{{ $dotIndex }}" aria-label="Show image {{ $dotIndex + 1 }}"></button>
                                                @endforeach
                                            </div>
                                            <span class="mk-carousel-count"><span data-carousel-current>1</span> / {{ count($srcs) }}</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="mk-ph">{{ $initial($asset) }}</div>
                                @endif
                                <span class="mk-chip l">{{ $asset->category ?? 'General' }}</span>
                                <span class="mk-chip r">{{ $asset->active_listings_count }} {{ Str::plural('offer', $asset->active_listings_count) }}</span>
                            </div>
                            <div class="mk-body">
                                <div>
                                    <a href="{{ route('secondary.asset.show', $asset->id) }}" class="mk-title">{{ $asset->title }}</a>
                                    <div class="mk-sub">{{ $asset->country ?? 'Global' }} · Secondary market</div>
                                </div>
                                <div class="mk-stats">
                                    <div class="mk-stat"><div class="eyebrow">Starting from</div><div class="v num" style="color: var(--gold-bright, #EAD08F);">{{ $fmt($asset->min_price) }}</div></div>
                                    <div class="mk-stat"><div class="eyebrow">Units available</div><div class="v num">{{ number_format($asset->total_secondary_shares) }}</div></div>
                                </div>
                                <div class="mk-cta"><a href="{{ route('secondary.asset.show', $asset->id) }}" class="btn btn-gold btn-sm">View & buy {!! $icoArrow !!}</a></div>
                            </div>
                        </article>
                    @endforeach
                    <div class="empty" data-empty @if($secondary->isNotEmpty()) style="display:none;" @endif>
                        @if($secondary->isEmpty())
                            <strong>No active listings</strong>Seller offers will appear here when shareholders list their units.
                        @else
                            <strong>No assets match these filters</strong>Try widening your search.
                            <div><button type="button" class="link-btn" data-reset>Reset filters</button></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= WATCHLIST ================= --}}

        <div class="tab-panel" id="watchlist">
            <div class="mk-filterable" data-scope="watchlist">
                <div class="mk-toolbar no-cat" role="search">
                    <div class="field search"><label for="w-q">Search</label><input id="w-q" data-f="q" type="search" placeholder="Asset name" autocomplete="off">{!! $icoSearch !!}</div>
                    <div class="field"><label for="w-sort">Sort by</label>
                        <select id="w-sort" data-f="sort">
                            <option value="name-asc">Name, A–Z</option>
                            <option value="price-asc">Price, low to high</option>
                            <option value="price-desc">Price, high to low</option>
                        </select></div>
                    <button type="button" class="link-btn" data-reset disabled>Reset</button>
                </div>
                <div class="result-bar">
                    <div class="result-count" data-count aria-live="polite"></div>
                    <div class="view-switch" role="group" aria-label="Layout">
                        <button type="button" data-view="2" title="2 columns" aria-label="2 columns">{!! $icoTwo !!}</button>
                        <button type="button" data-view="3" title="3 columns" aria-label="3 columns">{!! $icoThree !!}</button>
                        <button type="button" data-view="list" title="List" aria-label="List">{!! $icoList !!}</button>
                    </div>
                </div>
                <div class="mk-grid mk-list" data-view="2">
                    @foreach($watch as $item)
                        @php $src = $img($item); @endphp

                        {{-- Hardcoded: link target assumes /asset/{id}, and there is no remove-from-watchlist route yet (the controller returns an empty collection). --}}
                        <article class="mk-card mk-item" data-name="{{ Str::lower($item->title) }}" data-price="{{ $item->share_price }}">
                            <div class="mk-media">
                                @if(count($srcs = $images($item)) > 0)
                                    <div class="mk-carousel" data-carousel>
                                        <div class="mk-carousel-track" data-carousel-track>
                                            @foreach($srcs as $source)
                                                <div class="mk-carousel-slide"><img src="{{ $source }}" alt="{{ $item->title }}" loading="lazy"></div>
                                            @endforeach
                                        </div>
                                        @if(count($srcs) > 1)
                                            <button type="button" class="mk-carousel-nav prev" data-carousel-prev aria-label="Previous image">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                                            </button>
                                            <button type="button" class="mk-carousel-nav next" data-carousel-next aria-label="Next image">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                            </button>
                                            <div class="mk-carousel-dots" aria-label="Choose image">
                                                @foreach($srcs as $dotIndex => $source)
                                                    <button type="button" class="mk-carousel-dot{{ $dotIndex === 0 ? ' active' : '' }}" data-carousel-dot="{{ $dotIndex }}" aria-label="Show image {{ $dotIndex + 1 }}"></button>
                                                @endforeach
                                            </div>
                                            <span class="mk-carousel-count"><span data-carousel-current>1</span> / {{ count($srcs) }}</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="mk-ph">{{ $initial($item) }}</div>
                                @endif
                                @if(!empty($item->category))<span class="mk-chip l">{{ $item->category }}</span>@endif
                            </div>
                            <div class="mk-body">
                                <div>
                                    <a href="/asset/{{ $item->id ?? '' }}" class="mk-title">{{ $item->title }}</a>
                                    <div class="mk-sub">{{ $item->country ?? 'Global' }}</div>
                                </div>
                                <div class="mk-stats">
                                    <div class="mk-stat"><div class="eyebrow">Price / unit</div><div class="v num">{{ $fmt($item->share_price) }}</div></div>
                                </div>
                                <div class="mk-cta"><a href="/asset/{{ $item->id ?? '' }}" class="btn btn-outline btn-sm">View asset {!! $icoArrow !!}</a></div>
                            </div>
                        </article>
                    @endforeach
                    <div class="empty" data-empty @if($watch->isNotEmpty()) style="display:none;" @endif>
                        @if($watch->isEmpty())
                            <strong>Your watchlist is empty</strong>Save assets you're following to keep an eye on them here.
                            <div><a class="link-btn" href="#discover" onclick="location.hash='discover'">Browse opportunities →</a></div>
                        @else
                            <strong>No assets match your search</strong>Try a different name.
                            <div><button type="button" class="link-btn" data-reset>Reset filters</button></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ================= MY LISTINGS ================= --}}

        <div class="tab-panel" id="my-listings">
            <div class="seg" id="listingStatus" role="tablist">
                <button type="button" class="active" data-status="">All ({{ $listings->count() }})</button>
                <button type="button" data-status="active">Active ({{ $listings->where('status', 'active')->count() }})</button>
                <button type="button" data-status="filled">Filled ({{ $listings->where('status', 'filled')->count() }})</button>
                <button type="button" data-status="other">Cancelled / other ({{ $listings->whereNotIn('status', ['active', 'filled'])->count() }})</button>
            </div>
            <table class="mk-table" id="listingTable" @if($listings->isEmpty()) style="display:none;" @endif>
                <thead>
                    <tr><th>Asset</th><th class="r">Units</th><th class="r">Ask price</th><th>Listed</th><th>Status</th><th class="r">Action</th></tr>
                </thead>
                <tbody>
                    @foreach($listings as $listing)
                        @php
                            $bucket = in_array($listing->status, ['active', 'filled']) ? $listing->status : 'other';
                            $la = $listing->asset; $lsrc = $la ? $img($la) : null;
                        @endphp
                        <tr data-status="{{ $bucket }}">
                            <td class="c-asset">
                                <div class="asset-cell">
                                    @if($lsrc)<img src="{{ $lsrc }}" alt="" class="thumb" loading="lazy">@else<span class="thumb ph">{{ $la ? $initial($la) : '–' }}</span>@endif
                                    <span>{{ $la->title ?? 'N/A' }}</span>
                                </div>
                            </td>
                            <td class="c-units r num" data-label="Units">{{ number_format($listing->shares) }}</td>
                            <td class="c-price r num" data-label="Ask">{{ $fmt($listing->price_per_share) }}</td>
                            <td class="c-date muted" data-label="Listed">{{ $listing->created_at->format('M d, Y') }}</td>
                            <td class="c-status">
                                @if($listing->status === 'active')<span class="badge positive">Active</span>
                                @elseif($listing->status === 'filled')<span class="badge neutral">Filled</span>
                                @else<span class="badge negative">{{ ucfirst($listing->status) }}</span>@endif
                            </td>
                            <td class="c-action r">
                                @if($listing->status === 'active')
                                    <form action="{{ route('listings.cancel', $listing->id) }}" method="POST" style="display:inline;"
                                          onsubmit="return confirm('Cancel this listing? Your units will be returned to your portfolio.');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-cancel">Cancel</button>
                                    </form>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="empty" id="listingEmpty" @if($listings->isNotEmpty()) style="display:none;" @endif>
                <strong>@if($listings->isEmpty()) No listings yet @else Nothing in this view @endif</strong>
                @if($listings->isEmpty())
                    Units you put up for sale will appear here, along with their status.
                    <div><a class="link-btn" href="/portfolio#holdings">Go to your holdings →</a></div>
                @else
                    No listings with this status.
                @endif
            </div>
        </div>
        </div>{{-- /#market-panels --}}
    </div>{{-- /.mk-inner --}}
</div>

@endsection

@push('scripts')
<script>
(function () {

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const $ = (s, r) => (r || document).querySelector(s);
    const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
    const clamp = (n, a, b) => Math.min(b, Math.max(a, n));
    const mk = document.getElementById('mk');

    /* ---------- Layout switch (2 / 3 / list), shared across tabs and remembered ---------- */
    const grids = Array.from(document.querySelectorAll('.mk-grid'));
    const switches = Array.from(document.querySelectorAll('.view-switch button'));
    let saved = '2';
    try { saved = localStorage.getItem('saturn.marketView') || '2'; } catch (e) {}
    if (!['2', '3', 'list'].includes(saved)) saved = '2';
    function setView(v) {
        grids.forEach(g => g.dataset.view = v);
        switches.forEach(b => b.classList.toggle('active', b.dataset.view === v));
        try { localStorage.setItem('saturn.marketView', v); } catch (e) {}
    }
    switches.forEach(b => b.addEventListener('click', () => setView(b.dataset.view)));
    setView(saved);

    /* ---------- Asset image carousels ---------- */
    document.querySelectorAll('[data-carousel]').forEach(carousel => {
        const track = carousel.querySelector('[data-carousel-track]');
        const slides = Array.from(track ? track.children : []);
        const dots = Array.from(carousel.querySelectorAll('[data-carousel-dot]'));
        const current = carousel.querySelector('[data-carousel-current]');
        const prev = carousel.querySelector('[data-carousel-prev]');
        const next = carousel.querySelector('[data-carousel-next]');
        if (!track || slides.length < 2) return;
        let index = 0;
        function showSlide(nextIndex) {
            index = (nextIndex + slides.length) % slides.length;
            track.style.transform = `translateX(-${index * 100}%)`;
            dots.forEach((dot, dotIndex) => {
                const active = dotIndex === index;
                dot.classList.toggle('active', active);
                dot.setAttribute('aria-current', active ? 'true' : 'false');
            });
            if (current) current.textContent = String(index + 1);
        }
        if (prev) prev.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            showSlide(index - 1);
        });
        if (next) next.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            showSlide(index + 1);
        });
        dots.forEach((dot, dotIndex) => {
            dot.addEventListener('click', event => {
                event.preventDefault();
                event.stopPropagation();
                showSlide(dotIndex);
            });
        });
        let touchStartX = 0;
        let touchStartY = 0;
        carousel.addEventListener('touchstart', event => {
            const touch = event.changedTouches[0];
            touchStartX = touch.clientX;
            touchStartY = touch.clientY;
        }, { passive: true });
        carousel.addEventListener('touchend', event => {
            const touch = event.changedTouches[0];
            const deltaX = touch.clientX - touchStartX;
            const deltaY = touch.clientY - touchStartY;
            if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) {
                showSlide(index + (deltaX < 0 ? 1 : -1));
            }
        }, { passive: true });
        showSlide(0);
    });

    /* ---------- Broken image fallback: swap for the initial-letter placeholder ---------- */
    document.addEventListener('error', (e) => {
        const img = e.target;
        if (!img || img.tagName !== 'IMG' || !img.closest('.mk-media, .asset-cell')) return;
        const card = img.closest('.mk-item');
        const title = card ? (card.querySelector('.mk-title')?.textContent || '?') : (img.closest('.asset-cell')?.textContent || '?');
        const ph = document.createElement('div');
        ph.className = img.classList.contains('thumb') ? 'thumb ph' : 'mk-ph';
        ph.textContent = title.trim().charAt(0).toUpperCase();
        img.replaceWith(ph);
    }, true);

    /* ---------- FLIP: cards glide to their new place when filtering or sorting ---------- */
    function flip(items, mutate) {
        if (reduce) { mutate(); return; }
        const first = new Map();
        items.forEach(el => { if (el.style.display !== 'none') first.set(el, el.getBoundingClientRect()); });
        mutate();
        items.forEach(el => {
            if (el.style.display === 'none') return;
            const r = el.getBoundingClientRect(), f = first.get(el);
            if (f) {
                const dx = f.left - r.left, dy = f.top - r.top;
                if (Math.abs(dx) > 1 || Math.abs(dy) > 1) {
                    el.animate([{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'none' }], { duration: 620, easing: 'cubic-bezier(.2,.8,.2,1)' });
                }
            } else if (el.classList.contains('in')) {
                el.animate([{ opacity: 0, transform: 'translateY(18px) scale(.98)' }, { opacity: 1, transform: 'none' }], { duration: 560, easing: 'cubic-bezier(.2,.8,.2,1)' });
            }
        });
    }

    /* ---------- Generic filter / sort for Discover, Secondary and Watchlist ---------- */
    document.querySelectorAll('.mk-filterable').forEach(scope => {
        const list = scope.querySelector('.mk-list');
        const items = Array.from(list.querySelectorAll('.mk-item'));
        const empty = scope.querySelector('[data-empty]');
        const count = scope.querySelector('[data-count]');
        const resets = scope.querySelectorAll('[data-reset]');
        const q = scope.querySelector('[data-f="q"]');
        const cat = scope.querySelector('[data-f="cat"]');
        const sort = scope.querySelector('[data-f="sort"]');
        const defaultSort = sort.value;
        function apply() {
            const term = q.value.trim().toLowerCase();
            let shown = 0;
            flip(items, () => {
                items.forEach(el => {
                    const ok = (!term || el.dataset.name.includes(term)) && (!cat || !cat.value || el.dataset.cat === cat.value);
                    el.style.display = ok ? '' : 'none';
                    if (ok) shown++;
                });
                const [key, dir] = sort.value.split('-'), m = dir === 'asc' ? 1 : -1;
                items.sort((a, b) => key === 'name'
                    ? a.dataset.name.localeCompare(b.dataset.name) * m
                    : (parseFloat(a.dataset[key]) - parseFloat(b.dataset[key])) * m
                ).forEach(el => list.insertBefore(el, empty));
            });
            if (items.length) {
                empty.style.display = shown ? 'none' : 'block';
                count.textContent = shown + ' of ' + items.length + (items.length === 1 ? ' result' : ' results');
            } else {
                count.textContent = '';
            }
            const dirty = q.value !== '' || (cat && cat.value !== '') || sort.value !== defaultSort;
            scope.querySelector('.mk-toolbar [data-reset]').disabled = !dirty;
        }
        function reset() { q.value = ''; if (cat) cat.value = ''; sort.value = defaultSort; apply(); }
        q.addEventListener('input', apply);
        if (cat) cat.addEventListener('change', apply);
        sort.addEventListener('change', apply);
        resets.forEach(b => b.addEventListener('click', reset));
        apply();
    });

    /* ---------- My Listings: status filter ---------- */
    const seg = document.getElementById('listingStatus');
    const table = document.getElementById('listingTable');
    const emptyBox = document.getElementById('listingEmpty');
    if (seg && table) {
        const rows = Array.from(table.tBodies[0].rows);
        seg.querySelectorAll('button').forEach(btn => btn.addEventListener('click', () => {
            seg.querySelectorAll('button').forEach(b => b.classList.toggle('active', b === btn));
            const s = btn.dataset.status;
            let shown = 0;
            rows.forEach(r => { const ok = !s || r.dataset.status === s; r.style.display = ok ? '' : 'none'; if (ok) shown++; });
            table.style.display = shown ? '' : 'none';
            emptyBox.style.display = shown ? 'none' : 'block';
            if (!shown && rows.length) emptyBox.innerHTML = '<strong>Nothing in this view</strong>No listings with this status.';
        }));
    }

    /* ---------- Sliding gold pil behind the active tab ----------- */
    (function () {
        const tabs = $('.mk .tabs');
        if (!tabs) return;
        const ink = document.createElement('span');
        ink.className = 'tab-ink';
        tabs.insertBefore(ink, tabs.firstChild);
        let first = true;
        function place() {
            const a = $('.tab-btn.active', tabs);
            if (!a) return;
            if (first) { ink.style.transition = 'none'; }
            ink.style.width = a.offsetWidth + 'px';
            ink.style.transform = 'translateX(' + a.offsetLeft + 'px)';
            if (first) { void ink.offsetWidth; ink.style.transition = ''; first = false; }
            // Keep the active tab in view on narrow screens
            if (tabs.scrollWidth > tabs.clientWidth) a.scrollIntoView({ inline: 'center', block: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
        }
        $$('.tab-btn', tabs).forEach(b => new MutationObserver(place).observe(b, { attributes: true, attributeFilter: ['class'] }));
        window.addEventListener('resize', place);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(place);
        place();
    })();

    /* ---------- 3D tilt + spotlight on cards (mouse only) ---------- */
    if (fine && !reduce) {
        $$('.mk-card').forEach(card => {
            card.addEventListener('pointermove', (e) => {
                if (e.pointerType !== 'mouse') return;
                const r = card.getBoundingClientRect();
                const px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
                card.style.setProperty('--mx', (px * 100) + '%');
                card.style.setProperty('--my', (py * 100) + '%');
                card.classList.add('tilting');
                card.style.transform = 'perspective(1200px) rotateX(' + ((py - .5) * -4.5).toFixed(2) + 'deg) rotateY(' + ((px - .5) * 5.5).toFixed(2) + 'deg) translateY(-4px)';
            });
            card.addEventListener('pointerleave', () => {
                card.classList.remove('tilting');
                card.style.transform = '';
            });
        });
    }

    /* ---------- Count-ups ---------- */
    function countUp(el, to, ms, suffix) {
        suffix = suffix || '';
        if (reduce || to === 0) { el.textContent = to + suffix; return; }
        const t0 = performance.now();
        (function step(now) {
            const p = clamp((now - t0) / ms, 0, 1), e = 1 - Math.pow(1 - p, 4);
            el.textContent = Math.round(to * e) + suffix;
            if (p < 1) requestAnimationFrame(step);
        })(t0);
    }

    /* ---------- Reveal on scroll (starts once the loader is gone) ---------- */
    let revealStarted = false;
    function startReveals() {
        if (revealStarted) return;
        revealStarted = true;

        $$('.mk-metric .cnt').forEach((el, i) => setTimeout(() => countUp(el, parseInt(el.dataset.to, 10) || 0, 1500), 350 + i * 90));

        if (!('IntersectionObserver' in window)) { $$('.mk-item').forEach(el => el.classList.add('in')); return; }
        let batch = 0, timer = null;
        const io = new IntersectionObserver((entries) => {
            entries.filter(e => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top || a.boundingClientRect.left - b.boundingClientRect.left).forEach(e => {
                const el = e.target;
                io.unobserve(el);
                el.style.setProperty('--d', (Math.min(batch, 6) * 0.09) + 's');
                batch++;
                el.classList.add('in');
                const pct = $('.mk-progress strong', el);
                if (pct) countUp(pct, parseInt(pct.textContent, 10) || 0, 1500, '%');
                setTimeout(() => el.style.removeProperty('--d'), 1500);
            });
            clearTimeout(timer);
            timer = setTimeout(() => { batch = 0; }, 160);
        }, { threshold: 0.12 });
        $$('.mk-item').forEach(el => io.observe(el));
    }

    function finishLoading() {
        mk.classList.remove('loading');
        startReveals();
    }

    /* ======================================================================
       LOADER: scattered characters search for each other, then lock into the word
       ====================================================================== */
    (function loader() {
        const box = document.getElementById('mkLoader');
        const cv = document.getElementById('mkLoaderCanvas');
        if (
            !box ||
            !cv ||
            reduce ||
            mk.classList.contains('skip-loader') ||
            !mk.classList.contains('loading')
        ) {
            if (box) box.hidden = true;
            finishLoading();
            return;
        }

        const ctx = cv.getContext('2d');
        const label = document.getElementById('mlLabel');
        const pctEl = document.getElementById('mlPct');
        const bar = document.getElementById('mlBar');

        const WORD = 'MARKET';
        const POOL = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789€$%#&+=<>/*§';
        const MIN_MS = 2600;      // never flash by, even on a fast connection
        const MAX_MS = 7500;      // never hang on a slow one
        const TAU = Math.PI * 2;

        let W = 0, H = 0, dpr = 1, gs = 10, parts = [], started = performance.now(), last = started;
        let ready = false, p = 0, shine = -1, shineStart = 0, finished = false, glow = 0;

        /* ----- When is the page actually ready? ----- */
        const waits = [];
        waits.push(new Promise(res => { if (document.readyState === 'complete') res(); else window.addEventListener('load', res, { once: true }); }));
        if (document.fonts && document.fonts.ready) waits.push(document.fonts.ready);
        waits.push(new Promise(res => {
            // Only the pictures that will be on screen first
            const imgs = $$('.tab-panel.active img').slice(0, 6);
            if (!imgs.length) return res();
            let left = imgs.length;
            const one = () => { if (--left <= 0) res(); };
            imgs.forEach(im => { if (im.complete) one(); else { im.addEventListener('load', one, { once: true }); im.addEventListener('error', one, { once: true }); } });
        }));
        Promise.race([Promise.all(waits), new Promise(res => setTimeout(res, MAX_MS))]).then(() => { ready = true; });

        /* ----- Build the target shape from the word ----- */
        function build() {
            const r = box.getBoundingClientRect();
            dpr = Math.min(2, window.devicePixelRatio || 1);
            W = Math.max(280, r.width); H = Math.max(300, r.height);
            cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            const fs = Math.min(W * 0.2, H * 0.4, 250);
            const off = document.createElement('canvas');
            off.width = Math.round(W); off.height = Math.round(H);
            const o = off.getContext('2d', { willReadFrequently: true });
            o.font = '800 ' + fs + 'px Manrope, "Helvetica Neue", Arial, sans-serif';
            o.textAlign = 'center'; o.textBaseline = 'middle'; o.fillStyle = '#fff';
            const cy = H * 0.44;
            o.fillText(WORD, W / 2, cy);

            let step = clamp(Math.round(fs / 16), 6, 12), pts = [];
            for (let tries = 0; tries < 4; tries++) {
                pts = [];
                const data = o.getImageData(0, 0, off.width, off.height).data;
                for (let y = step / 2; y < off.height; y += step) {
                    for (let x = step / 2; x < off.width; x += step) {
                        if (data[((y | 0) * off.width + (x | 0)) * 4 + 3] > 140) pts.push([x, y]);
                    }
                }
                if (pts.length <= 950) break;
                step += 2;
            }
            gs = step * 1.02;

            // Shuffle so neighbours in the word start far apart
            for (let i = pts.length - 1; i > 0; i--) { const j = (Math.random() * (i + 1)) | 0; [pts[i], pts[j]] = [pts[j], pts[i]]; }

            const decoys = Math.round(pts.length * 0.34);
            const next = [];
            for (let i = 0; i < pts.length + decoys; i++) {
                const real = i < pts.length;
                const old = parts[i];
                const t = real ? pts[i] : [Math.random() * W, Math.random() * H];
                next.push({
                    x: old ? old.x : Math.random() * W, y: old ? old.y : Math.random() * H,
                    vx: old ? old.vx : (Math.random() - .5) * 60, vy: old ? old.vy : (Math.random() - .5) * 60,
                    tx: t[0], ty: t[1], real,
                    ch: POOL[(Math.random() * POOL.length) | 0], fin: WORD[i % WORD.length],
                    next: 0, locked: false, a: real ? 1 : 0.55, ph: Math.random() * TAU
                });
            }
            parts = next;
        }

        const ease = (t) => t < .5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
        const mix = (a, b, t) => Math.round(a + (b - a) * t);

        function frame(now) {
            if (finished) return;
            const dt = Math.min(0.05, (now - last) / 1000); last = now;
            const el = now - started;

            // Progress: eased by time while loading, finishes only when the page is ready
            const timed = ease(clamp(el / MIN_MS, 0, 1)) * 0.86;
            if (ready && el >= MIN_MS) p += (1 - p) * Math.min(1, dt * 3.6);
            else p = Math.max(p, timed) * 1;
            if (ready && el >= MIN_MS && p > 0.995) p = 1;

            ctx.clearRect(0, 0, W, H);

            // Soft glow behind the word as it forms
            const lockedFrac = parts.length ? parts.filter(q => q.real && q.locked).length / Math.max(1, parts.filter(q => q.real).length) : 0;
            glow += (lockedFrac - glow) * Math.min(1, dt * 4);
            if (glow > 0.02) {
                const g = ctx.createRadialGradient(W / 2, H * 0.44, 10, W / 2, H * 0.44, Math.max(W, H) * 0.45);
                g.addColorStop(0, 'rgba(198,161,91,' + (0.16 * glow).toFixed(3) + ')');
                g.addColorStop(1, 'rgba(198,161,91,0)');
                ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            }

            const k = 0.3 + 70 * p * p * p;          // pull toward the target
            const damp = 0.9 + 9.5 * p;              // friction
            const wander = 1100 * Math.pow(1 - p, 1.4);
            const swirl = 160 * (1 - p);

            // Physics
            for (let i = 0; i < parts.length; i++) {
                const c = parts[i];
                if (c.locked) continue;
                let ax = (Math.random() - .5) * wander, ay = (Math.random() - .5) * wander;
                if (c.real) {
                    const dx = c.tx - c.x, dy = c.ty - c.y, d = Math.hypot(dx, dy) || 1;
                    ax += dx * k - (dy / d) * swirl; ay += dy * k + (dx / d) * swirl;
                    c.vx += ax * dt; c.vy += ay * dt;
                    const f = Math.exp(-damp * dt); c.vx *= f; c.vy *= f;
                    c.x += c.vx * dt; c.y += c.vy * dt;
                    c.d = d;
                    if (p > 0.9 && d < 1.2 && Math.hypot(c.vx, c.vy) < 40) { c.x = c.tx; c.y = c.ty; c.locked = true; }
                } else {
                    c.vx += ax * dt; c.vy += ay * dt;
                    const f = Math.exp(-1.4 * dt); c.vx *= f; c.vy *= f;
                    c.x += c.vx * dt; c.y += c.vy * dt;
                    if (c.x < -20) c.x = W + 20; else if (c.x > W + 20) c.x = -20;
                    if (c.y < -20) c.y = H + 20; else if (c.y > H + 20) c.y = -20;
                    if (p > 0.7) c.a = Math.max(0, c.a - dt * 1.4);
                }
                if (now > c.next) { c.ch = POOL[(Math.random() * POOL.length) | 0]; c.next = now + 45 + Math.random() * 120; }
            }

            // Threads between characters that are close, as if they are finding each other
            if (p < 0.97) {
                const n = Math.min(parts.length, 150), reach = 78;
                ctx.lineWidth = 1;
                for (let i = 0; i < n; i++) {
                    const a = parts[i];
                    for (let j = i + 1; j < n; j++) {
                        const b = parts[j], dx = a.x - b.x, dy = a.y - b.y, d2 = dx * dx + dy * dy;
                        if (d2 < reach * reach) {
                            const al = (1 - Math.sqrt(d2) / reach) * 0.22 * (1 - p);
                            ctx.strokeStyle = 'rgba(234,208,143,' + al.toFixed(3) + ')';
                            ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
                        }
                    }
                }
            }

            // Draw the characters
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = '700 ' + gs.toFixed(1) + 'px ui-monospace, "SF Mono", Menlo, Consolas, monospace';
            const sx = shine >= 0 ? W * (-0.2 + 1.4 * clamp((now - shineStart) / 1000, 0, 1)) : -9999;
            for (let i = 0; i < parts.length; i++) {
                const c = parts[i];
                if (c.a <= 0.01) continue;
                let near = c.real ? clamp(1 - (c.d || 400) / 140, 0, 1) * clamp(p * 1.4, 0, 1) : 0;
                if (c.locked) near = 1;
                let ch = c.ch;
                if (c.real && ((c.d !== undefined && c.d < 16 && p > 0.55) || c.locked)) ch = (c.locked && Math.random() < 0.012) ? POOL[(Math.random() * POOL.length) | 0] : c.fin;
                const tw = 0.75 + 0.25 * Math.sin(now / 260 + c.ph);
                let r = mix(120, 234, near), g = mix(132, 208, near), b = mix(158, 143, near);
                let alpha = (c.real ? (0.32 + 0.68 * near) : 0.4) * c.a * (c.locked ? tw : 1);
                let scale = 1;
                if (shine >= 0 && c.real) {
                    const hit = Math.exp(-Math.pow((c.x - sx) / (W * 0.07), 2));
                    r = mix(r, 255, hit); g = mix(g, 247, hit); b = mix(b, 214, hit);
                    alpha = Math.min(1, alpha + hit * 0.6); scale = 1 + hit * 0.25;
                }
                ctx.fillStyle = 'rgba(' + r + ',' + g + ',' + b + ',' + alpha.toFixed(3) + ')';
                if (scale !== 1) { ctx.save(); ctx.translate(c.x, c.y); ctx.scale(scale, scale); ctx.fillText(ch, 0, 0); ctx.restore(); }
                else ctx.fillText(ch, c.x, c.y);
            }

            // Readouts
            const pct = Math.round(p * 100);
            pctEl.textContent = pct + '%';
            bar.style.width = pct + '%';
            label.textContent = p < 0.3 ? 'Scanning listings' : p < 0.6 ? 'Aligning prices' : p < 0.95 ? 'Gathering opportunities' : 'Market ready';

            // Everything found its place: one last sweep of light, then dissolve
            if (p >= 1 && shine < 0 && lockedFrac > 0.985) { shine = 1; shineStart = now; }
            if (shine >= 0 && now - shineStart > 1050 && !finished) { finished = true; dissolve(); return; }

            requestAnimationFrame(frame);
        }

        function dissolve() {
            box.classList.add('done');
            finishLoading();
            setTimeout(() => { box.hidden = true; }, 1000);
        }

        let rt;
        window.addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { if (!finished) { build(); parts.forEach(c => c.locked = false); } }, 150); });
        window.addEventListener('pageshow', (e) => { if (e.persisted && !finished) { finished = true; box.hidden = true; finishLoading(); } });
        // Safety net if animation frames are throttled (background tab)
        setTimeout(() => { if (!finished) { finished = true; box.hidden = true; finishLoading(); } }, MAX_MS + 4000);

        const go = () => { build(); started = last = performance.now(); requestAnimationFrame(frame); };
        if (document.fonts && document.fonts.load) {
            Promise.race([document.fonts.load('800 100px Manrope'), new Promise(r => setTimeout(r, 600))]).then(go, go);
        } else go();
    })();

})();
</script>

@endpush