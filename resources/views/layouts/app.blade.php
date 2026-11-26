<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B1220">
    <title>@yield('title', 'Dashboard') — Saturn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/tab.png') }}">

    {{-- Apply the saved sidebar state before first paint, so there is no flash. --}}
    <script>
        try { if (localStorage.getItem('saturn.sidebar') === 'collapsed') document.documentElement.classList.add('sb-collapsed'); } catch (e) {}
    </script>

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
            --card-border: rgba(255, 255, 255, 0.06);
            --red: #f87171;
            --red-dim: rgba(248, 113, 113, 0.12);
            --green: #4ade80;
            --green-dim: rgba(74, 222, 128, 0.12);
            --sb-w: 268px;
            --ease: cubic-bezier(.4, 0, .2, 1);
            --ease-out: cubic-bezier(.2, .8, .2, 1);
        }
        html.sb-collapsed { --sb-w: 76px; }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }

        body {
            font-family: 'Manrope', system-ui, sans-serif;
            background: var(--midnight);
            color: var(--ivory);
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; text-decoration: none; }
        button { font-family: inherit; }
        ::selection { background: var(--gold-dim); color: var(--ivory); }
        :focus-visible { outline: 2px solid var(--gold-border); outline-offset: 2px; }

        .skip-link { position: absolute; left: -9999px; top: 8px; background: var(--gold); color: var(--midnight); padding: 8px 14px; border-radius: 8px; font-weight: 700; font-size: .82rem; z-index: 500; }
        .skip-link:focus { left: 8px; }

        .icon { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; vertical-align: middle; flex-shrink: 0; }

        /* ---------- Ambient background ---------- */
        .bg-aurora {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background:
                radial-gradient(900px 600px at 92% -10%, rgba(198, 161, 91, .09), transparent 60%),
                radial-gradient(800px 700px at -5% 105%, rgba(70, 95, 175, .11), transparent 60%);
        }
        #bgStars { position: fixed; inset: 0; z-index: 0; pointer-events: none; opacity: .75; }
        .cursor-glow {
            position: fixed; left: 0; top: 0; width: 520px; height: 520px; border-radius: 50%;
            pointer-events: none; z-index: 0; opacity: 0;
            background: radial-gradient(circle, rgba(198, 161, 91, .08), transparent 62%);
            transition: transform .45s var(--ease-out), opacity .6s;
        }
        .cursor-glow.on { opacity: 1; }

        .nav-progress {
            position: fixed; top: 0; left: 0; width: 100%; height: 2px; z-index: 450;
            transform-origin: left; transform: scaleX(0); opacity: 0; pointer-events: none;
            background: linear-gradient(90deg, var(--gold), var(--gold-bright));
            box-shadow: 0 0 14px rgba(198, 161, 91, .7);
        }
        .nav-progress.load { animation: sweep .9s var(--ease-out) both; }
        .nav-progress.go { opacity: 1; transform: scaleX(.82); transition: transform 2.4s cubic-bezier(.1, .7, .2, 1), opacity .1s; }
        @keyframes sweep {
            0% { transform: scaleX(0); opacity: 1; }
            70% { transform: scaleX(1); opacity: 1; }
            100% { transform: scaleX(1); opacity: 0; }
        }

        /* ---------- Entrance motion ---------- */
        @keyframes rise { from { opacity: 0; transform: translate3d(0, 18px, 0); } to { opacity: 1; transform: none; } }
        @keyframes slide-in { from { opacity: 0; transform: translate3d(-12px, 0, 0); } to { opacity: 1; transform: none; } }
        @keyframes bar-in { from { transform: scaleY(0); } to { transform: scaleY(1); } }
        @keyframes grow { from { clip-path: inset(0 100% 0 0); } to { clip-path: inset(0 0 0 0); } }
        @keyframes pop { 0% { transform: scale(1); } 40% { transform: scale(1.35); } 100% { transform: scale(1); } }

        .content > * { animation: rise .7s var(--ease-out) backwards; }
        .content > *:nth-child(2) { animation-delay: .06s; }
        .content > *:nth-child(3) { animation-delay: .12s; }
        .content > *:nth-child(4) { animation-delay: .18s; }
        .content > *:nth-child(5) { animation-delay: .24s; }
        .content > *:nth-child(n+6) { animation-delay: .3s; }

        .grid > *, .tab-panel.active > *, .card > .list-row, .card tbody tr { animation: rise .7s var(--ease-out) backwards; }
        .grid > *:nth-child(1) { animation-delay: .12s; }
        .grid > *:nth-child(2) { animation-delay: .19s; }
        .grid > *:nth-child(3) { animation-delay: .26s; }
        .grid > *:nth-child(4) { animation-delay: .33s; }
        .grid > *:nth-child(n+5) { animation-delay: .4s; }
        .card > .list-row:nth-of-type(1), .card tbody tr:nth-child(1) { animation-delay: .2s; }
        .card > .list-row:nth-of-type(2), .card tbody tr:nth-child(2) { animation-delay: .26s; }
        .card > .list-row:nth-of-type(3), .card tbody tr:nth-child(3) { animation-delay: .32s; }
        .card > .list-row:nth-of-type(4), .card tbody tr:nth-child(4) { animation-delay: .38s; }
        .card > .list-row:nth-of-type(n+5), .card tbody tr:nth-child(n+5) { animation-delay: .44s; }

        .progress-fill, .allocation-fill { animation: grow 1.3s var(--ease-out) .35s backwards; }
        .topbar h1 { animation: slide-in .7s var(--ease-out) .1s backwards; }

        html.leaving .content { opacity: 0; transform: translateY(-8px); transition: opacity .16s ease, transform .16s ease; }

/* ---------- Pagination ---------- */

nav[role="navigation"] {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    width: 100%;
    padding: 16px 0;
    font-size: 0.82rem;
    color: var(--slate);
}

nav[role="navigation"] > div {
    display: flex;
    align-items: center;
    gap: 6px;
}

nav[role="navigation"] a,
nav[role="navigation"] span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    min-height: 36px;
    border-radius: 8px;
    background: transparent;
    color: var(--ivory);
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
}

nav[role="navigation"] a:hover {
    border-color: var(--gold-border);
    background: var(--gold-dim);
    color: var(--gold);
}

nav[role="navigation"] span[aria-current="page"] {
    border-color: var(--gold-border);
    background: var(--gold-dim);
    color: var(--gold);
}

nav[role="navigation"] span[aria-disabled="true"] {
    color: var(--slate);
    opacity: 0.5;
}

nav[role="navigation"] svg {
    width: 16px !important;
    height: 16px !important;
    max-width: 16px;
    max-height: 16px;
    flex-shrink: 0;
}

nav[role="navigation"] p {
    margin: 0;
    color: var(--slate);
    font-size: 0.8rem;
}

@media (max-width: 560px) {
    nav[role="navigation"] {
        justify-content: center;
    }

    nav[role="navigation"] > div {
        justify-content: center;
        flex-wrap: wrap;
    }
}


        /* ---------- App shell ---------- */
        .app-shell { display: flex; min-height: 100vh; position: relative; z-index: 1; }

        .sidebar {
            width: var(--sb-w);
            flex-shrink: 0;
            border-right: 1px solid var(--card-border);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 30;
            background: rgba(9, 15, 28, .78);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            transition: width .22s var(--ease);
        }
        .sidebar::after {
            content: ''; position: absolute; top: 0; right: -1px; bottom: 0; width: 1px; pointer-events: none;
            background: linear-gradient(180deg, transparent, rgba(198, 161, 91, .45) 30%, transparent 70%);
            opacity: .55;
        }

        .sidebar-logo {
            height: 72px; flex-shrink: 0;
            display: flex; align-items: center; gap: 12px;
            padding: 0 22px;
            border-bottom: 1px solid var(--card-border);
            overflow: hidden;
        }
        .sidebar-logo img:first-child { height: 34px; width: auto; flex-shrink: 0; transition: transform .6s var(--ease-out), filter .4s; }
        .sidebar-logo:hover img:first-child { transform: rotate(-12deg) scale(1.08); filter: drop-shadow(0 0 10px rgba(198, 161, 91, .55)); }
        .sidebar-logo img.logo-text { max-width: 140px; height: auto; }

        .sidebar-nav { flex: 1; overflow-y: auto; overflow-x: hidden; padding: 20px 14px; scrollbar-width: thin; scrollbar-color: var(--card-border) transparent; }

        .nav-section { margin-bottom: 4px; animation: slide-in .6s var(--ease-out) backwards; }
        .nav-section:nth-child(1) { animation-delay: .05s; }
        .nav-section:nth-child(2) { animation-delay: .1s; }
        .nav-section:nth-child(3) { animation-delay: .15s; }
        .nav-section:nth-child(4) { animation-delay: .2s; }
        .nav-section:nth-child(5) { animation-delay: .25s; }
        .nav-section:nth-child(6) { animation-delay: .3s; }
        .nav-section:nth-child(n+7) { animation-delay: .35s; }
        .nav-row { display: flex; align-items: center; position: relative; }

        .nav-link {
            position: relative;
            flex: 1; min-width: 0;
            display: flex; align-items: center; gap: 14px;
            height: 42px; padding: 0 14px;
            border-radius: 10px;
            font-size: .88rem; font-weight: 600;
            color: var(--slate);
            white-space: nowrap;
            transition: background .15s, color .15s, box-shadow .3s;
        }
        .nav-link .icon { width: 19px; height: 19px; transition: transform .3s var(--ease-out); }
        .nav-link:hover { background: var(--card-bg); color: var(--ivory); }
        .nav-link:hover .icon { transform: scale(1.14); }
        .nav-link.active { color: var(--gold-bright); background: linear-gradient(90deg, rgba(198, 161, 91, .2), rgba(198, 161, 91, .08)); box-shadow: inset 0 0 0 1px rgba(198, 161, 91, .18), 0 0 26px rgba(198, 161, 91, .08); }
        .nav-link.active .icon { filter: drop-shadow(0 0 6px rgba(198, 161, 91, .6)); }
        .nav-link.active::before { content: ''; position: absolute; left: -14px; top: 10px; bottom: 10px; width: 3px; border-radius: 0 3px 3px 0; background: var(--gold); box-shadow: 0 0 14px var(--gold); transform-origin: center; animation: bar-in .6s var(--ease-out) .25s backwards; }

        .nav-chev {
            position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
            width: 30px; height: 30px; border: 0; background: transparent; color: var(--slate);
            border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: color .15s, background .15s;
        }
        .nav-chev:hover { color: var(--ivory); background: var(--card-bg); }
        .nav-chev .icon { width: 15px; height: 15px; transition: transform .2s var(--ease); }
        .nav-section.open .nav-chev .icon { transform: rotate(180deg); }

        .nav-subs { display: none; margin: 2px 0 8px 27px; padding-left: 14px; border-left: 1px solid var(--card-border); }
        .nav-section.open .nav-subs { display: block; animation: rise .35s var(--ease-out) backwards; }
        .nav-sublink {
            display: block; padding: 7px 12px; border-radius: 8px;
            font-size: .82rem; font-weight: 500; color: var(--slate);
            transition: color .15s, background .15s, padding-left .2s var(--ease-out);
        }
        .nav-sublink:hover { color: var(--ivory); background: var(--card-bg); padding-left: 16px; }
        .nav-sublink.active { color: var(--gold); font-weight: 600; }

        .sidebar-footer { flex-shrink: 0; border-top: 1px solid var(--card-border); padding: 16px 14px; }
        .hint-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 14px; padding: 8px 10px; border: 1px dashed var(--card-border); border-radius: 10px; font-size: .74rem; color: var(--slate); cursor: pointer; background: transparent; width: 100%; transition: border-color .2s, color .2s; }
        .hint-row:hover { border-color: var(--gold-border); color: var(--ivory); }
        .user-chip { display: flex; align-items: center; gap: 12px; padding: 4px 6px; position: relative; }
        .avatar {
            width: 36px; height: 36px; border-radius: 50%;
            background: radial-gradient(circle at 30% 25%, rgba(234, 208, 143, .4), var(--gold-dim));
            color: var(--gold-bright);
            box-shadow: 0 0 0 1px var(--gold-border), 0 0 18px rgba(198, 161, 91, .18);
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: .85rem; flex-shrink: 0;
        }
        .user-chip .meta { overflow: hidden; min-width: 0; }
        .user-chip .name { font-size: .85rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-chip .email { font-size: .73rem; color: var(--slate); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .logout-form { margin-top: 12px; }
        .logout-btn {
            position: relative;
            width: 100%; height: 40px; display: flex; align-items: center; justify-content: center; gap: 10px;
            background: transparent; border: 1px solid var(--card-border);
            color: var(--slate); border-radius: 10px; font-size: .82rem;
            font-weight: 600; cursor: pointer; transition: border-color .15s, color .15s, background .15s;
        }
        .logout-btn .icon { width: 16px; height: 16px; }
        .logout-btn:hover { border-color: rgba(248,113,113,.4); color: var(--red); background: var(--red-dim); }

        /* Collapsed sidebar */
html.sb-collapsed .sidebar-nav {
    overflow: visible;
    padding-left: 12px;
    padding-right: 12px;
}

html.sb-collapsed .sidebar-logo {
    justify-content: center;
    padding: 0;
}

html.sb-collapsed .logo-text,
html.sb-collapsed .nav-link .label,
html.sb-collapsed .nav-chev,
html.sb-collapsed .nav-subs,
html.sb-collapsed .user-chip .meta,
html.sb-collapsed .logout-btn .label,
html.sb-collapsed .hint-row {
    display: none;
}

/* Critical fix: hide submenus even when their section is open. */
html.sb-collapsed .nav-section.open .nav-subs {
    display: none;
}

html.sb-collapsed .nav-link {
    justify-content: center;
    padding: 0;
}

html.sb-collapsed .nav-link.active::before {
    left: -12px;
}

html.sb-collapsed .user-chip {
    justify-content: center;
    padding: 4px 0;
}
        /* Tooltips (collapsed only) */
        [data-label]::after {
            content: attr(data-label);
            position: absolute; left: calc(100% + 14px); top: 50%; transform: translateY(-50%) translateX(-4px);
            background: #141c2e; color: var(--ivory); border: 1px solid var(--card-border);
            padding: 6px 10px; border-radius: 8px; font-size: .78rem; font-weight: 600; white-space: nowrap;
            opacity: 0; pointer-events: none; transition: opacity .12s, transform .12s; display: none; z-index: 50;
        }
        html.sb-collapsed [data-label]::after { display: block; }
        html.sb-collapsed [data-label]:hover::after,
        html.sb-collapsed [data-label]:focus-visible::after { opacity: 1; transform: translateY(-50%); }

        .main-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }

        .topbar {
            height: 72px; flex-shrink: 0; display: flex; align-items: center;
            justify-content: space-between; padding: 0 32px; gap: 16px;
            border-bottom: 1px solid var(--card-border);
            position: sticky; top: 0; background: rgba(11, 18, 32, 0.6);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); z-index: 10;
            transition: background .3s, box-shadow .3s, border-color .3s;
        }
        .topbar.scrolled { background: rgba(11, 18, 32, 0.88); border-bottom-color: rgba(198, 161, 91, .18); box-shadow: 0 10px 40px rgba(0, 0, 0, .3); }
        .topbar-left { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .topbar h1 { font-size: 1.05rem; font-weight: 700; letter-spacing: -.01em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .sb-toggle {
            width: 36px; height: 36px; border-radius: 9px; border: 1px solid var(--card-border);
            background: transparent; color: var(--slate); cursor: pointer;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            transition: color .15s, border-color .15s;
        }
        .sb-toggle:hover { color: var(--ivory); border-color: var(--slate); }

        .topbar-date { font-size: .78rem; font-weight: 600; color: var(--slate); white-space: nowrap; padding-right: 4px; }

        .topbar-search { position: relative; display: flex; align-items: center; }
        .topbar-search .icon { position: absolute; left: 12px; color: var(--slate); pointer-events: none; }
        .topbar-search input {
            background: rgba(0, 0, 0, 0.25); border: 1px solid var(--card-border);
            border-radius: 9px; padding: 9px 12px 9px 36px; color: var(--ivory);
            font-family: inherit; font-size: .85rem; width: 240px; outline: none; transition: border-color .15s, width .2s var(--ease), box-shadow .3s;
        }
        .topbar-search input:focus { border-color: var(--gold-border); width: 300px; box-shadow: 0 0 0 4px rgba(198, 161, 91, .08); }
        .topbar-search input::placeholder { color: var(--slate); }

        .topbar-actions { display: flex; align-items: center; gap: 12px; }

        .icon-btn-round {
            width: 36px; height: 36px; border-radius: 9px; border: 1px solid var(--card-border);
            background: transparent; display: flex; align-items: center; justify-content: center;
            color: var(--slate); cursor: pointer; transition: color .15s, border-color .15s;
        }
        .icon-btn-round:hover { color: var(--ivory); border-color: var(--slate); }

        .jump-btn { width: auto; padding: 0 10px; gap: 8px; font-size: .74rem; font-weight: 600; }

        kbd {
            font-family: inherit; font-size: .68rem; font-weight: 700; line-height: 1; color: var(--muted);
            padding: 4px 6px; border-radius: 6px; border: 1px solid var(--card-border); background: rgba(255, 255, 255, .04);
        }

        .content { padding: 36px 40px; max-width: 1240px; width: 100%; margin: 0 auto; flex: 1; }

        /* ---------- Shared components ---------- */
        .card {
            position: relative;
            background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 14px; padding: 24px;
            transition: border-color .3s, box-shadow .4s, transform .4s var(--ease-out);
        }
        .card::before {
            content: ''; position: absolute; top: -1px; left: 14%; right: 14%; height: 1px; pointer-events: none;
            background: linear-gradient(90deg, transparent, rgba(198, 161, 91, .5), transparent); opacity: .5;
            transition: opacity .3s, left .4s var(--ease-out), right .4s var(--ease-out);
        }
        .card:hover {
            border-color: rgba(198, 161, 91, .26);
            background-image: radial-gradient(420px circle at var(--mx, 50%) var(--my, 50%), rgba(198, 161, 91, .09), transparent 60%);
        }
        .card:hover::before { opacity: 1; left: 4%; right: 4%; }
        .grid-3 > .card:hover, .grid-4 > .card:hover { transform: translateY(-3px); box-shadow: 0 18px 50px rgba(0, 0, 0, .35), 0 0 40px rgba(198, 161, 91, .05); }

        .grid { display: grid; gap: 20px; }
        .grid-2 { grid-template-columns: 1fr 1fr; }
        .grid-3 { grid-template-columns: repeat(3, 1fr); }
        .grid-4 { grid-template-columns: repeat(4, 1fr); }

        .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; gap: 12px; flex-wrap: wrap; }
        .section-title { font-size: 1.02rem; font-weight: 700; margin-bottom: 16px; }
        .card-header .section-title { margin-bottom: 0; }
        .link-muted { font-size: 0.82rem; color: var(--gold); font-weight: 600; display: inline-flex; align-items: center; gap: 4px; transition: color .2s, gap .2s var(--ease-out); }
        .link-muted:hover { color: var(--gold-bright); gap: 8px; }

        .stat-label { font-size: 0.76rem; color: var(--slate); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.05em; }
        .stat-value { font-size: 1.35rem; font-weight: 700; font-variant-numeric: tabular-nums; }

        .badge { display: inline-flex; align-items: center; gap: 4px; font-size: 0.76rem; font-weight: 700; padding: 3px 9px; border-radius: 100px; }
        .badge.positive { background: var(--green-dim); color: var(--green); }
        .badge.negative { background: var(--red-dim); color: var(--red); }
        .badge.neutral { background: var(--gold-dim); color: var(--gold); }
        .badge.muted { background: var(--card-bg); color: var(--slate); border: 1px solid var(--card-border); }

        .positive { color: var(--green); }
        .negative { color: var(--red); }
        .muted { color: var(--slate); }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--slate); padding: 10px 12px; border-bottom: 1px solid var(--card-border); }
        td { padding: 14px 12px; border-bottom: 1px solid var(--card-border); font-size: 0.88rem; }
        tr:last-child td { border-bottom: none; }
        tr.row-link { cursor: pointer; transition: background .15s; }
        tr.row-link:hover { background: linear-gradient(90deg, rgba(198, 161, 91, .07), var(--card-bg)); }

        .btn {
            position: relative; overflow: hidden;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 20px; border-radius: 9px; font-size: 0.87rem; font-weight: 700;
            cursor: pointer; border: none; transition: transform .15s, box-shadow .15s, border-color .15s, color .15s, background .15s;
        }
        .btn-gold { background: var(--gold); color: var(--midnight); }
        .btn-gold::after {
            content: ''; position: absolute; top: 0; left: -80%; width: 55%; height: 100%; pointer-events: none;
            background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .5), transparent);
            transform: skewX(-20deg); transition: left .7s var(--ease-out);
        }
        .btn-gold:hover { transform: translateY(-1px); box-shadow: 0 8px 22px rgba(198, 161, 91, 0.3); }
        .btn-gold:hover::after { left: 130%; }
        .btn:active { transform: translateY(0) scale(.98); }
        .btn-outline { background: transparent; color: var(--ivory); border: 1px solid var(--card-border); }
        .btn-outline:hover { border-color: var(--slate); }
        .btn-danger-outline { background: transparent; color: var(--red); border: 1px solid rgba(248, 113, 113, 0.3); }
        .btn-danger-outline:hover { background: var(--red-dim); }
        .btn-sm { padding: 8px 14px; font-size: 0.78rem; }
        .btn-block { width: 100%; }
        .btn:disabled { opacity: .45; cursor: not-allowed; }

        .tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--card-border); margin-bottom: 24px; overflow-x: auto; scrollbar-width: none; }
        .tabs::-webkit-scrollbar { display: none; }
        .tab-btn { padding: 12px 16px; font-size: 0.86rem; font-weight: 600; color: var(--slate); background: none; border: none; cursor: pointer; border-bottom: 2px solid transparent; white-space: nowrap; transition: color .15s, border-color .25s; }
        .tab-btn:hover { color: var(--ivory); }
        .tab-btn.active { color: var(--gold); border-bottom-color: var(--gold); text-shadow: 0 0 18px rgba(198, 161, 91, .45); }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        .list-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--card-border); }
        .list-row:last-child { border-bottom: none; }
        .list-row .primary { font-weight: 700; font-size: 0.9rem; }
        .list-row .secondary { font-size: 0.78rem; color: var(--slate); margin-top: 2px; }
        .list-row .value { font-weight: 700; font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }

        .progress-track { height: 6px; border-radius: 3px; background: var(--card-border); overflow: hidden; margin: 10px 0; }
        .progress-fill { height: 100%; background: linear-gradient(90deg, var(--gold), var(--gold-bright)); border-radius: 3px; box-shadow: 0 0 12px rgba(198, 161, 91, .5); }

        .allocation-row { margin-bottom: 14px; }
        .allocation-row:last-child { margin-bottom: 0; }
        .allocation-row .top { display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 6px; }
        .allocation-bar { height: 8px; border-radius: 4px; background: var(--card-border); overflow: hidden; }
        .allocation-fill { height: 100%; background: linear-gradient(90deg, var(--gold), var(--gold-bright)); }

        .filter-bar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 24px; align-items: center; }
        .filter-group-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--slate); margin-right: 2px; }
        .filter-chip, .chip {
            padding: 7px 14px; border-radius: 100px; border: 1px solid var(--card-border);
            background: transparent; color: var(--slate); font-size: 0.8rem; font-weight: 600;
            cursor: pointer; transition: border-color .15s, color .15s, background .15s, transform .15s;
        }
        .filter-chip:hover, .chip:hover { color: var(--ivory); border-color: rgba(255, 255, 255, .16); }
        .filter-chip:active, .chip:active { transform: scale(.95); }
        .filter-chip.active, .chip.active { border-color: var(--gold-border); color: var(--gold); background: var(--gold-dim); }

        .watch-toggle { background: none; border: none; cursor: pointer; padding: 4px; color: var(--slate); }
        .watch-toggle .icon { fill: none; stroke: var(--slate); transition: fill .2s, stroke .2s; }
        .watch-toggle.is-active .icon { fill: var(--gold); stroke: var(--gold); animation: pop .45s var(--ease-out); filter: drop-shadow(0 0 6px rgba(198, 161, 91, .6)); }

        /* Chart (legacy pages) */
        .chart-card .chart-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; flex-wrap: wrap; gap: 12px; }
        .chart-svg { width: 100%; height: auto; display: block; margin-top: 12px; }
        .chart-svg [data-range] { display: none; }
        .chart-svg [data-range].range-active { display: block; }

        .disclaimer-box { font-size: 0.78rem; color: var(--slate); background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 10px; padding: 12px 14px; margin-top: 16px; }

        /* ---------- Jump palette ---------- */
        .cmdk {
            position: fixed; inset: 0; z-index: 600; display: flex; justify-content: center; align-items: flex-start; padding: 14vh 16px 16px;
            visibility: hidden; opacity: 0; transition: opacity .2s, visibility 0s .2s;
        }
        .cmdk.open { visibility: visible; opacity: 1; transition: opacity .2s; }
        .cmdk-backdrop { position: absolute; inset: 0; background: rgba(5, 8, 16, .66); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); }
        .cmdk-panel {
            position: relative; width: 100%; max-width: 560px; overflow: hidden;
            background: rgba(15, 23, 41, .97); border: 1px solid var(--gold-border); border-radius: 16px;
            box-shadow: 0 40px 120px rgba(0, 0, 0, .6), 0 0 80px rgba(198, 161, 91, .08);
            transform: translateY(-12px) scale(.98); transition: transform .3s var(--ease-out);
        }
        .cmdk.open .cmdk-panel { transform: none; }
        .cmdk-input { display: flex; align-items: center; gap: 12px; padding: 16px 18px; border-bottom: 1px solid var(--card-border); }
        .cmdk-input .icon { color: var(--gold); }
        .cmdk-input input { flex: 1; min-width: 0; background: transparent; border: 0; outline: 0; color: var(--ivory); font-family: inherit; font-size: 1rem; }
        .cmdk-input input::placeholder { color: var(--slate); }
        .cmdk-list { list-style: none; max-height: 340px; overflow-y: auto; padding: 8px; scrollbar-width: thin; scrollbar-color: var(--card-border) transparent; }
        .cmdk-item { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 10px; cursor: pointer; color: var(--ivory); font-size: .9rem; font-weight: 600; }
        .cmdk-item .icon { color: var(--slate); }
        .cmdk-item .hint { margin-left: auto; font-size: .72rem; color: var(--slate); font-weight: 500; }
        .cmdk-item.active { background: var(--gold-dim); color: var(--gold-bright); }
        .cmdk-item.active .icon { color: var(--gold); }
        .cmdk-empty { padding: 28px 16px; text-align: center; color: var(--slate); font-size: .88rem; }
        .cmdk-foot { display: flex; gap: 18px; padding: 10px 16px; border-top: 1px solid var(--card-border); font-size: .72rem; color: var(--slate); }
        .cmdk-foot span { display: inline-flex; align-items: center; gap: 6px; }

        /* ---------- Mobile ---------- */
        .mobile-nav { display: none; }

        @media (max-width: 1180px) {
            .topbar-date { display: none; }
        }

        @media (max-width: 980px) {
            .sidebar { display: none; }
            .sb-toggle { display: none; }
            .cursor-glow { display: none; }
            .content { padding: 22px 16px 96px; }
            .grid-4 { grid-template-columns: repeat(2, 1fr); }
            .grid-3 { grid-template-columns: 1fr 1fr; }
            .grid-2 { grid-template-columns: 1fr; }
            .topbar { padding: 0 16px; height: 60px; }
            .topbar-search { display: none; }
            .jump-btn kbd, .jump-btn .jump-text { display: none; }
            .jump-btn { width: 36px; padding: 0; }
            .cmdk { padding-top: 10vh; }
            .mobile-nav {
                display: flex; position: fixed; bottom: 0; left: 0; right: 0; height: 66px;
                padding-bottom: env(safe-area-inset-bottom);
                background: rgba(11, 18, 32, 0.92); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
                border-top: 1px solid var(--card-border); z-index: 20;
            }
            .mobile-nav a { position: relative; flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; color: var(--slate); font-size: 0.62rem; font-weight: 600; transition: color .15s, transform .15s; }
            .mobile-nav a:active { transform: scale(.9); }
            .mobile-nav a .icon { width: 20px; height: 20px; transition: transform .3s var(--ease-out); }
            .mobile-nav a.active { color: var(--gold-bright); }
            .mobile-nav a.active .icon { transform: translateY(-2px); filter: drop-shadow(0 0 8px rgba(198, 161, 91, .7)); }
            .mobile-nav a.active::before { content: ''; position: absolute; top: 0; left: 28%; right: 28%; height: 2px; background: var(--gold); border-radius: 0 0 2px 2px; box-shadow: 0 0 14px var(--gold); }
        }

        @media (max-width: 560px) {
            .grid-4, .grid-3 { grid-template-columns: 1fr 1fr; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    // Navigation model, used by both the sidebar and the mobile bar.
    // Hardcoded: the route patterns under 'match' (asset/*, trade/*, secondary/*, listings/*, withdraw/*) are guesses.
    // Adjust them to your real URLs so the right section stays highlighted on those inner pages.
    $nav = [
        ['key' => 'home',      'label' => 'Home',      'short' => 'Home',      'icon' => 'home',      'href' => '/dashboard', 'match' => ['dashboard'], 'subs' => []],
        ['key' => 'portfolio', 'label' => 'Portfolio', 'short' => 'Portfolio', 'icon' => 'portfolio', 'href' => '/portfolio', 'match' => ['portfolio', 'portfolio/*', 'asset/*'],
            'subs' => ['overview' => 'Overview', 'holdings' => 'Holdings', 'allocation' => 'Allocation', 'performance' => 'Performance']],
        ['key' => 'market',    'label' => 'Market',    'short' => 'Market',    'icon' => 'market',    'href' => '/market',    'match' => ['market', 'market/*', 'trade/*', 'secondary/*', 'listings/*'],
            'subs' => ['discover' => 'Discover', 'secondary' => 'Secondary Market', 'watchlist' => 'Watchlist', 'my-listings' => 'My Listings']],
        ['key' => 'income',    'label' => 'Income',    'short' => 'Income',    'icon' => 'income',    'href' => '/income',    'match' => ['income', 'income/*'],
            'subs' => ['distributions' => 'Distributions', 'cashflow' => 'Cash Flow']],
        ['key' => 'activity',  'label' => 'Activity',  'short' => 'Activity',  'icon' => 'activity',  'href' => '/activity',  'match' => ['activity', 'activity/*'],
            'subs' => ['transactions' => 'Transactions', 'orders' => 'Orders']],
        ['key' => 'account',   'label' => 'Account',   'short' => 'Profile',   'icon' => 'account',   'href' => '/account',   'match' => ['account', 'account/*', 'withdraw', 'withdraw/*'],
            'subs' => ['profile' => 'Profile', 'verification' => 'Verification', 'bank' => 'Bank', 'security' => 'Security', 'documents' => 'Documents']],
        ['key' => 'assistant', 'label' => 'Saturn Intelligence', 'short' => 'AI', 'icon' => 'assistant', 'href' => '/assistant', 'match' => ['assistant', 'assistant/*'],
            'subs' => []],
    ];
    $nav = collect($nav)->map(function ($s) { $s['active'] = request()->is(...$s['match']); return $s; })->all();

    // Flat list for the "Jump to" palette (Ctrl/Cmd + K): every page and every section tab.
    $jump = [];
    foreach ($nav as $s) {
        $jump[] = ['label' => $s['label'], 'hint' => 'Page', 'href' => $s['href'], 'icon' => $s['icon']];
        foreach ($s['subs'] as $tab => $label) {
            $jump[] = ['label' => $s['label'] . ' › ' . $label, 'hint' => 'Section', 'href' => $s['href'] . '#' . $tab, 'icon' => $s['icon']];
        }
    }
@endphp

    <a href="#main" class="skip-link">Skip to content</a>

    <div class="bg-aurora" aria-hidden="true"></div>
    <canvas id="bgStars" aria-hidden="true"></canvas>
    <div class="cursor-glow" id="cursorGlow" aria-hidden="true"></div>
    <div class="nav-progress load" id="navProgress" aria-hidden="true"></div>

    <!-- Icon sprite: reused everywhere via <svg class="icon"><use href="#icon-x"/></svg> -->
    <svg style="display:none" aria-hidden="true">
        <symbol id="icon-home" viewBox="0 0 24 24"><path d="M4 11.5 12 4l8 7.5"/><path d="M6 10v9a1 1 0 0 0 1 1h3v-6h4v6h3a1 1 0 0 0 1-1v-9"/></symbol>
        <symbol id="icon-portfolio" viewBox="0 0 24 24"><path d="M4 20V4"/><path d="M4 20h16"/><rect x="7" y="12" width="3" height="8"/><rect x="12" y="8" width="3" height="12"/><rect x="17" y="15" width="3" height="5"/></symbol>
        <symbol id="icon-market" viewBox="0 0 24 24"><path d="M6 8h12l-1.2 11a1 1 0 0 1-1 .9H8.2a1 1 0 0 1-1-.9L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></symbol>
        <symbol id="icon-income" viewBox="0 0 24 24"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H18v3"/><path d="M4 7.5V17a2 2 0 0 0 2 2h12a1 1 0 0 0 1-1V9a1 1 0 0 0-1-1H6.5A2.5 2.5 0 0 1 4 7.5z"/><circle cx="15.5" cy="13.5" r="1"/></symbol>
        <symbol id="icon-activity" viewBox="0 0 24 24"><path d="M6 3h12v18l-2.5-1.8L13 21l-2.5-1.8L8 21l-2-1.8V3z"/><path d="M9 8h6M9 12h6M9 16h4"/></symbol>
        <symbol id="icon-account" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-4 3.2-6.5 7-6.5s7 2.5 7 6.5"/></symbol>
        <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M6.5 9a5.5 5.5 0 0 1 11 0c0 4.5 1.8 5.8 1.8 5.8H4.7S6.5 13.5 6.5 9z"/><path d="M10 18a2 2 0 0 0 4 0"/></symbol>
        <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M20 20l-4.8-4.8"/></symbol>
        <symbol id="icon-heart" viewBox="0 0 24 24"><path d="M12 20.2s-7.2-4.4-9.6-8.6C.7 8 3.2 4.6 6.6 4.6c2 0 3.3 1 5.4 3 2.1-2 3.4-3 5.4-3 3.4 0 5.9 3.4 4.2 7-2.4 4.2-9.6 8.6-9.6 8.6z"/></symbol>
        <symbol id="icon-chevron-right" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></symbol>
        <symbol id="icon-chevron-down" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></symbol>
        <symbol id="icon-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="icon-minus" viewBox="0 0 24 24"><path d="M5 12h14"/></symbol>
        <symbol id="icon-arrow-up-right" viewBox="0 0 24 24"><path d="M7 17 17 7"/><path d="M9 7h8v8"/></symbol>
        <symbol id="icon-arrow-down-right" viewBox="0 0 24 24"><path d="M7 7 17 17"/><path d="M11 17h6v-6"/></symbol>
        <symbol id="icon-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
        <symbol id="icon-filter" viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4"/></symbol>
        <symbol id="icon-arrow-left" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
        <symbol id="icon-logout" viewBox="0 0 24 24"><path d="M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h4"/><path d="M15 8l4 4-4 4M19 12H9"/></symbol>
        <symbol id="icon-sidebar" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="2"/><path d="M9.5 5v14"/></symbol>
        <symbol id="icon-assistant" viewBox="0 0 24 24">
            <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
            <path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"/>
        </symbol>
    </svg>

    <div class="app-shell">
        <aside class="sidebar" id="sidebar" aria-label="Primary">
            <a href="/dashboard" class="sidebar-logo" aria-label="Saturn home">
                <img src="{{ asset('images/v5yuA.png') }}" alt="Saturn">
                <img src="{{ asset('images/text.svg') }}" alt="" class="logo-text">
            </a>

            <nav class="sidebar-nav" aria-label="Main">
                @foreach($nav as $s)
                    <div class="nav-section {{ $s['active'] && count($s['subs']) ? 'open' : '' }}" data-section="{{ $s['key'] }}">
                        <div class="nav-row">
                            <a href="{{ $s['href'] }}" class="nav-link {{ $s['active'] ? 'active' : '' }}" data-label="{{ $s['label'] }}" {!! $s['active'] ? 'aria-current="page"' : '' !!}>
                                <svg class="icon"><use href="#icon-{{ $s['icon'] }}"/></svg>
                                <span class="label">{{ $s['label'] }}</span>
                            </a>
                            @if(count($s['subs']))
                                <button type="button" class="nav-chev" aria-label="Toggle {{ $s['label'] }} menu" aria-expanded="{{ $s['active'] ? 'true' : 'false' }}">
                                    <svg class="icon"><use href="#icon-chevron-down"/></svg>
                                </button>
                            @endif
                        </div>
                        @if(count($s['subs']))
                            <div class="nav-subs">
                                @foreach($s['subs'] as $tab => $label)
                                    <a href="{{ $s['href'] }}#{{ $tab }}" class="nav-sublink" data-tab="{{ $tab }}">{{ $label }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </nav>

            <div class="sidebar-footer">
                <button type="button" class="hint-row" data-open-jump aria-label="Open the jump menu">
                    <span>Jump to…</span><span><kbd>Ctrl</kbd> <kbd>K</kbd></span>
                </button>
                <div class="user-chip" data-label="{{ Auth::user()->name }}">
                    <div class="avatar">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</div>
                    <div class="meta">
                        <div class="name">{{ Auth::user()->name }}</div>
                        <div class="email">{{ Auth::user()->email }}</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="logout-form">
                    @csrf
                    <button type="submit" class="logout-btn" data-label="Log out">
                        <svg class="icon"><use href="#icon-logout"/></svg><span class="label">Log out</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="main-col">
            <header class="topbar" id="topbar">
                <div class="topbar-left">
                    <button type="button" class="sb-toggle" id="sbToggle" aria-controls="sidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Toggle sidebar ( [ )">
                        <svg class="icon"><use href="#icon-sidebar"/></svg>
                    </button>
                    <h1>@yield('title', 'Dashboard')</h1>
                </div>
                <div class="topbar-actions">
                    <span class="topbar-date" id="topDate"></span>
                    {{-- Hardcoded: search and notifications are visual only for now. They need a search endpoint and a notifications feed. --}}
                    <div class="topbar-search">
                        <svg class="icon"><use href="#icon-search"/></svg>
                        <input type="text" placeholder="Search assets…" aria-label="Search assets">
                    </div>
                    <button type="button" class="icon-btn-round jump-btn" data-open-jump title="Jump to a page (Ctrl/Cmd + K)" aria-label="Jump to a page">
                        <svg class="icon"><use href="#icon-filter"/></svg><span class="jump-text">Jump</span><kbd>K</kbd>
                    </button>
                    <button type="button" class="icon-btn-round" title="Notifications" aria-label="Notifications">
                        <svg class="icon"><use href="#icon-bell"/></svg>
                    </button>
                </div>
            </header>
            <main class="content" id="main">
                @yield('content')
            </main>
        </div>
    </div>

    <nav class="mobile-nav" aria-label="Mobile">
        @foreach($nav as $s)
            <a href="{{ $s['href'] }}" class="{{ $s['active'] ? 'active' : '' }}" {!! $s['active'] ? 'aria-current="page"' : '' !!}>
                <svg class="icon"><use href="#icon-{{ $s['icon'] }}"/></svg><span>{{ $s['short'] }}</span>
            </a>
        @endforeach
    </nav>

    <!-- Jump palette -->
    <div class="cmdk" id="cmdk" aria-hidden="true">
        <div class="cmdk-backdrop" data-close-jump></div>
        <div class="cmdk-panel" role="dialog" aria-modal="true" aria-label="Jump to a page">
            <div class="cmdk-input">
                <svg class="icon"><use href="#icon-search"/></svg>
                <input type="text" id="cmdkInput" placeholder="Jump to a page or section…" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-controls="cmdkList" aria-autocomplete="list">
                <kbd>Esc</kbd>
            </div>
            <ul class="cmdk-list" id="cmdkList" role="listbox" aria-label="Pages and sections"></ul>
            <div class="cmdk-foot">
                <span><kbd>↑</kbd><kbd>↓</kbd> move</span>
                <span><kbd>Enter</kbd> open</span>
            </div>
        </div>
    </div>

    <script>
    // ---------- Sidebar collapse ----------
    (function () {
        const root = document.documentElement;
        const btn = document.getElementById('sbToggle');
        function sync() {
            const collapsed = root.classList.contains('sb-collapsed');
            btn.setAttribute('aria-expanded', String(!collapsed));
            btn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        }
        function toggle() {
            root.classList.toggle('sb-collapsed');
            try { localStorage.setItem('saturn.sidebar', root.classList.contains('sb-collapsed') ? 'collapsed' : 'expanded'); } catch (e) {}
            sync();
        }
        window.saturnToggleSidebar = toggle;
        btn.addEventListener('click', toggle);
        document.addEventListener('keydown', (e) => {
            if (e.key !== '[' || e.metaKey || e.ctrlKey || e.altKey) return;
            const t = e.target;
            if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) return;
            toggle();
        });
        sync();

        // Expand / collapse a section's sub-links
        document.querySelectorAll('.nav-chev').forEach((chev) => {
            chev.addEventListener('click', () => {
                const section = chev.closest('.nav-section');
                const open = section.classList.toggle('open');
                chev.setAttribute('aria-expanded', String(open));
            });
        });

        // Highlight the sub-link that matches the visible tab on the current page
        const here = location.pathname.replace(/\/$/, '');
        document.addEventListener('saturn:tab', (e) => {
            document.querySelectorAll('.nav-sublink').forEach((a) => {
                const path = a.getAttribute('href').split('#')[0].replace(/\/$/, '');
                a.classList.toggle('active', path === here && a.dataset.tab === e.detail.id);
            });
        });
    })();

    // Tab Controller for pages with `.tabs[data-panels="#id"]`
    function initTabs() {
        document.querySelectorAll('.tabs[data-panels]').forEach((tabGroup) => {
            const buttons = tabGroup.querySelectorAll('.tab-btn');
            const panelContainer = document.querySelector(tabGroup.dataset.panels);
            if (!panelContainer) return;
            const panels = panelContainer.querySelectorAll('.tab-panel');

            function activate(tabId, updateHash = true) {
                buttons.forEach(b => b.classList.toggle('active', b.dataset.tab === tabId));
                panels.forEach(p => p.classList.toggle('active', p.id === tabId));
                if (updateHash && window.location.hash !== '#' + tabId) {
                    history.pushState(null, '', '#' + tabId);
                }
                document.dispatchEvent(new CustomEvent('saturn:tab', { detail: { id: tabId } }));
            }

            buttons.forEach(btn => btn.addEventListener('click', () => activate(btn.dataset.tab)));

            // Switch tabs dynamically when the URL hash changes
            function handleHashChange() {
                const hash = window.location.hash.replace('#', '');
                const match = Array.from(buttons).find(b => b.dataset.tab === hash);
                if (match) {
                    activate(hash, false);
                } else if (buttons[0]) {
                    activate(buttons[0].dataset.tab, false);
                }
            }

            window.addEventListener('hashchange', handleHashChange);
            handleHashChange(); // Run on initial page load
        });
    }

    // Initialize tabs on DOM content load
    document.addEventListener('DOMContentLoaded', () => {
        initTabs();

        // Chart controller (legacy pages)
        document.querySelectorAll('.chart-card').forEach((card) => {
            const chips = card.querySelectorAll('.chip[data-range]');
            const svg = card.querySelector('.chart-svg');
            if (!svg || chips.length === 0) return;

            function setRange(range) {
                chips.forEach(c => c.classList.toggle('active', c.dataset.range === range));
                svg.querySelectorAll('[data-range]').forEach(el => el.classList.toggle('range-active', el.dataset.range === range));
            }

            chips.forEach(chip => chip.addEventListener('click', () => setRange(chip.dataset.range)));
            const initial = card.querySelector('.chip.active')?.dataset.range || chips[0]?.dataset.range;
            if (initial) setRange(initial);
        });

        // Filter chips and watchlist toggles
        document.querySelectorAll('.filter-chip').forEach((btn) => {
            btn.addEventListener('click', () => btn.classList.toggle('active'));
        });
        document.querySelectorAll('.watch-toggle').forEach((btn) => {
            btn.addEventListener('click', () => btn.classList.toggle('is-active'));
        });
    });
</script>

    <script>
    // ---------- Experience layer: ambient background, motion, jump palette ----------
    (function () {
        'use strict';
        const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
        const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
        const $ = (s, c) => (c || document).querySelector(s);
        const $$ = (s, c) => Array.from((c || document).querySelectorAll(s));

        // Date chip
        const dateEl = $('#topDate');
        if (dateEl) {
            try { dateEl.textContent = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }); } catch (e) {}
        }

        // Topbar gets denser once the page scrolls
        const topbar = $('#topbar');
        let ticking = false;
        addEventListener('scroll', () => {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(() => { ticking = false; topbar.classList.toggle('scrolled', scrollY > 8); });
        }, { passive: true });

        // ---------- Starfield ----------
        const cv = $('#bgStars');
        if (cv) {
            const ctx = cv.getContext('2d');
            let W = 0, H = 0, stars = [], rt;
            function init() {
                const dpr = Math.min(devicePixelRatio || 1, 2);
                const w = innerWidth, h = innerHeight;
                if (w === W && Math.abs(h - H) < 160) return;
                W = w; H = h;
                cv.width = W * dpr; cv.height = H * dpr;
                cv.style.width = W + 'px'; cv.style.height = H + 'px';
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                const n = Math.round(W * H / 9500);
                stars = Array.from({ length: n }, () => ({
                    x: Math.random() * W, y: Math.random() * H, z: Math.random() * 0.9 + 0.1,
                    t: Math.random() * 6.28, s: 0.5 + Math.random() * 1.4, g: Math.random() < 0.18
                }));
            }
            function draw(now) {
                ctx.clearRect(0, 0, W, H);
                const sy = scrollY;
                for (const s of stars) {
                    const y = (((s.y - sy * s.z * 0.15) % H) + H) % H;
                    const a = (0.2 + 0.8 * (0.5 + 0.5 * Math.sin(now * 0.001 * s.s + s.t))) * (0.3 + s.z * 0.7) * 0.8;
                    ctx.fillStyle = (s.g ? 'rgba(234,208,143,' : 'rgba(245,242,234,') + a.toFixed(3) + ')';
                    ctx.beginPath(); ctx.arc(s.x, y, s.z * 1.15, 0, 6.2832); ctx.fill();
                }
            }
            init();
            addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { init(); if (reduce) draw(0); }, 150); });
            if (reduce) { draw(0); }
            else {
                let last = 0;
                (function loop(now) {
                    if (!document.hidden && now - last > 33) { last = now; draw(now); }
                    requestAnimationFrame(loop);
                })(0);
            }
        }

        // ---------- Cursor glow and card spotlight ----------
        if (fine && !reduce) {
            const glow = $('#cursorGlow');
            let raf = 0, px = 0, py = 0;
            addEventListener('pointermove', (e) => {
                px = e.clientX; py = e.clientY;
                if (raf) return;
                raf = requestAnimationFrame(() => {
                    raf = 0;
                    glow.classList.add('on');
                    glow.style.transform = 'translate3d(' + (px - 260) + 'px,' + (py - 260) + 'px,0)';
                });
            }, { passive: true });
            document.addEventListener('pointermove', (e) => {
                const card = e.target.closest && e.target.closest('.card');
                if (!card) return;
                const r = card.getBoundingClientRect();
                card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
                card.style.setProperty('--my', (e.clientY - r.top) + 'px');
            }, { passive: true });
        }

        // ---------- Count-up for simple numeric stat values ----------
        const NUM = /^([+−\-]?[€$£]?[+−\-]?)([\d,]*\d)(\.\d+)?(%?)$/;
        function countUp(el) {
            if (el.dataset.counted) return;
            el.dataset.counted = '1';
            if (reduce || el.children.length) return;
            const raw = el.textContent.trim();
            const m = raw.match(NUM);
            if (!m) return;
            const prefix = m[1], intPart = m[2], dec = m[3] || '', suffix = m[4];
            const decimals = dec ? dec.length - 1 : 0;
            const grouping = intPart.indexOf(',') !== -1;
            const target = parseFloat(intPart.replace(/,/g, '') + dec);
            if (!isFinite(target) || target === 0) return;
            const fmt = (v) => prefix + v.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals, useGrouping: grouping }) + suffix;
            const dur = 1300, t0 = performance.now();
            (function frame(now) {
                const p = Math.min(1, (now - t0) / dur);
                const e = p === 1 ? 1 : 1 - Math.pow(2, -10 * p);
                el.textContent = p === 1 ? raw : fmt(target * e);
                if (p < 1) requestAnimationFrame(frame);
            })(t0);
        }
        if ('IntersectionObserver' in window) {
            const cio = new IntersectionObserver((entries) => {
                entries.forEach((en) => { if (en.isIntersecting) { countUp(en.target); cio.unobserve(en.target); } });
            }, { threshold: 0.5 });
            $$('.stat-value').forEach((el) => cio.observe(el));
        }

        // ---------- Page transitions ----------
        const bar = $('#navProgress');
        const root = document.documentElement;
        setTimeout(() => bar.classList.remove('load'), 1000);
        document.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const a = e.target.closest && e.target.closest('a[href]');
            if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download')) return;
            let url;
            try { url = new URL(a.href, location.href); } catch (err) { return; }
            if (url.origin !== location.origin) return;
            if (url.pathname === location.pathname && url.search === location.search) return;
            if (reduce) return;
            e.preventDefault();
            bar.classList.remove('load');
            bar.classList.add('go');
            root.classList.add('leaving');
            setTimeout(() => { location.href = url.href; }, 170);
            setTimeout(() => { root.classList.remove('leaving'); bar.classList.remove('go'); }, 5000);
        });
        addEventListener('pageshow', (e) => {
            if (e.persisted) { root.classList.remove('leaving'); bar.classList.remove('go'); }
        });

        // ---------- Jump palette (Ctrl/Cmd + K) ----------
        const JUMP = @json($jump);
        const cmdk = $('#cmdk');
        const input = $('#cmdkInput');
        const list = $('#cmdkList');
        let items = [], active = 0, lastFocus = null;

        function esc(s) { return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

        function build() {
            const q = input.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
            const base = JUMP.concat([{ label: 'Toggle sidebar', hint: 'Action', action: 'sidebar', icon: 'sidebar' }]);
            items = base.filter((it) => { const l = it.label.toLowerCase(); return q.every((w) => l.indexOf(w) !== -1); });
            if (active >= items.length) active = Math.max(0, items.length - 1);
            if (!items.length) {
                list.innerHTML = '<li class="cmdk-empty" role="presentation">No match. Try a page name such as Portfolio or Income.</li>';
                input.removeAttribute('aria-activedescendant');
                return;
            }
            list.innerHTML = items.map((it, i) =>
                '<li class="cmdk-item' + (i === active ? ' active' : '') + '" role="option" id="cmdk-' + i + '" data-i="' + i + '" aria-selected="' + (i === active) + '">' +
                '<svg class="icon"><use href="#icon-' + esc(it.icon) + '"/></svg><span>' + esc(it.label) + '</span><span class="hint">' + esc(it.hint) + '</span></li>'
            ).join('');
            input.setAttribute('aria-activedescendant', 'cmdk-' + active);
        }

        function setActive(i) {
            if (!items.length) return;
            active = (i + items.length) % items.length;
            $$('.cmdk-item', list).forEach((el, idx) => {
                el.classList.toggle('active', idx === active);
                el.setAttribute('aria-selected', String(idx === active));
            });
            input.setAttribute('aria-activedescendant', 'cmdk-' + active);
            const el = $('#cmdk-' + active);
            if (el) el.scrollIntoView({ block: 'nearest' });
        }

        function openJump() {
            if (cmdk.classList.contains('open')) return;
            lastFocus = document.activeElement;
            input.value = ''; active = 0; build();
            cmdk.classList.add('open'); cmdk.setAttribute('aria-hidden', 'false');
            input.focus();
        }
        function closeJump() {
            if (!cmdk.classList.contains('open')) return;
            cmdk.classList.remove('open'); cmdk.setAttribute('aria-hidden', 'true');
            if (lastFocus && lastFocus.focus) lastFocus.focus();
        }
        function choose(i) {
            const it = items[i];
            if (!it) return;
            closeJump();
            if (it.action === 'sidebar') { if (window.saturnToggleSidebar) window.saturnToggleSidebar(); return; }
            const url = new URL(it.href, location.href);
            if (url.pathname.replace(/\/$/, '') === location.pathname.replace(/\/$/, '') && url.hash) {
                location.hash = url.hash;
            } else {
                root.classList.add('leaving'); bar.classList.add('go');
                setTimeout(() => { location.href = url.href; }, reduce ? 0 : 170);
            }
        }

        $$('[data-open-jump]').forEach((b) => b.addEventListener('click', openJump));
        $$('[data-close-jump]').forEach((b) => b.addEventListener('click', closeJump));
        input.addEventListener('input', () => { active = 0; build(); });
        list.addEventListener('click', (e) => { const li = e.target.closest('.cmdk-item'); if (li) choose(+li.dataset.i); });
        list.addEventListener('pointermove', (e) => { const li = e.target.closest('.cmdk-item'); if (li && +li.dataset.i !== active) setActive(+li.dataset.i); });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
            else if (e.key === 'Enter') { e.preventDefault(); choose(active); }
            else if (e.key === 'Tab') { e.preventDefault(); }
        });
        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                cmdk.classList.contains('open') ? closeJump() : openJump();
            } else if (e.key === 'Escape') { closeJump(); }
        });
    })();
    </script>
    @stack('scripts')
</body>
</html>