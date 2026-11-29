<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B1220">
    <meta name="description" content="Saturn gives everyday investors structured access to carefully selected real-world assets. See the asset. Understand the numbers. Decide for yourself.">
    <title>Welcome to Saturn</title>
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
            --green: #4ade80;
            --red: #f87171;
            --ease: cubic-bezier(.2, .8, .2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; overflow-x: clip; }

        body {
            font-family: 'Manrope', system-ui, sans-serif;
            background: var(--midnight);
            color: var(--ivory);
            line-height: 1.6;
            overflow-x: hidden;
            overflow-x: clip;
            -webkit-font-smoothing: antialiased;
        }
        body.is-loading { overflow: hidden; }
        body.menu-open { overflow: hidden; }

        /* Film grain */
        body::after {
            content: '';
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 150;
            opacity: .05;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>");
        }

        h1, h2, h3, h4 { font-weight: 700; letter-spacing: -0.02em; }
        a { color: inherit; text-decoration: none; }
        :focus-visible { outline: 2px solid var(--gold-bright); outline-offset: 3px; border-radius: 6px; }

        .container { width: 100%; max-width: 1120px; margin: 0 auto; padding: 0 24px; }
        .section { padding: 120px 0; position: relative; z-index: 1; scroll-margin-top: 40px; }

        /* ---------- Background layers ---------- */
        .bg-glow {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background:
                radial-gradient(1100px 700px at 85% -10%, rgba(198, 161, 91, .10), transparent 60%),
                radial-gradient(900px 700px at -10% 45%, rgba(70, 95, 175, .12), transparent 60%),
                radial-gradient(800px 600px at 60% 110%, rgba(198, 161, 91, .07), transparent 60%);
        }
        #stars { position: fixed; inset: 0; z-index: 0; pointer-events: none; }
        .cursor-glow {
            position: fixed; left: 0; top: 0; width: 560px; height: 560px; border-radius: 50%;
            pointer-events: none; z-index: 0; opacity: 0; transition: opacity .6s;
            background: radial-gradient(circle, rgba(198, 161, 91, .11), transparent 62%);
        }
        .cursor-glow.on { opacity: 1; }

        .progress {
            position: fixed; top: 0; left: 0; width: 100%; height: 2px; z-index: 210;
            transform-origin: left; transform: scaleX(var(--sp, 0));
            background: linear-gradient(90deg, var(--gold), var(--gold-bright));
            box-shadow: 0 0 14px rgba(198, 161, 91, .7);
        }

        /* ---------- Loader ---------- */
        .loader {
            position: fixed; inset: 0; z-index: 300; background: var(--midnight-deep); overflow: hidden;
            transition: opacity .9s ease, transform .9s var(--ease), filter .9s ease;
        }
        .loader.done { opacity: 0; transform: scale(1.04); filter: blur(10px); pointer-events: none; }
        #loaderCanvas { position: absolute; inset: 0; width: 100%; height: 100%; }
        .ml-meta {
            position: absolute; left: 0; right: 0; bottom: 15%; display: flex; flex-direction: column; align-items: center; gap: 14px; pointer-events: none;
            font-size: .68rem; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; color: var(--muted);
        }
        .ml-row { display: flex; align-items: center; gap: 14px; }
        #mlPct { min-width: 3.4em; text-align: left; color: var(--gold-bright); font-variant-numeric: tabular-nums; }
        .ml-bar { width: min(260px, 60vw); height: 2px; border-radius: 2px; overflow: hidden; background: rgba(255,255,255,.08); }
        .ml-bar b { display: block; width: 0; height: 100%; background: linear-gradient(90deg, #8f6a30, var(--gold-bright)); box-shadow: 0 0 12px rgba(234,208,143,.8); }
        @keyframes breathe { 50% { transform: scale(1.08); opacity: .85; } }

        /* ---------- Navigation ---------- */
        nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100; padding: 20px 0;
            background: rgba(11, 18, 32, 0.55);
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid transparent;
            transition: border-color .3s, padding .3s, background .3s, transform .6s var(--ease);
            transform: translateY(-100%);
        }
        .ready nav { transform: none; transition-delay: 0s, 0s, 0s, .5s; }
        nav.scrolled { border-bottom-color: var(--card-border); padding: 12px 0; background: rgba(11, 18, 32, 0.82); }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; }
        .logo { display: flex; align-items: center; gap: 10px; }
        .logo-img { max-width: 60px; }
        .nav-links { display: flex; align-items: center; gap: 32px; list-style: none; }
        .nav-links a { position: relative; font-size: .9rem; font-weight: 500; color: var(--muted); transition: color .2s; }
        .nav-links a:not(.nav-cta)::after {
            content: ''; position: absolute; left: 0; right: 0; bottom: -6px; height: 1px; background: var(--gold);
            transform: scaleX(0); transform-origin: left; transition: transform .35s var(--ease);
        }
        .nav-links a:hover, .nav-links a.active { color: var(--ivory); }
        .nav-links a:hover::after, .nav-links a.active::after { transform: scaleX(1); }
        .nav-cta {
            background: var(--gold); color: var(--midnight) !important; padding: 10px 20px; border-radius: 8px;
            font-weight: 700 !important; transition: transform .2s, box-shadow .2s;
        }
        .nav-cta:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(198, 161, 91, .35); }
        .menu-toggle {
            display: none; background: none; border: 1px solid var(--card-border); border-radius: 10px;
            color: var(--ivory); font-size: 1.3rem; width: 44px; height: 44px; cursor: pointer; line-height: 1;
        }
        .mobile-menu {
            position: fixed; inset: 0; z-index: 99; background: rgba(7, 12, 22, .97);
            display: flex; flex-direction: column; justify-content: center; gap: 8px; padding: 90px 32px 40px;
            opacity: 0; pointer-events: none; transition: opacity .4s;
        }
        .mobile-menu.open { opacity: 1; pointer-events: auto; }
        .mobile-menu a { font-size: 1.9rem; font-weight: 700; letter-spacing: -.02em; padding: 8px 0; color: var(--ivory); }
        .mobile-menu a.nav-cta { margin-top: 20px; display: inline-block; align-self: flex-start; font-size: 1.1rem; }

        /* ---------- Buttons ---------- */
        .btn {
            position: relative; overflow: hidden; display: inline-flex; align-items: center; gap: 8px;
            padding: 15px 30px; border-radius: 12px; font-size: .95rem; font-weight: 700; font-family: inherit;
            cursor: pointer; border: none; transition: transform .25s var(--ease), box-shadow .3s, background .3s, border-color .3s;
        }
        .btn-primary { background: var(--gold); color: var(--midnight); }
        .btn-primary::after {
            content: ''; position: absolute; top: 0; left: -80%; width: 60%; height: 100%;
            background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .55), transparent);
            transform: skewX(-20deg); transition: left .8s var(--ease);
        }
        .btn-primary:hover { box-shadow: 0 14px 40px rgba(198, 161, 91, .4); }
        .btn-primary:hover::after { left: 130%; }
        .btn-secondary { background: rgba(255, 255, 255, .02); color: var(--ivory); border: 1px solid var(--card-border); }
        .btn-secondary:hover { border-color: var(--gold-border); background: var(--gold-dim); }
        .btn-lg { padding: 18px 40px; font-size: 1.05rem; border-radius: 14px; }

        /* ---------- Reveal system ---------- */
        .reveal {
            opacity: 0; transform: translate3d(0, 40px, 0);
            transition: opacity 1s var(--ease), transform 1.1s var(--ease);
            transition-delay: var(--d, 0ms);
        }
        .reveal.from-left { transform: translate3d(-56px, 0, 0); }
        .reveal.from-right { transform: translate3d(56px, 0, 0); }
        .reveal.pop { transform: translate3d(0, 30px, 0) scale(.94); }
        .reveal.in { opacity: 1; transform: none; }

        .w { display: inline-block; overflow: hidden; vertical-align: top; padding: 0 .05em .14em; margin: 0 -.05em -.14em; }
        .w > span {
            display: inline-block; transform: translateY(108%) rotate(5deg); transform-origin: left bottom;
            transition: transform 1.1s var(--ease); transition-delay: calc(var(--i) * 55ms);
        }
        .in .w > span { transform: none; }

        .hero-fade {
            opacity: 0; transform: translate3d(0, 28px, 0);
            transition: opacity 1.1s var(--ease), transform 1.2s var(--ease);
        }
        .ready .hero-fade { opacity: 1; transform: none; transition-delay: calc(var(--d, 0) * 1ms); }

        /* ---------- Section typography ---------- */
        .section-label {
            display: inline-flex; align-items: center; gap: 12px;
            font-size: .85rem; font-weight: 600; color: var(--gold); margin-bottom: 18px; letter-spacing: .02em;
        }
        .section-label::before {
            content: ''; width: 36px; height: 1px; background: var(--gold);
            transform: scaleX(0); transform-origin: left; transition: transform 1s var(--ease) .2s;
        }
        .section-label.in::before { transform: scaleX(1); }
        .section-title { font-size: clamp(2rem, 4.4vw, 3.15rem); line-height: 1.1; margin-bottom: 22px; max-width: 720px; text-wrap: balance; }
        .section-lead { font-size: 1.1rem; color: var(--muted); max-width: 600px; margin-bottom: 56px; }

        /* ---------- Hero ---------- */
        .hero {
            min-height: 100vh; min-height: 100svh; display: flex; align-items: center;
            position: relative; z-index: 1; padding: 110px 0 90px; overflow: hidden;
        }
        .aurora { position: absolute; border-radius: 50%; pointer-events: none; will-change: transform; }
        .aurora.a1 { width: 760px; height: 760px; right: -2%; top: 0; background: radial-gradient(circle, rgba(198, 161, 91, .17) 0%, rgba(198, 161, 91, 0) 68%); animation: drift1 16s ease-in-out infinite alternate; }
        .aurora.a2 { width: 700px; height: 700px; left: -14%; bottom: -10%; background: radial-gradient(circle, rgba(80, 110, 200, .16) 0%, rgba(80, 110, 200, 0) 68%); animation: drift2 20s ease-in-out infinite alternate; }
        @keyframes drift1 { to { transform: translate(-80px, 60px) scale(1.15); } }
        @keyframes drift2 { to { transform: translate(90px, -50px) scale(1.2); } }

        .hero-grid { display: grid; grid-template-columns: 1.02fr .98fr; gap: 16px; align-items: center; position: relative; z-index: 2; }
        .hero-content { position: relative; z-index: 3; will-change: transform, opacity; }

        .hero-badge {
            display: inline-flex; align-items: center; gap: 10px; background: var(--gold-dim); border: 1px solid var(--gold-border);
            color: var(--gold-bright); font-size: .82rem; font-weight: 600; padding: 7px 16px 7px 12px; border-radius: 100px; margin-bottom: 30px;
        }
        .pulse { position: relative; width: 8px; height: 8px; border-radius: 50%; background: var(--gold-bright); }
        .pulse::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: var(--gold-bright); animation: ping-dot 2s ease-out infinite; }
        @keyframes ping-dot { to { transform: scale(3.2); opacity: 0; } }

        .hero-title {
            font-size: clamp(3.2rem, 9vw, 7.25rem); font-weight: 800; letter-spacing: -0.045em; line-height: 1;
            margin-bottom: 26px; perspective: 800px;
        }
        .ch {
            display: inline-block; opacity: 0; transform: translateY(70px) rotateX(-75deg) scale(.9); filter: blur(14px);
            transform-origin: 50% 100%;
            transition: opacity .9s var(--ease), transform 1.2s var(--ease), filter .9s var(--ease);
            transition-delay: calc(var(--i) * 90ms + 350ms);
        }
        .ready .ch { opacity: 1; transform: none; filter: blur(0); }
        .ch.gold {
            background: linear-gradient(100deg, #9b7a3a 0%, #C6A15B 25%, #F6E5B4 50%, #C6A15B 75%, #9b7a3a 100%);
            background-size: 250% 100%; -webkit-background-clip: text; background-clip: text;
            -webkit-text-fill-color: transparent; animation: shimmer 5s linear infinite; animation-delay: calc(var(--i) * -.35s);
        }
        @keyframes shimmer { from { background-position: 100% 0; } to { background-position: 0 0; } }

        .hero-tagline { font-size: clamp(1.25rem, 2.4vw, 1.65rem); font-weight: 400; color: var(--ivory); opacity: .92; margin-bottom: 20px; font-style: italic; }
        .hero-sub { color: var(--muted); max-width: 520px; margin-bottom: 40px; font-size: 1.05rem; }
        .hero-actions { display: flex; flex-wrap: wrap; gap: 16px; }

        .planet-wrap { position: relative; z-index: 1; will-change: transform; }
        .planet-float { position: relative; width: 100%; aspect-ratio: 1; animation: bob 9s ease-in-out infinite; opacity: 0; transform: scale(.7); transition: opacity 1.6s var(--ease) .6s, transform 2s var(--ease) .6s; }
        .ready .planet-float { opacity: 1; transform: none; }
        @keyframes bob { 50% { translate: 0 -14px; } }
        #planet { width: 100%; height: 100%; display: block; }

        .chip {
            position: absolute; display: flex; align-items: center; gap: 12px; padding: 10px 16px 10px 10px; border-radius: 14px;
            background: rgba(14, 22, 40, .66); border: 1px solid var(--card-border);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
            box-shadow: 0 18px 50px rgba(0, 0, 0, .35); animation: chip-bob 6s ease-in-out infinite;
        }
        .chip .ico { width: 36px; height: 36px; border-radius: 10px; background: var(--gold-dim); display: grid; place-items: center; font-size: 1.1rem; }
        .chip b { display: block; font-size: .85rem; line-height: 1.2; }
        .chip small { font-size: .72rem; color: var(--muted); }
        .chip.c1 { left: -2%; top: 20%; }
        .chip.c2 { right: -3%; top: 40%; animation-delay: -2s; }
        .chip.c3 { left: 8%; bottom: 14%; animation-delay: -4s; }
        @keyframes chip-bob { 50% { transform: translateY(-12px); } }

        .scroll-cue {
            position: absolute; bottom: 28px; left: 50%; translate: -50% 0; z-index: 3; display: flex; flex-direction: column; align-items: center; gap: 10px;
            font-size: .72rem; color: var(--muted); letter-spacing: .12em; transition: opacity .4s;
        }
        .scroll-cue.hide { opacity: 0; }
        .mouse { width: 22px; height: 36px; border: 1.5px solid var(--muted); border-radius: 12px; position: relative; }
        .mouse::after { content: ''; position: absolute; left: 50%; top: 7px; width: 3px; height: 7px; margin-left: -1.5px; border-radius: 2px; background: var(--gold-bright); animation: wheel 1.8s ease-in-out infinite; }
        @keyframes wheel { 0% { transform: translateY(0); opacity: 1; } 70% { transform: translateY(12px); opacity: 0; } 100% { opacity: 0; } }

        /* ---------- Marquee ---------- */
        .marquee {
            position: relative; z-index: 1; border-block: 1px solid var(--card-border); background: rgba(7, 12, 22, .55); overflow: hidden; padding: 22px 0;
            -webkit-mask-image: linear-gradient(90deg, transparent, #000 12%, #000 88%, transparent);
            mask-image: linear-gradient(90deg, transparent, #000 12%, #000 88%, transparent);
        }
        .marquee-track { display: flex; width: max-content; animation: marquee 42s linear infinite; }
        .marquee:hover .marquee-track { animation-play-state: paused; }
        .marquee-track span { display: flex; align-items: center; gap: 34px; padding-right: 34px; font-size: 1.35rem; font-weight: 600; color: var(--muted); white-space: nowrap; }
        .marquee-track span::after { content: '✦'; color: var(--gold); font-size: .9rem; }
        @keyframes marquee { to { transform: translateX(-50%); } }

        /* ---------- Spotlight / cards ---------- */
        .spot { position: relative; overflow: hidden; }
        .spot::before {
            content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0; transition: opacity .35s;
            background: radial-gradient(420px circle at var(--mx, 50%) var(--my, 50%), rgba(198, 161, 91, .15), transparent 45%);
        }
        .spot:hover::before { opacity: 1; }
        .spot > * { position: relative; z-index: 1; }
        [data-tilt] { transition: transform .5s var(--ease); transform-style: preserve-3d; will-change: transform; }
        [data-tilt].moving { transition: transform .12s linear; }

        /* ---------- Concept ---------- */
        .concept-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: start; }
        .concept-card { background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 18px; padding: 34px; transition: border-color .3s; }
        .concept-card:hover { border-color: var(--gold-border); }
        .concept-card h3 { font-size: 1.2rem; margin-bottom: 12px; color: var(--gold-bright); }
        .concept-card p { color: var(--muted); font-size: .97rem; }
        .concept-list { list-style: none; }
        .concept-list li { display: flex; align-items: flex-start; gap: 14px; padding: 16px 0; border-bottom: 1px solid var(--card-border); font-size: 1rem; }
        .concept-list li:last-child { border-bottom: none; }
        .check {
            flex-shrink: 0; width: 22px; height: 22px; margin-top: 2px; border-radius: 50%; background: var(--gold-dim); border: 1px solid var(--gold-border);
            color: var(--gold-bright); font-size: .72rem; font-weight: 800; display: grid; place-items: center; transform: scale(0);
            transition: transform .6s var(--ease) calc(var(--d, 0ms) + .25s);
        }
        .in .check { transform: scale(1); }

        /* ---------- Stats ---------- */
        .stats { position: relative; z-index: 1; padding: 20px 0 110px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); border: 1px solid var(--card-border); border-radius: 22px; background: linear-gradient(180deg, rgba(255, 255, 255, .04), rgba(255, 255, 255, .01)); overflow: hidden; }
        .stat-big { padding: 44px 28px; text-align: center; border-right: 1px solid var(--card-border); }
        .stat-big:last-child { border-right: none; }
        .stat-num {
            font-size: clamp(3rem, 6vw, 4.5rem); font-weight: 800; letter-spacing: -.04em; line-height: 1; font-variant-numeric: tabular-nums;
            background: linear-gradient(180deg, #F6E5B4, #C6A15B 70%, #8f6d2d); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
        }
        .stat-cap { margin-top: 12px; color: var(--muted); font-size: .95rem; }

        /* ---------- Structure / org chart ---------- */
        .structure { background: linear-gradient(180deg, transparent, rgba(198, 161, 91, .035), transparent); }
        .org-chart { display: flex; flex-direction: column; align-items: center; margin-top: 16px; }
        .org-node {
            position: relative; background: rgba(14, 22, 40, .7); border: 1px solid var(--card-border); border-radius: 14px; padding: 16px 30px;
            text-align: center; min-width: 210px; transition: border-color .3s, box-shadow .3s, transform 1s var(--ease), opacity 1s var(--ease);
        }
        .org-node:hover { border-color: var(--gold-border); box-shadow: 0 0 40px rgba(198, 161, 91, .12); }
        .org-node.primary { border-color: var(--gold-border); background: linear-gradient(180deg, rgba(198, 161, 91, .18), rgba(198, 161, 91, .07)); }
        .org-node.primary::after {
            content: ''; position: absolute; inset: -1px; border-radius: 14px; border: 1px solid var(--gold); opacity: 0; pointer-events: none;
            animation: ring-ping 3.2s ease-out infinite;
        }
        @keyframes ring-ping { 0% { transform: scale(1); opacity: .55; } 100% { transform: scale(1.14, 1.5); opacity: 0; } }
        .org-node .label { font-size: .75rem; color: var(--muted); margin-bottom: 4px; }
        .org-node .name { font-weight: 700; font-size: 1.05rem; }
        .org-node .sub { font-size: .8rem; color: var(--muted); margin-top: 4px; }
        .org-connector { position: relative; width: 2px; height: 36px; background: var(--gold-border); transform: scaleY(0); transform-origin: top; transition: transform .7s var(--ease); transition-delay: var(--d, 0ms); }
        .org-connector.in { transform: scaleY(1); }
        .org-connector::after {
            content: ''; position: absolute; left: -2px; top: 0; width: 6px; height: 6px; border-radius: 50%; background: var(--gold-bright);
            box-shadow: 0 0 12px var(--gold); opacity: 0; animation: travel 2.4s linear infinite;
        }
        @keyframes travel { 0% { top: -3px; opacity: 0; } 20% { opacity: 1; } 80% { opacity: 1; } 100% { top: 100%; opacity: 0; } }
        .org-row { display: flex; gap: 24px; flex-wrap: wrap; justify-content: center; }

        /* ---------- Categories ---------- */
        .categories-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; perspective: 1200px; }
        .fill { height: 100%; }
        .cat-card {
            height: 100%; background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 20px; padding: 34px 30px;
            transition: border-color .3s, transform .5s var(--ease);
        }
        .cat-card:hover { border-color: var(--gold-border); }
        .cat-card::after { content: ''; position: absolute; top: 0; left: 12%; right: 12%; height: 1px; background: linear-gradient(90deg, transparent, var(--gold), transparent); opacity: .55; }
        .cat-icon { width: 54px; height: 54px; border-radius: 14px; background: var(--gold-dim); border: 1px solid var(--gold-border); display: grid; place-items: center; font-size: 1.5rem; margin-bottom: 22px; animation: float-ico 5s ease-in-out infinite; }
        @keyframes float-ico { 50% { transform: translateY(-6px) rotate(-4deg); } }
        .cat-card h3 { font-size: 1.3rem; margin-bottom: 8px; }
        .cat-card p { color: var(--muted); font-size: .94rem; margin-bottom: 22px; min-height: 3.2em; }
        .cat-examples { list-style: none; font-size: .88rem; color: var(--muted); }
        .cat-examples li { padding: 5px 0 5px 16px; position: relative; }
        .cat-examples li::before { content: ''; position: absolute; left: 0; top: 50%; width: 6px; height: 6px; margin-top: -3px; border-radius: 50%; background: var(--gold); opacity: .8; }
        .meter { display: flex; align-items: center; gap: 6px; margin-top: 26px; padding-top: 20px; border-top: 1px solid var(--card-border); font-size: .8rem; color: var(--muted); }
        .meter span { margin-right: 6px; }
        .meter i { width: 28px; height: 4px; border-radius: 2px; background: var(--card-border); }
        .meter i.on { transition: background .5s calc(var(--i) * .18s + .7s), box-shadow .5s calc(var(--i) * .18s + .7s); }
        .in .meter i.on { background: var(--gold); box-shadow: 0 0 10px rgba(198, 161, 91, .6); }

        /* ---------- Process ---------- */
        .process-bg { background: rgba(0, 0, 0, .2); }
        .steps-wrap { position: relative; }
        .track { position: absolute; top: 6px; left: 0; right: 0; height: 2px; background: var(--card-border); border-radius: 2px; }
        .track i { display: block; height: 100%; width: 0; border-radius: 2px; background: linear-gradient(90deg, var(--gold), var(--gold-bright)); box-shadow: 0 0 14px rgba(198, 161, 91, .8); }
        .process-steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
        .step { position: relative; margin-top: 40px; background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 16px; padding: 30px 24px; transition: border-color .5s, background .5s, transform .5s var(--ease); }
        .step .dot { position: absolute; top: -40px; left: 22px; width: 14px; height: 14px; border-radius: 50%; background: var(--midnight); border: 2px solid var(--card-border); transition: all .5s var(--ease); z-index: 2; }
        .step.on { border-color: var(--gold-border); background: rgba(198, 161, 91, .06); }
        .step.on .dot { background: var(--gold-bright); border-color: var(--gold-bright); box-shadow: 0 0 0 6px rgba(198, 161, 91, .18), 0 0 20px var(--gold); }
        .step-num { display: block; font-size: 2.6rem; font-weight: 800; line-height: 1; margin-bottom: 14px; color: transparent; -webkit-text-stroke: 1px rgba(255, 255, 255, .18); transition: -webkit-text-stroke-color .5s, color .5s; }
        .step.on .step-num { -webkit-text-stroke-color: var(--gold); color: rgba(198, 161, 91, .12); }
        .step h4 { font-size: 1.2rem; margin-bottom: 8px; }
        .step p { font-size: .9rem; color: var(--muted); }

        /* ---------- Portfolio ---------- */
        .feature-row { display: grid; grid-template-columns: 1fr 1fr; gap: 72px; align-items: center; }
        .feature-row.second { margin-top: 130px; }
        .portfolio-mock {
            position: relative; background: linear-gradient(180deg, rgba(255, 255, 255, .05), rgba(255, 255, 255, .02)); border: 1px solid var(--card-border);
            border-radius: 24px; padding: 36px; max-width: 500px; box-shadow: 0 40px 100px rgba(0, 0, 0, .45), 0 0 80px rgba(198, 161, 91, .06);
        }
        .portfolio-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; }
        .portfolio-total { font-size: 2.2rem; font-weight: 800; letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
        .portfolio-change { color: var(--green); font-size: .9rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .stat-label { font-size: .78rem; color: var(--muted); margin-bottom: 4px; }
        .spark { width: 100%; height: 70px; margin: 6px 0 22px; overflow: visible; }
        .spark-line { fill: none; stroke: var(--gold-bright); stroke-width: 2; stroke-linecap: round; stroke-dasharray: 1; stroke-dashoffset: 1; filter: drop-shadow(0 0 6px rgba(198, 161, 91, .8)); transition: stroke-dashoffset 2.2s var(--ease) .3s; }
        .spark-area { opacity: 0; transition: opacity 1.4s ease 1.2s; }
        .in .spark-line { stroke-dashoffset: 0; }
        .in .spark-area { opacity: 1; }
        .portfolio-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 28px; }
        .stat { background: rgba(0, 0, 0, .25); border-radius: 12px; padding: 14px 16px; }
        .stat-value { font-weight: 700; font-size: 1.1rem; font-variant-numeric: tabular-nums; }
        .my-assets { font-size: .8rem; color: var(--muted); margin-bottom: 4px; }
        .asset-row { display: flex; align-items: center; gap: 14px; padding: 16px 0; border-top: 1px solid var(--card-border); opacity: 0; transform: translateX(28px); transition: opacity .8s var(--ease), transform .9s var(--ease); transition-delay: calc(var(--i) * .16s + .6s); }
        .in .asset-row { opacity: 1; transform: none; }
        .asset-icon { width: 42px; height: 42px; border-radius: 11px; background: var(--gold-dim); display: grid; place-items: center; font-size: 1.15rem; }
        .asset-info { flex: 1; }
        .asset-name { font-weight: 700; font-size: .95rem; }
        .asset-meta { font-size: .8rem; color: var(--muted); }
        .asset-amount { font-weight: 700; text-align: right; font-variant-numeric: tabular-nums; }
        .asset-yield { font-size: .8rem; color: var(--green); font-weight: 600; }
        .check-list { list-style: none; max-width: 440px; }

        /* Risk visual */
        .feature-visual { background: linear-gradient(180deg, rgba(255, 255, 255, .05), rgba(255, 255, 255, .02)); border: 1px solid var(--card-border); border-radius: 22px; padding: 38px; min-height: 300px; display: flex; flex-direction: column; justify-content: center; }
        .risk-bar { display: flex; gap: 6px; margin: 12px 0 26px; }
        .risk-segment { position: relative; flex: 1; height: 6px; border-radius: 3px; background: var(--card-border); overflow: hidden; }
        .risk-segment.active::after { content: ''; position: absolute; inset: 0; background: var(--gold); transform: scaleX(0); transform-origin: left; transition: transform .6s var(--ease) calc(var(--i) * .16s + .4s); }
        .in .risk-segment.active::after { transform: scaleX(1); }
        .scenario-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .scenario { text-align: center; padding: 16px 8px 0; background: rgba(0, 0, 0, .28); border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; }
        .scenario-label { font-size: .75rem; color: var(--muted); margin-bottom: 4px; }
        .scenario-value { font-weight: 800; font-size: 1.3rem; font-variant-numeric: tabular-nums; }
        .sc-bar { margin-top: 14px; height: 70px; display: flex; align-items: flex-end; }
        .sc-bar b { display: block; width: 100%; height: var(--h); border-radius: 6px 6px 0 0; transform: scaleY(0); transform-origin: bottom; transition: transform 1.1s var(--ease) calc(var(--i) * .15s + .6s); }
        .in .sc-bar b { transform: scaleY(1); }
        .scenario.down .scenario-value { color: var(--red); }
        .scenario.down b { background: linear-gradient(180deg, rgba(248, 113, 113, .8), rgba(248, 113, 113, .15)); }
        .scenario.base .scenario-value { color: var(--gold-bright); }
        .scenario.base b { background: linear-gradient(180deg, rgba(198, 161, 91, .9), rgba(198, 161, 91, .15)); }
        .scenario.up .scenario-value { color: var(--green); }
        .scenario.up b { background: linear-gradient(180deg, rgba(74, 222, 128, .8), rgba(74, 222, 128, .15)); }
        .risk-foot { margin-top: 22px; font-size: .85rem; color: var(--muted); }

        /* ---------- Principles ---------- */
        .principles-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 22px; }
        .principle { height: 100%; padding: 30px; background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 18px; transition: border-color .3s; }
        .principle:hover { border-color: var(--gold-border); }
        .principle h4 { font-size: 1.15rem; margin-bottom: 8px; display: flex; align-items: center; gap: 12px; }
        .principle h4 i { width: 8px; height: 8px; border-radius: 50%; background: var(--gold); box-shadow: 0 0 12px var(--gold); flex-shrink: 0; }
        .principle p { font-size: .94rem; color: var(--muted); }

        /* ---------- Money flow ---------- */
        .flow-section { text-align: center; }
        .flow-section .section-title { margin-left: auto; margin-right: auto; max-width: 820px; }
        .flow { position: relative; display: flex; margin: 70px 0 64px; text-align: center; }
        .flow .track { top: 27px; left: 10%; right: 10%; }
        .flow-node { position: relative; z-index: 2; flex: 1; display: flex; flex-direction: column; align-items: center; }
        .flow-ico { width: 56px; height: 56px; border-radius: 50%; background: var(--midnight); border: 1px solid var(--card-border); display: grid; place-items: center; font-size: 1.4rem; margin-bottom: 16px; transition: all .6s var(--ease); filter: grayscale(1); opacity: .6; }
        .flow-node.on .flow-ico { border-color: var(--gold); background: radial-gradient(circle, rgba(198, 161, 91, .3), var(--midnight) 75%); box-shadow: 0 0 0 7px rgba(198, 161, 91, .1), 0 0 40px rgba(198, 161, 91, .45); transform: scale(1.12); filter: none; opacity: 1; }
        .flow-node b { display: block; font-size: 1.05rem; transition: color .5s; color: var(--muted); }
        .flow-node.on b { color: var(--ivory); }
        .flow-node small { display: block; font-size: .8rem; color: var(--slate); max-width: 150px; margin: 2px auto 0; }
        .flow-note { color: var(--muted); max-width: 600px; margin: 0 auto; font-size: 1.1rem; }

        /* ---------- CTA ---------- */
        .cta-band { position: relative; z-index: 1; overflow: hidden; text-align: center; padding: 150px 24px; border-top: 1px solid var(--gold-border); border-bottom: 1px solid var(--gold-border); background: radial-gradient(ellipse at 50% 50%, rgba(198, 161, 91, .14), transparent 65%); }
        .orbits { position: absolute; inset: 0; transform: scaleY(.42); pointer-events: none; }
        .orbit { position: absolute; left: 50%; top: 50%; width: var(--s); height: var(--s); margin: calc(var(--s) / -2) 0 0 calc(var(--s) / -2); border-radius: 50%; border: 1px dashed rgba(198, 161, 91, .25); animation: spin var(--t) linear infinite; }
        .orbit i { position: absolute; top: -5px; left: 50%; width: 10px; height: 10px; margin-left: -5px; border-radius: 50%; background: var(--gold-bright); box-shadow: 0 0 22px var(--gold), 0 0 4px #fff; }
        .orbit.o1 { --s: 560px; --t: 26s; }
        .orbit.o2 { --s: 900px; --t: 40s; animation-direction: reverse; }
        .orbit.o3 { --s: 1300px; --t: 62s; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .cta-inner { position: relative; z-index: 2; }
        .cta-band h2 { font-size: clamp(2.2rem, 5.4vw, 4rem); line-height: 1.08; margin: 0 auto 20px; max-width: 760px; text-wrap: balance; }
        .cta-band p { color: var(--muted); max-width: 520px; margin: 0 auto 40px; font-size: 1.08rem; }

        /* ---------- Footer ---------- */
        footer { position: relative; z-index: 1; padding: 70px 0 40px; background: rgba(7, 12, 22, .6); }
        .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px; margin-bottom: 48px; }
        .footer-brand .logo { margin-bottom: 16px; }
        .footer-brand p { color: var(--muted); font-size: .9rem; max-width: 300px; }
        .footer-col h5 { font-size: .85rem; color: var(--muted); margin-bottom: 16px; font-weight: 600; }
        .footer-col ul { list-style: none; }
        .footer-col li { margin-bottom: 10px; }
        .footer-col a { font-size: .92rem; color: var(--ivory); opacity: .8; transition: opacity .2s, color .2s; }
        .footer-col a:hover { opacity: 1; color: var(--gold-bright); }
        .footer-bottom { padding-top: 32px; border-top: 1px solid var(--card-border); display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; font-size: .8rem; color: var(--slate); }
        .disclaimer { max-width: 680px; font-size: .75rem; color: var(--slate); line-height: 1.55; }

        /* ---------- Responsive ---------- */
        @media (max-width: 900px) {
            .nav-links { display: none; }
            .menu-toggle { display: block; }
            .section { padding: 84px 0; }
            .reveal.from-left, .reveal.from-right { transform: translate3d(0, 40px, 0); }
            .hero { padding-top: 100px; }
            .hero-grid, .concept-grid, .categories-grid, .feature-row, .principles-grid, .footer-grid { grid-template-columns: 1fr; }
            .hero-grid { gap: 0; }
            .planet-wrap { position: absolute; z-index: 0; right: -38%; top: 6%; width: 120%; opacity: .5; pointer-events: none; }
            .chip { display: none; }
            .scroll-cue { display: none; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .stat-big:nth-child(2) { border-right: none; }
            .stat-big:nth-child(-n+2) { border-bottom: 1px solid var(--card-border); }
            .feature-row { gap: 40px; }
            .feature-row.second { margin-top: 80px; }
            .org-row { flex-direction: column; align-items: center; }

            .steps-wrap { padding-left: 38px; }
            .steps-wrap .track { top: 0; bottom: 0; left: 6px; right: auto; width: 2px; height: auto; }
            .steps-wrap .track i { width: 100%; height: 0; }
            .process-steps { grid-template-columns: 1fr; }
            .step { margin-top: 0; }
            .step .dot { top: 28px; left: -38px; }

            .flow { flex-direction: column; gap: 30px; margin: 50px 0 44px; text-align: left; }
            .flow .track { top: 28px; bottom: 28px; left: 27px; right: auto; width: 2px; height: auto; }
            .flow .track i { width: 100%; height: 0; }
            .flow-node { flex-direction: row; align-items: center; gap: 18px; text-align: left; min-height: 56px; }
            .flow-ico { margin-bottom: 0; flex-shrink: 0; }
            .flow-node small { max-width: none; margin: 2px 0 0; }
            .flow-section { text-align: left; }
            .flow-section .section-title { margin-left: 0; }
            .flow-note { margin: 0; }
            .orbit.o3 { display: none; }
        }
        @media (max-width: 600px) {
            .hero-actions { flex-direction: column; }
            .btn { width: 100%; justify-content: center; }
            .portfolio-mock { padding: 26px 20px; }
            .feature-visual { padding: 28px 22px; }
            .stat-big { padding: 32px 14px; }
            .cta-band { padding: 110px 20px; }
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; transition-delay: 0s !important; }
            .reveal, .hero-fade, .ch, .planet-float, .w > span, .asset-row { opacity: 1 !important; transform: none !important; filter: none !important; }
            .org-connector, .check, .sc-bar b, .risk-segment.active::after { transform: none !important; }
            .spark-line { stroke-dashoffset: 0 !important; }
            .spark-area { opacity: 1 !important; }
            .marquee-track { animation: none; }
        }
    </style>
    <noscript>
        <style>
            .loader { display: none; }
            body.is-loading { overflow: auto; }
            .reveal, .hero-fade, .ch, .planet-float, .asset-row { opacity: 1 !important; transform: none !important; filter: none !important; }
            nav { transform: none; }
            .org-connector, .check, .sc-bar b { transform: none !important; }
            .spark-line { stroke-dashoffset: 0 !important; }
            .risk-segment.active::after { transform: none !important; }
        </style>
    </noscript>
</head>
<body class="is-loading">
    <!-- Failsafe: never leave a visitor stuck behind the loader -->
    <script>
        setTimeout(function () {
            document.body.classList.add('ready');
            document.body.classList.remove('is-loading');
            var l = document.getElementById('loader');
            if (l) { l.classList.add('done'); }
        }, 10000);
    </script>

    <!-- Loader -->
    <div class="loader" id="loader" role="status" aria-label="Loading Saturn">
        <canvas id="loaderCanvas" aria-hidden="true"></canvas>
        <div class="ml-meta" aria-hidden="true">
            <div class="ml-row"><span id="mlLabel">Scanning the horizon</span><span id="mlPct">0%</span></div>
            <div class="ml-bar"><b id="mlBar"></b></div>
        </div>
    </div>

    <div class="progress" id="progress"></div>
<div class="bg-glow"></div>
<canvas id="stars" aria-hidden="true"></canvas>
<div class="cursor-glow" id="cursorGlow" aria-hidden="true"></div>

    <!-- Navigation -->
    <nav id="nav">
        <div class="container nav-inner">
            <a href="#top" class="logo" aria-label="Saturn home">
                <img src="{{ asset('images/v5yuA.png') }}" alt="Saturn Logo" class="logo-img">
                <img src="{{ asset('images/text.svg') }}" alt="" style="max-width: 150px;">
            </a>
            <ul class="nav-links">
                <li><a href="#concept">Concept</a></li>
                <li><a href="#structure">Structure</a></li>
                <li><a href="#categories">Investments</a></li>
                <li><a href="#process">Process</a></li>
                <li><a href="#portfolio">Portfolio</a></li>
                <li>
                    @if (Route::has('login'))
                        <div>
                            @auth
                                <a href="{{ url('/dashboard') }}" class="nav-cta">Dashboard</a>
                            @else
                                <a href="{{ route('register') }}" class="nav-cta">Get Started</a>
                            @endauth
                        </div>
                    @endif
                </li>
            </ul>
            <button class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false">☰</button>
        </div>
    </nav>

    <div class="mobile-menu" id="mobileMenu">
        <a href="#concept">Concept</a>
        <a href="#structure">Structure</a>
        <a href="#categories">Investments</a>
        <a href="#process">Process</a>
        <a href="#portfolio">Portfolio</a>
        @if (Route::has('login'))
            @auth
                <a href="{{ url('/dashboard') }}" class="nav-cta">Dashboard</a>
            @else
                <a href="{{ route('register') }}" class="nav-cta">Get Started</a>
            @endauth
        @endif
    </div>

    <main>
    <!-- Hero -->
    <section class="hero" id="top">
        <div class="aurora a1" data-parallax="0.12"></div>
        <div class="aurora a2" data-parallax="0.06"></div>
        <div class="container hero-grid">
            <div class="hero-content" id="heroContent">
                <div class="hero-badge hero-fade" style="--d:200"><span class="pulse"></span> Pre-registration is open</div>
                <h1 class="hero-title" aria-label="Saturn">
                    <span class="ch" style="--i:0" aria-hidden="true">S</span><span class="ch" style="--i:1" aria-hidden="true">A</span><span class="ch gold" style="--i:2" aria-hidden="true">T</span><span class="ch gold" style="--i:3" aria-hidden="true">U</span><span class="ch" style="--i:4" aria-hidden="true">R</span><span class="ch" style="--i:5" aria-hidden="true">N</span>
                </h1>
                <p class="hero-tagline hero-fade" style="--d:1000">Own a share of what the world runs on.</p>
                <p class="hero-sub hero-fade" style="--d:1200">
                    Saturn gives everyday investors access to carefully selected real-world assets — businesses and infrastructure that produce, operate and earn in the physical economy. See the asset. Understand the numbers. Decide for yourself.
                </p>
                <div class="hero-actions hero-fade" style="--d:1400">
                    <a href="#concept" class="btn btn-primary magnetic">Explore Saturn</a>
                    <a href="#structure" class="btn btn-secondary magnetic">How it works</a>
                </div>
            </div>

            <div class="planet-wrap" data-parallax="-0.07">
                <div class="planet-float">
                    <canvas id="planet" aria-hidden="true"></canvas>
                    <div class="chip c1" aria-hidden="true"><span class="ico">⚡</span><div><b>Wind park</b><small>Saturn Income</small></div></div>
                    <div class="chip c2" aria-hidden="true"><span class="ico">🍎</span><div><b>Young orchard</b><small>Saturn Growth</small></div></div>
                    <div class="chip c3" aria-hidden="true"><span class="ico">🌾</span><div><b>Land awaiting development</b><small>Saturn Opportunity</small></div></div>
                </div>
            </div>
        </div>
        <div class="scroll-cue hero-fade" id="scrollCue" style="--d:1800" aria-hidden="true">
            <div class="mouse"></div>
            <span>Scroll</span>
        </div>
    </section>

    <!-- Marquee -->
    <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
            <span>Orchards</span><span>Wind parks</span><span>Solar parks</span><span>Rented real estate</span><span>Infrastructure</span><span>Agricultural land</span><span>Farms</span><span>Energy projects</span>
            <span>Orchards</span><span>Wind parks</span><span>Solar parks</span><span>Rented real estate</span><span>Infrastructure</span><span>Agricultural land</span><span>Farms</span><span>Energy projects</span>
        </div>
    </div>

    <!-- Concept -->
    <section class="section" id="concept">
        <div class="container">
            <span class="section-label io">The idea</span>
            <h2 class="section-title split io">A different way to own real assets.</h2>
            <p class="section-lead reveal" style="--d:150ms">
                Some of the world’s most productive assets are difficult to own directly. They require large amounts of capital, specialist knowledge and years of commitment. Saturn brings the structure around them so investors can participate through clearly defined investments — without having to run the orchard, maintain the turbines or manage the property themselves.
            </p>

            <div class="concept-grid">
                <div>
                    <div class="reveal from-left" style="margin-bottom: 24px;">
                        <div class="concept-card spot fill" data-spot>
                            <h3>Know what you own</h3>
                            <p>Your investment is tied to a defined legal and economic interest in a specific project. Your account shows the asset, your ownership interest, the cash it generates, its valuation methodology and the risks involved. The technology stays in the background. The ownership is the point.</p>
                        </div>
                    </div>
                    <div class="reveal from-left" style="--d:150ms">
                        <div class="concept-card spot fill" data-spot>
                            <h3>One project. One structure.</h3>
                            <p>Each project is structured separately where appropriate, so its assets, liabilities, cash flows and investor interests can be clearly identified. Saturn is the platform around the investments — not a black box holding everything together.</p>
                        </div>
                    </div>
                </div>
                <div>
                    <ul class="concept-list">
                        <li class="reveal" style="--d:0ms"><span class="check" style="--d:0ms">✓</span> Access assets without buying the whole asset</li>
                        <li class="reveal" style="--d:90ms"><span class="check" style="--d:90ms">✓</span> Participate in the economics of productive assets</li>
                        <li class="reveal" style="--d:180ms"><span class="check" style="--d:180ms">✓</span> Clear legal structure for each project</li>
                        <li class="reveal" style="--d:270ms"><span class="check" style="--d:270ms">✓</span> Independent analysis before an asset reaches investors</li>
                        <li class="reveal" style="--d:360ms"><span class="check" style="--d:360ms">✓</span> See the downside, not just the headline return</li>
                        <li class="reveal" style="--d:450ms"><span class="check" style="--d:450ms">✓</span> A path to liquidity where the legal and market conditions support it</li>
                        <li class="reveal" style="--d:540ms"><span class="check" style="--d:540ms">✓</span> Capital is at risk. Saturn never sells certainty.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid reveal pop">
                <div class="stat-big">
                    <div class="stat-num" data-count data-from="0" data-to="4">4</div>
                    <div class="stat-cap">stages of scrutiny before an asset is shown</div>
                </div>
                <div class="stat-big">
                    <div class="stat-num" data-count data-from="0" data-to="3" data-delay="150">3</div>
                    <div class="stat-cap">investment tiers, from Income to Opportunity</div>
                </div>
                <div class="stat-big">
                    <div class="stat-num" data-count data-from="0" data-to="6" data-delay="300">6</div>
                    <div class="stat-cap">principles built into the structure</div>
                </div>
                <div class="stat-big">
                    <div class="stat-num" data-count data-from="99" data-to="0" data-delay="450">0</div>
                    <div class="stat-cap">guaranteed returns. Capital is at risk.</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Structure -->
    <section class="section structure" id="structure">
        <div class="container">
            <span class="section-label io">Built around the asset</span>
            <h2 class="section-title split io">The platform is simple. The structure behind it is not.</h2>
            <p class="section-lead reveal" style="--d:150ms">
                Saturn separates the technology, investment platform, project ownership and day-to-day operations. That lets professional operators do what they are good at, while Saturn focuses on sourcing, structuring, oversight and investor experience.
            </p>

            <div class="org-chart">
                <div class="org-node primary reveal pop">
                    <div class="label">Holding</div>
                    <div class="name">SATURN GROUP</div>
                </div>
                <div class="org-connector io" style="--d:200ms"></div>
                <div class="org-row">
                    <div class="org-node reveal pop" style="--d:100ms">
                        <div class="label">Technology + UX</div>
                        <div class="name">Saturn Tech</div>
                    </div>
                    <div class="org-node reveal pop" style="--d:250ms">
                        <div class="label">Structuring</div>
                        <div class="name">Saturn Capital</div>
                    </div>
                </div>
                <div class="org-connector io"></div>
                <div class="org-node primary reveal pop">
                    <div class="label">Company entity per project</div>
                    <div class="name">ASSET SPV / PROJECT</div>
                </div>
                <div class="org-connector io"></div>
                <div class="org-row">
                    <div class="org-node reveal pop" style="--d:100ms">
                        <div class="label">Owns the asset</div>
                        <div class="name">Asset</div>
                        <div class="sub">Orchard · Farm · Wind · RE</div>
                    </div>
                    <div class="org-node reveal pop" style="--d:250ms">
                        <div class="label">Operates it</div>
                        <div class="name">Operator</div>
                        <div class="sub">Farmer · Energy co.</div>
                    </div>
                </div>
                <div class="org-connector io"></div>
                <div class="org-node reveal pop">
                    <div class="label">Generated by operations</div>
                    <div class="name">CASH FLOW</div>
                </div>
                <div class="org-connector io"></div>
                <div class="org-node primary reveal pop">
                    <div class="label">Receive distributions</div>
                    <div class="name">INVESTORS</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Investments -->
    <section class="section" id="categories">
        <div class="container">
            <span class="section-label io">Choose your exposure</span>
            <h2 class="section-title split io">Different assets. Different reasons to invest.</h2>
            <p class="section-lead reveal" style="--d:150ms">
                Not every asset should behave the same way. Some are built around established cash flow. Others require capital to grow. Others carry more uncertainty in exchange for greater potential. Saturn makes those differences visible.
            </p>

            <div class="categories-grid">
                <div class="reveal fill" style="--d:0ms">
                    <div class="cat-card spot" data-spot data-tilt>
                        <div class="cat-icon">📈</div>
                        <h3>Saturn Income</h3>
                        <p>Established assets with operating history and visible cash flow.</p>
                        <ul class="cat-examples">
                            <li>Wind &amp; solar parks</li>
                            <li>Rented real estate</li>
                            <li>Infrastructure assets</li>
                        </ul>
                        <div class="meter"><span>Uncertainty</span><i class="on" style="--i:0"></i><i style="--i:1"></i><i style="--i:2"></i></div>
                    </div>
                </div>
                <div class="reveal fill" style="--d:150ms">
                    <div class="cat-card spot" data-spot data-tilt>
                        <div class="cat-icon" style="animation-delay:-1.5s">🌱</div>
                        <h3>Saturn Growth</h3>
                        <p>Assets where growth, improvement or appreciation can drive the investment case.</p>
                        <ul class="cat-examples">
                            <li>Agricultural land</li>
                            <li>Young orchards</li>
                            <li>Real-estate developments</li>
                        </ul>
                        <div class="meter"><span>Uncertainty</span><i class="on" style="--i:0"></i><i class="on" style="--i:1"></i><i style="--i:2"></i></div>
                    </div>
                </div>
                <div class="reveal fill" style="--d:300ms">
                    <div class="cat-card spot" data-spot data-tilt>
                        <div class="cat-icon" style="animation-delay:-3s">⚡</div>
                        <h3>Saturn Opportunity</h3>
                        <p>Earlier-stage or turnaround opportunities where uncertainty is materially higher.</p>
                        <ul class="cat-examples">
                            <li>Farms needing modernization</li>
                            <li>Energy projects in development</li>
                            <li>Land awaiting development</li>
                        </ul>
                        <div class="meter"><span>Uncertainty</span><i class="on" style="--i:0"></i><i class="on" style="--i:1"></i><i class="on" style="--i:2"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Process -->
    <section class="section process-bg" id="process">
        <div class="container">
            <span class="section-label io">Before you see it</span>
            <h2 class="section-title split io">Most assets never make it onto Saturn.</h2>
            <p class="section-lead reveal" style="--d:150ms">
                An opportunity has to survive financial, legal, operational and market scrutiny before it becomes an investment opportunity. The objective is not to fill the platform with deals. It is to find a small number worth presenting.
            </p>

            <div class="steps-wrap" id="stepsWrap">
                <div class="track"><i></i></div>
                <div class="process-steps">
                    <div class="step"><span class="dot"></span><span class="step-num">01</span><h4>Find</h4><p>We source assets directly from owners, operators, developers and specialist networks.</p></div>
                    <div class="step"><span class="dot"></span><span class="step-num">02</span><h4>Screen</h4><p>We test the economics: revenue, costs, CAPEX, valuation, market conditions, operator quality and downside scenarios.</p></div>
                    <div class="step"><span class="dot"></span><span class="step-num">03</span><h4>Verify</h4><p>Company, financial, operational and environmental diligence. Material assumptions are challenged and valuations are independently assessed where appropriate.</p></div>
                    <div class="step"><span class="dot"></span><span class="step-num">04</span><h4>Decide</h4><p>The investment committee (CEO, CFO, Risk, Legal and a sector specialist) votes Approve or Reject.</p></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Portfolio example -->
    <section class="section" id="portfolio">
        <div class="container">
            <div class="feature-row">
                <div>
                    <span class="section-label io">The investor view</span>
                    <h2 class="section-title split io">Know where your money is.</h2>
                    <p class="section-lead reveal" style="margin-bottom: 24px; --d:150ms">
                        Saturn should never make an investment feel like a number on a screen. Your portfolio connects every position to the underlying asset — what it owns, how it performs, what it has paid out and what could go wrong.
                    </p>
                    <ul class="concept-list check-list">
                        <li class="reveal" style="--d:0ms"><span class="check">✓</span> What you invested. What it is worth. What you have received.</li>
                        <li class="reveal" style="--d:90ms"><span class="check" style="--d:90ms">✓</span> How your capital is allocated</li>
                        <li class="reveal" style="--d:180ms"><span class="check" style="--d:180ms">✓</span> Cash-flow expectations, clearly labelled as estimates</li>
                        <li class="reveal" style="--d:270ms"><span class="check" style="--d:270ms">✓</span> Risk and liquidity at the asset level</li>
                    </ul>
                </div>
                <div class="reveal from-right" style="perspective:1200px;">
                    <div class="portfolio-mock" data-tilt data-spot>
                        <div class="portfolio-header">
                            <div>
                                <div class="stat-label">Your Portfolio</div>
                                <div class="portfolio-total" data-count data-from="0" data-to="12450" data-prefix="€">€12,450</div>
                            </div>
                            <div style="text-align:right;">
                                <div class="portfolio-change"><span data-count data-from="0" data-to="684" data-prefix="+€">+€684</span> · <span data-count data-from="0" data-to="5.8" data-decimals="1" data-prefix="+" data-suffix="%">+5.8%</span></div>
                                <div class="stat-label">earned</div>
                            </div>
                        </div>
                        <svg class="spark" viewBox="0 0 200 64" preserveAspectRatio="none" aria-hidden="true">
                            <defs>
                                <linearGradient id="sparkFill" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0" stop-color="#C6A15B" stop-opacity=".35"/>
                                    <stop offset="1" stop-color="#C6A15B" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            <path class="spark-area" d="M0 56 C20 52 30 55 45 42 S75 38 92 28 S120 31 140 16 S172 20 200 6 L200 64 L0 64 Z" fill="url(#sparkFill)"/>
                            <path class="spark-line" pathLength="1" d="M0 56 C20 52 30 55 45 42 S75 38 92 28 S120 31 140 16 S172 20 200 6"/>
                        </svg>
                        <div class="portfolio-stats">
                            <div class="stat">
                                <div class="stat-label">Expected / year</div>
                                <div class="stat-value" data-count data-from="0" data-to="950" data-prefix="€">€950</div>
                            </div>
                            <div class="stat">
                                <div class="stat-label">Assets</div>
                                <div class="stat-value" data-count data-from="0" data-to="3">3</div>
                            </div>
                        </div>
                        <div class="my-assets">My Assets</div>
                        <div class="asset-row" style="--i:0">
                            <div class="asset-icon">🍎</div>
                            <div class="asset-info">
                                <div class="asset-name">Apple Orchard #04</div>
                                <div class="asset-meta">0.15% · Risk 3/5 · Low liquidity</div>
                            </div>
                            <div class="asset-amount">
                                €3,000
                                <div class="asset-yield">~€240/yr</div>
                            </div>
                        </div>
                        <div class="asset-row" style="--i:1">
                            <div class="asset-icon">⚡</div>
                            <div class="asset-info">
                                <div class="asset-name">Wind Park #12</div>
                                <div class="asset-meta">0.08% · Risk 2/5 · Medium</div>
                            </div>
                            <div class="asset-amount">
                                €5,000
                                <div class="asset-yield">~€410/yr</div>
                            </div>
                        </div>
                        <div class="asset-row" style="--i:2">
                            <div class="asset-icon">🏠</div>
                            <div class="asset-info">
                                <div class="asset-name">Residential #07</div>
                                <div class="asset-meta">0.22% · Risk 2/5 · Medium</div>
                            </div>
                            <div class="asset-amount">
                                €4,450
                                <div class="asset-yield">~€300/yr</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Risk & scenarios -->
            <div class="feature-row second">
                <div class="reveal from-left" style="order:2;">
                    <div class="feature-visual spot" data-spot>
                        <div style="font-weight:700;margin-bottom:4px;">Apple Orchard #04</div>
                        <div style="font-size:0.85rem;color:var(--muted);margin-bottom:8px;">Romania · 120 ha · Risk 3/5</div>
                        <div class="risk-bar">
                            <div class="risk-segment active" style="--i:0"></div>
                            <div class="risk-segment active" style="--i:1"></div>
                            <div class="risk-segment active" style="--i:2"></div>
                            <div class="risk-segment"></div>
                            <div class="risk-segment"></div>
                        </div>
                        <div class="scenario-grid">
                            <div class="scenario down">
                                <div class="scenario-label">Downside</div>
                                <div class="scenario-value" data-count data-from="0" data-to="8" data-prefix="−" data-suffix="%">−8%</div>
                                <div class="sc-bar"><b style="--h:34%;--i:0"></b></div>
                            </div>
                            <div class="scenario base">
                                <div class="scenario-label">Base</div>
                                <div class="scenario-value" data-count data-from="0" data-to="7.2" data-decimals="1" data-prefix="+" data-suffix="%">+7.2%</div>
                                <div class="sc-bar"><b style="--h:62%;--i:1"></b></div>
                            </div>
                            <div class="scenario up">
                                <div class="scenario-label">Upside</div>
                                <div class="scenario-value" data-count data-from="0" data-to="14.5" data-decimals="1" data-prefix="+" data-suffix="%">+14.5%</div>
                                <div class="sc-bar"><b style="--h:100%;--i:2"></b></div>
                            </div>
                        </div>
                        <div class="risk-foot">Target holding · 6.8 years · Min. €500 · Liquidity C</div>
                    </div>
                </div>
                <div style="order:1;">
                    <span class="section-label io">Nothing important hidden</span>
                    <h2 class="section-title split io">Returns are a scenario, not a promise.</h2>
                    <p class="section-lead reveal" style="margin-bottom: 24px; --d:150ms">
                        A projected return is only useful when you understand what has to happen to achieve it. Saturn presents the assumptions behind the investment, including downside cases, liquidity constraints and the possibility of losing capital.
                    </p>
                    <p class="reveal" style="color:var(--muted);font-size:0.95rem;--d:250ms">
                        We will never build the brand around guaranteed returns or easy money. Investments carry risk. Some will perform well. Some will disappoint. The job is to make the decision and the risks clear.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Principles -->
    <section class="section process-bg">
        <div class="container">
            <span class="section-label io">What we believe</span>
            <h2 class="section-title split io" style="margin-bottom:56px;">Trust is built into the structure.</h2>

            <div class="principles-grid">
                <div class="reveal fill" style="--d:0ms"><div class="principle spot" data-spot>
                    <h4><i></i>Skin in the game</h4>
                    <p>Where appropriate and legally feasible, Saturn or the sponsor can invest alongside investors. Alignment should be visible, not just promised.</p>
                </div></div>
                <div class="reveal fill" style="--d:100ms"><div class="principle spot" data-spot>
                    <h4><i></i>Aligned incentives</h4>
                    <p>Fees should be understandable, competitive and connected to the work and value created. The economics must make sense for investors as well as Saturn.</p>
                </div></div>
                <div class="reveal fill" style="--d:0ms"><div class="principle spot" data-spot>
                    <h4><i></i>Independent valuation</h4>
                    <p>Estimated values are identified as estimates. Important assets are independently valued or reviewed at appropriate intervals.</p>
                </div></div>
                <div class="reveal fill" style="--d:100ms"><div class="principle spot" data-spot>
                    <h4><i></i>Open the file</h4>
                    <p>Investors should be able to understand the investment case from the underlying documentation, not from a sales pitch.</p>
                </div></div>
                <div class="reveal fill" style="--d:0ms"><div class="principle spot" data-spot>
                    <h4><i></i>Prepare for reality</h4>
                    <p>Good assets still face bad years. Reserves, insurance and contingency planning are part of underwriting — not emergency fixes.</p>
                </div></div>
                <div class="reveal fill" style="--d:100ms"><div class="principle spot" data-spot>
                    <h4><i></i>Liquidity without fiction</h4>
                    <p>A marketplace does not magically make an illiquid asset liquid. Where a secondary market is legally available, Saturn can provide the infrastructure — while showing the actual price, volume and liquidity conditions.</p>
                </div></div>
            </div>
        </div>
    </section>

    <!-- Money flow -->
    <section class="section flow-section">
        <div class="container">
            <span class="section-label io">The money flow</span>
            <h2 class="section-title split io">Capital → asset → operations → cash flow → investor</h2>

            <div class="flow" id="flow">
                <div class="track"><i></i></div>
                <div class="flow-node"><div class="flow-ico">💶</div><div><b>Capital</b><small>Invested into a project</small></div></div>
                <div class="flow-node"><div class="flow-ico">🌾</div><div><b>Asset</b><small>Held by the project SPV</small></div></div>
                <div class="flow-node"><div class="flow-ico">⚙️</div><div><b>Operations</b><small>Run by the operator</small></div></div>
                <div class="flow-node"><div class="flow-ico">💧</div><div><b>Cash flow</b><small>Generated by operations</small></div></div>
                <div class="flow-node"><div class="flow-ico">🤝</div><div><b>Investor</b><small>Receives distributions</small></div></div>
            </div>

            <p class="flow-note reveal">
                The technology is there to make ownership, reporting and transactions easier. It is not the investment. The investment is the underlying asset and the economic rights attached to it.
            </p>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta-band" id="cta">
        <div class="orbits" aria-hidden="true">
            <span class="orbit o1"><i></i></span>
            <span class="orbit o2"><i></i></span>
            <span class="orbit o3"><i></i></span>
        </div>
        <div class="container cta-inner">
            <h2 class="split io">Own something that does something.</h2>
            <p class="reveal" style="--d:200ms">Saturn is being built as a transparent platform for structured investment in productive real-world assets. Join early and follow the platform as the first opportunities take shape.</p>
            <div class="reveal pop" style="--d:350ms"><a href="/preregister" class="btn btn-primary btn-lg magnetic">Join Saturn</a></div>
        </div>
    </section>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="#top" class="logo">
                        <img src="{{ asset('images/v5yuA.png') }}" alt="Saturn Logo" class="logo-img">
                        <img src="{{ asset('images/text.svg') }}" alt="" style="max-width: 150px;">
                    </a>
                    <p>A platform for structured access to productive real-world assets — built around transparency, disciplined underwriting and long-term ownership.</p>
                </div>
                <div class="footer-col">
                    <h5>Saturn</h5>
                    <ul>
                        <li><a href="#concept">Concept</a></li>
                        <li><a href="#structure">Structure</a></li>
                        <li><a href="#categories">Investments</a></li>
                        <li><a href="#process">Process</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h5>Investments</h5>
                    <ul>
                        <li><a href="#categories">Income</a></li>
                        <li><a href="#categories">Growth</a></li>
                        <li><a href="#categories">Opportunity</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h5>Company</h5>
                    <ul>
                        <li><a href="#">Risk &amp; disclosures</a></li>
                        <li><a href="#">Terms</a></li>
                        <li><a href="#">Privacy</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <div class="disclaimer">
                    This is a business architecture concept, not legal advice. Before accepting capital from the public, the instrument structure, SPVs, platform, profit distribution and any secondary market must be properly framed under the applicable law of the launch jurisdiction (including ECSPR / ESMA requirements where relevant). Capital is at risk.
                </div>
                <div>© 2026 Saturn Group</div>
            </div>
        </div>
    </footer>

    <script>
(function () {
    'use strict';

    var $ = function (s, c) { return (c || document).querySelector(s); };
    var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var mqMobile = window.matchMedia('(max-width: 900px)');
    var clamp = function (v, a, b) { return Math.min(b, Math.max(a, v)); };
    var lerp = function (a, b, t) { return a + (b - a) * t; };

    /* ---------- Split headings into words ---------- */
    $$('.split').forEach(function (el) {
        var text = el.textContent.trim().replace(/\s+/g, ' ');
        el.setAttribute('aria-label', text);
        el.textContent = '';
        var words = text.split(' ');
        words.forEach(function (w, i) {
            var outer = document.createElement('span');
            outer.className = 'w';
            outer.setAttribute('aria-hidden', 'true');
            var inner = document.createElement('span');
            inner.style.setProperty('--i', i);
            inner.textContent = w;
            outer.appendChild(inner);
            el.appendChild(outer);
            if (i < words.length - 1) { el.appendChild(document.createTextNode(' ')); }
        });
    });

    /* ---------- Count-up ---------- */
    function runCount(el) {
        var to = parseFloat(el.dataset.to);
        var from = parseFloat(el.dataset.from || 0);
        var dec = parseInt(el.dataset.decimals || 0, 10);
        var pre = el.dataset.prefix || '';
        var suf = el.dataset.suffix || '';
        var delay = parseInt(el.dataset.delay || 0, 10);
        var dur = 1700;
        function fmt(v) {
            return pre + v.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suf;
        }
        if (reduce) { el.textContent = fmt(to); return; }
        el.textContent = fmt(from);
        var t0 = performance.now() + delay;
        (function frame(now) {
            var p = clamp((now - t0) / dur, 0, 1);
            var e = p === 1 ? 1 : 1 - Math.pow(2, -10 * p);
            el.textContent = fmt(lerp(from, to, e));
            if (p < 1) { requestAnimationFrame(frame); }
        })(performance.now());
    }

    /* ---------- Intersection reveals ---------- */
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    en.target.classList.add('in');
                    io.unobserve(en.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -6% 0px' });
        $$('.reveal, .io').forEach(function (el) { io.observe(el); });

        var cio = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    runCount(en.target);
                    cio.unobserve(en.target);
                }
            });
        }, { threshold: 0.6 });
        $$('[data-count]').forEach(function (el) { cio.observe(el); });

        var sections = $$('section[id]');
        var navLinks = $$('.nav-links a[href^="#"]');
        var sio = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    navLinks.forEach(function (a) {
                        a.classList.toggle('active', a.getAttribute('href') === '#' + en.target.id);
                    });
                }
            });
        }, { rootMargin: '-45% 0px -50% 0px' });
        sections.forEach(function (s) { sio.observe(s); });
    } else {
        $$('.reveal, .io').forEach(function (el) { el.classList.add('in'); });
    }

    /* ---------- Spotlight, tilt, magnetic ---------- */
    $$('[data-spot]').forEach(function (el) {
        el.addEventListener('pointermove', function (e) {
            var r = el.getBoundingClientRect();
            el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            el.style.setProperty('--my', (e.clientY - r.top) + 'px');
        });
    });

    if (fine && !reduce) {
        $$('[data-tilt]').forEach(function (el) {
            el.addEventListener('pointermove', function (e) {
                var r = el.getBoundingClientRect();
                var x = (e.clientX - r.left) / r.width - 0.5;
                var y = (e.clientY - r.top) / r.height - 0.5;
                el.classList.add('moving');
                el.style.transform = 'perspective(900px) rotateX(' + (-y * 9) + 'deg) rotateY(' + (x * 11) + 'deg) translateY(-4px)';
            });
            el.addEventListener('pointerleave', function () {
                el.classList.remove('moving');
                el.style.transform = '';
            });
        });

        $$('.magnetic').forEach(function (el) {
            el.addEventListener('pointermove', function (e) {
                var r = el.getBoundingClientRect();
                var dx = e.clientX - (r.left + r.width / 2);
                var dy = e.clientY - (r.top + r.height / 2);
                el.style.transform = 'translate(' + (dx * 0.18) + 'px,' + (dy * 0.3) + 'px)';
            });
            el.addEventListener('pointerleave', function () { el.style.transform = ''; });
        });
    }

    /* ---------- Mobile menu ---------- */
    var toggle = $('#menuToggle');
    var menu = $('#mobileMenu');
    function setMenu(open) {
        menu.classList.toggle('open', open);
        document.body.classList.toggle('menu-open', open);
        toggle.textContent = open ? '✕' : '☰';
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }
    toggle.addEventListener('click', function () { setMenu(!menu.classList.contains('open')); });
    $$('a', menu).forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
    addEventListener('keydown', function (e) { if (e.key === 'Escape') { setMenu(false); } });

    /* ---------- Scroll-linked tracks (process + money flow) ---------- */
    function makeTrack(wrap, itemSel, posFn) {
        if (!wrap) { return function () {}; }
        var track = $('.track', wrap);
        var fill = $('i', track);
        var items = $$(itemSel, wrap);
        return function () {
            var vh = window.innerHeight;
            var r = wrap.getBoundingClientRect();
            var p = reduce ? 1 : clamp((vh * 0.82 - r.top) / (r.height + vh * 0.3), 0, 1);
            var vert = mqMobile.matches;
            var len = vert ? track.offsetHeight : track.offsetWidth;
            var start = vert ? track.offsetTop : track.offsetLeft;
            var L = p * len;
            if (vert) { fill.style.height = L + 'px'; fill.style.width = ''; }
            else { fill.style.width = L + 'px'; fill.style.height = ''; }
            items.forEach(function (it) {
                var pos = posFn(it, vert) - start;
                it.classList.toggle('on', p >= 0.985 || L >= pos - 2);
            });
        };
    }
    var updateSteps = makeTrack($('#stepsWrap'), '.step', function (it, vert) {
        return vert ? it.offsetTop + 35 : it.offsetLeft + 29;
    });
    var updateFlow = makeTrack($('#flow'), '.flow-node', function (it, vert) {
        return vert ? it.offsetTop + 28 : it.offsetLeft + it.offsetWidth / 2;
    });

    /* ---------- Scroll handler ---------- */
    var nav = $('#nav');
    var prog = $('#progress');
    var heroContent = $('#heroContent');
    var cue = $('#scrollCue');
    var parallaxEls = $$('[data-parallax]');
    var ticking = false;

    function onScroll() {
        if (ticking) { return; }
        ticking = true;
        requestAnimationFrame(function () {
            ticking = false;
            var y = window.scrollY;
            var max = document.documentElement.scrollHeight - window.innerHeight;
            nav.classList.toggle('scrolled', y > 40);
            prog.style.setProperty('--sp', max > 0 ? (y / max).toFixed(4) : 0);
            if (!reduce) {
                parallaxEls.forEach(function (el) {
                    var f = parseFloat(el.dataset.parallax);
                    el.style.transform = 'translate3d(0,' + (y * f).toFixed(1) + 'px,0)';
                });
                if (y < window.innerHeight * 1.2) {
                    var k = clamp(y / (window.innerHeight * 0.7), 0, 1);
                    heroContent.style.opacity = String(1 - k);
                    heroContent.style.transform = 'translate3d(0,' + (y * 0.16).toFixed(1) + 'px,0)';
                }
            }
            cue.classList.toggle('hide', y > 80);
            updateSteps();
            updateFlow();
        });
    }
    addEventListener('scroll', onScroll, { passive: true });
    addEventListener('resize', onScroll);
    window.addEventListener('load', onScroll);
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(onScroll); }
    onScroll();

    /* ---------- Pointer state ---------- */
    var mouse = { x: 0, y: 0, px: window.innerWidth / 2, py: window.innerHeight / 2 };
    var sm = { x: 0, y: 0 };
    addEventListener('pointermove', function (e) {
        mouse.x = e.clientX / window.innerWidth - 0.5;
        mouse.y = e.clientY / window.innerHeight - 0.5;
        mouse.px = e.clientX;
        mouse.py = e.clientY;
    }, { passive: true });

    var glow = $('#cursorGlow');
    var gx = mouse.px, gy = mouse.py;
    if (fine && !reduce) { glow.classList.add('on'); }

    /* ---------- Starfield ---------- */
    var sCv = $('#stars');
    var sCtx = sCv.getContext('2d');
    var SW = 0, SH = 0, stars = [], shoots = [], nextShoot = performance.now() + 3500;

    function initStars() {
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        var w = window.innerWidth, h = window.innerHeight;
        if (w === SW && Math.abs(h - SH) < 160) { return; }
        SW = w; SH = h;
        sCv.width = w * dpr; sCv.height = h * dpr;
        sCv.style.width = w + 'px'; sCv.style.height = h + 'px';
        sCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
        var n = Math.round(w * h / 5200);
        stars = [];
        for (var i = 0; i < n; i++) {
            stars.push({
                x: Math.random() * w, y: Math.random() * h, z: Math.random() * 0.9 + 0.1,
                tw: Math.random() * Math.PI * 2, sp: 0.5 + Math.random() * 1.6, gold: Math.random() < 0.2
            });
        }
    }

    function drawStars(now, dt) {
        sCtx.clearRect(0, 0, SW, SH);
        var sy = window.scrollY;
        for (var i = 0; i < stars.length; i++) {
            var s = stars[i];
            var y = (((s.y - sy * s.z * 0.28 - sm.y * s.z * 26) % SH) + SH) % SH;
            var x = s.x + sm.x * s.z * 30;
            var a = (0.25 + 0.75 * (0.5 + 0.5 * Math.sin(now * 0.001 * s.sp + s.tw))) * (0.35 + s.z * 0.65);
            sCtx.fillStyle = s.gold ? 'rgba(234,208,143,' + a.toFixed(3) + ')' : 'rgba(245,242,234,' + a.toFixed(3) + ')';
            sCtx.beginPath();
            sCtx.arc(x, y, s.z * 1.25, 0, 6.2832);
            sCtx.fill();
        }
        if (!reduce && now > nextShoot) {
            shoots.push({ x: Math.random() * SW * 0.7 + SW * 0.25, y: Math.random() * SH * 0.35, vx: 0.7 + Math.random() * 0.4, vy: 0.3 + Math.random() * 0.2, life: 0, max: 1000 });
            nextShoot = now + 4500 + Math.random() * 6500;
        }
        for (var j = shoots.length - 1; j >= 0; j--) {
            var sh = shoots[j];
            sh.life += dt;
            var k = sh.life / sh.max;
            if (k >= 1) { shoots.splice(j, 1); continue; }
            var hx = sh.x + sh.vx * sh.life * 0.8, hy = sh.y + sh.vy * sh.life * 0.8;
            var tx = hx - sh.vx * 140, ty = hy - sh.vy * 140;
            var g = sCtx.createLinearGradient(tx, ty, hx, hy);
            var al = (1 - k) * 0.9;
            g.addColorStop(0, 'rgba(234,208,143,0)');
            g.addColorStop(1, 'rgba(255,248,225,' + al.toFixed(3) + ')');
            sCtx.strokeStyle = g; sCtx.lineWidth = 1.6;
            sCtx.beginPath(); sCtx.moveTo(tx, ty); sCtx.lineTo(hx, hy); sCtx.stroke();
        }
    }

    /* ---------- Saturn ---------- */
    var pCv = $('#planet');
    var pCtx = pCv.getContext('2d');
    var PW = 0, PH = 0, pVisible = true;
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
        var r = pCv.getBoundingClientRect();
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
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
                var al = band.al * (0.45 + 0.55 * n);
                pCtx.strokeStyle = 'rgba(' + band.rgb + ',' + al.toFixed(3) + ')';
                pCtx.lineWidth = R * 0.016 + 0.4;
                pCtx.beginPath();
                pCtx.ellipse(0, 0, r * R, r * R * ratio, 0, a0, a1);
                pCtx.stroke();
            }
        }
    }

    function grainsHalf(R, ratio, front) {
        for (var i = 0; i < grains.length; i++) {
            var g = grains[i];
            var sn = Math.sin(g.a);
            if ((sn > 0) !== front) { continue; }
            var x = Math.cos(g.a) * g.r * R, y = sn * g.r * R * ratio;
            pCtx.fillStyle = 'rgba(245,242,234,' + (g.al * (front ? 1 : 0.7)).toFixed(3) + ')';
            pCtx.beginPath();
            pCtx.arc(x, y, g.size * (front ? 1.15 : 0.85), 0, 6.2832);
            pCtx.fill();
        }
    }

    function drawMoon(R, ratio, front) {
        var sn = Math.sin(moon.a);
        if ((sn > 0) !== front) { return; }
        var x = Math.cos(moon.a) * moon.r * R, y = sn * moon.r * R * ratio;
        var mr = R * 0.075 * (front ? 1.15 : 0.9);
        var g = pCtx.createRadialGradient(x - mr * 0.4, y - mr * 0.4, mr * 0.1, x, y, mr);
        g.addColorStop(0, '#fff6dc'); g.addColorStop(1, '#6f5a3a');
        pCtx.fillStyle = g;
        pCtx.beginPath(); pCtx.arc(x, y, mr, 0, 6.2832); pCtx.fill();
    }

    function drawPlanet(now, dt) {
        if (!PW) { return; }
        var c = pCtx;
        c.clearRect(0, 0, PW, PH);
        var cx = PW / 2 + sm.x * 16, cy = PH / 2 + sm.y * 12;
        var R = Math.min(PW, PH) * 0.195;
        var tilt = -0.38 + sm.x * 0.12;
        var ratio = 0.27 - sm.y * 0.06;

        if (!reduce) {
            for (var i = 0; i < grains.length; i++) { grains[i].a += grains[i].s * dt * 0.00032 / Math.pow(grains[i].r, 1.5) * 3; }
            moon.a += moon.s * dt * 0.00008;
        }

        var glowG = c.createRadialGradient(cx, cy, R * 0.6, cx, cy, Math.min(PW, PH) * 0.48);
        glowG.addColorStop(0, 'rgba(198,161,91,0.26)');
        glowG.addColorStop(0.55, 'rgba(198,161,91,0.07)');
        glowG.addColorStop(1, 'rgba(198,161,91,0)');
        c.fillStyle = glowG;
        c.fillRect(0, 0, PW, PH);

        c.save();
        c.translate(cx, cy);
        c.rotate(tilt);

        ringHalf(R, ratio, false);
        grainsHalf(R, ratio, false);
        drawMoon(R, ratio, false);

        c.save();
        c.beginPath(); c.arc(0, 0, R, 0, 6.2832); c.clip();
        var drift = Math.sin(now * 0.0003) * 0.012;
        var bg = c.createLinearGradient(0, -R, 0, R);
        for (var s = 0; s < bandStops.length; s++) {
            var off = clamp(bandStops[s][0] + (s % 2 ? drift : -drift) * (s > 0 && s < bandStops.length - 1 ? 1 : 0), 0, 1);
            bg.addColorStop(off, bandStops[s][1]);
        }
        c.fillStyle = bg;
        c.fillRect(-R, -R, R * 2, R * 2);
        var N = 46;
        for (var k = 0; k < N; k++) {
            var yy = -R + (k + 0.5) / N * 2 * R;
            var al = 0.04 + 0.06 * (0.5 + 0.5 * Math.sin(k * 1.9 + now * 0.0006 * (1 + (k % 3) * 0.4)));
            c.fillStyle = (k % 2 ? 'rgba(255,240,200,' : 'rgba(60,35,10,') + al.toFixed(3) + ')';
            c.fillRect(-R, yy, R * 2, (2 * R / N) * 0.8);
        }
        var shG = c.createLinearGradient(0, R * 0.12, 0, R * 0.34);
        shG.addColorStop(0, 'rgba(20,10,0,0)'); shG.addColorStop(0.5, 'rgba(20,10,0,0.4)'); shG.addColorStop(1, 'rgba(20,10,0,0)');
        c.fillStyle = shG;
        c.fillRect(-R, R * 0.12, R * 2, R * 0.22);
        var sh = c.createRadialGradient(-R * 0.42, -R * 0.46, R * 0.1, -R * 0.1, -R * 0.1, R * 1.3);
        sh.addColorStop(0, 'rgba(255,245,215,0.30)');
        sh.addColorStop(0.35, 'rgba(255,245,215,0)');
        sh.addColorStop(0.75, 'rgba(8,10,20,0.55)');
        sh.addColorStop(1, 'rgba(4,6,14,0.93)');
        c.fillStyle = sh;
        c.fillRect(-R, -R, R * 2, R * 2);
        c.restore();

        c.strokeStyle = 'rgba(234,208,143,0.22)';
        c.lineWidth = 1.2;
        c.beginPath(); c.arc(0, 0, R, 0, 6.2832); c.stroke();

        ringHalf(R, ratio, true);
        grainsHalf(R, ratio, true);
        drawMoon(R, ratio, true);

        c.restore();
    }

    /* ---------- Main loop ---------- */
    initStars();
    sizePlanet();
    if ('ResizeObserver' in window) {
        new ResizeObserver(function () { sizePlanet(); if (reduce) { drawPlanet(0, 0); } }).observe(pCv);
    } else {
        addEventListener('resize', sizePlanet);
    }
    addEventListener('resize', function () { initStars(); if (reduce) { drawStars(0, 0); } });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (e) { pVisible = e[0].isIntersecting; }).observe(pCv);
    }

    if (reduce) {
        drawStars(0, 0);
        drawPlanet(0, 0);
    } else {
        var last = performance.now();
        (function loop(now) {
            var dt = Math.min(50, now - last);
            last = now;
            sm.x = lerp(sm.x, mouse.x, 0.05);
            sm.y = lerp(sm.y, mouse.y, 0.05);
            drawStars(now, dt);
            if (pVisible) { drawPlanet(now, dt); }
            if (fine) {
                gx = lerp(gx, mouse.px, 0.12);
                gy = lerp(gy, mouse.py, 0.12);
                glow.style.transform = 'translate3d(' + (gx - 280).toFixed(1) + 'px,' + (gy - 280).toFixed(1) + 'px,0)';
            }
            requestAnimationFrame(loop);
        })(last);
    }

    /* =====================================================================
       Loader: characters hunt for each other, then lock into "SATURN"
       ===================================================================== */
    (function loader() {
        var box = $('#loader');
        var cv = $('#loaderCanvas');
        var finished = false;

        function finish() {
            if (finished) { return; }
            finished = true;
            document.body.classList.add('ready');
            document.body.classList.remove('is-loading');
            if (box) {
                box.classList.add('done');
                setTimeout(function () { if (box.parentNode) { box.parentNode.removeChild(box); } }, 1100);
            }
        }

        if (!box || !cv || reduce) { finish(); return; }

        var ctx = cv.getContext('2d');
        var label = $('#mlLabel'), pctEl = $('#mlPct'), bar = $('#mlBar');

        var WORD = 'SATURN';
        var POOL = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789€$%#&+=<>/*§';
        var MIN_MS = 2600;
        var MAX_MS = 7500;
        var TAU = Math.PI * 2;

        var W = 0, H = 0, dpr = 1, gs = 10, parts = [];
        var started = performance.now(), lastT = started;
        var ready = false, p = 0, shine = -1, shineStart = 0, glowA = 0;

        var waits = [];
        waits.push(new Promise(function (res) {
            if (document.readyState === 'complete') { res(); } else { window.addEventListener('load', res, { once: true }); }
        }));
        if (document.fonts && document.fonts.ready) { waits.push(document.fonts.ready); }
        Promise.race([Promise.all(waits), new Promise(function (res) { setTimeout(res, MAX_MS); })]).then(function () { ready = true; });

        function build() {
            var r = box.getBoundingClientRect();
            dpr = Math.min(2, window.devicePixelRatio || 1);
            W = Math.max(280, r.width); H = Math.max(300, r.height);
            cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            var fs = Math.min(W * 0.2, H * 0.4, 250);
            var off = document.createElement('canvas');
            off.width = Math.round(W); off.height = Math.round(H);
            var o = off.getContext('2d', { willReadFrequently: true });
            o.font = '800 ' + fs + 'px Manrope, "Helvetica Neue", Arial, sans-serif';
            o.textAlign = 'center'; o.textBaseline = 'middle'; o.fillStyle = '#fff';
            o.fillText(WORD, W / 2, H * 0.44);

            var step = clamp(Math.round(fs / 16), 6, 12), pts = [];
            for (var tries = 0; tries < 4; tries++) {
                pts = [];
                var data = o.getImageData(0, 0, off.width, off.height).data;
                for (var y = step / 2; y < off.height; y += step) {
                    for (var x = step / 2; x < off.width; x += step) {
                        if (data[((y | 0) * off.width + (x | 0)) * 4 + 3] > 140) { pts.push([x, y]); }
                    }
                }
                if (pts.length <= 950) { break; }
                step += 2;
            }
            gs = step * 1.02;

            for (var i = pts.length - 1; i > 0; i--) {
                var j = (Math.random() * (i + 1)) | 0;
                var tmp = pts[i]; pts[i] = pts[j]; pts[j] = tmp;
            }

            var decoys = Math.round(pts.length * 0.34);
            var next = [];
            for (var n = 0; n < pts.length + decoys; n++) {
                var real = n < pts.length;
                var old = parts[n];
                var t = real ? pts[n] : [Math.random() * W, Math.random() * H];
                next.push({
                    x: old ? old.x : Math.random() * W, y: old ? old.y : Math.random() * H,
                    vx: old ? old.vx : (Math.random() - 0.5) * 60, vy: old ? old.vy : (Math.random() - 0.5) * 60,
                    tx: t[0], ty: t[1], real: real,
                    ch: POOL[(Math.random() * POOL.length) | 0], fin: WORD[n % WORD.length],
                    next: 0, locked: false, a: real ? 1 : 0.55, ph: Math.random() * TAU
                });
            }
            parts = next;
        }

        function ease(t) { return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2; }
        function mix(a, b, t) { return Math.round(a + (b - a) * t); }

        function frame(now) {
            if (finished) { return; }
            var dt = Math.min(0.05, (now - lastT) / 1000); lastT = now;
            var el = now - started;

            var timed = ease(clamp(el / MIN_MS, 0, 1)) * 0.86;
            if (ready && el >= MIN_MS) { p += (1 - p) * Math.min(1, dt * 3.6); }
            else { p = Math.max(p, timed); }
            if (ready && el >= MIN_MS && p > 0.995) { p = 1; }

            ctx.clearRect(0, 0, W, H);

            var realCount = 0, lockedCount = 0, i, j, c;
            for (i = 0; i < parts.length; i++) { if (parts[i].real) { realCount++; if (parts[i].locked) { lockedCount++; } } }
            var lockedFrac = lockedCount / Math.max(1, realCount);
            glowA += (lockedFrac - glowA) * Math.min(1, dt * 4);
            if (glowA > 0.02) {
                var g = ctx.createRadialGradient(W / 2, H * 0.44, 10, W / 2, H * 0.44, Math.max(W, H) * 0.45);
                g.addColorStop(0, 'rgba(198,161,91,' + (0.16 * glowA).toFixed(3) + ')');
                g.addColorStop(1, 'rgba(198,161,91,0)');
                ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            }

            var k = 0.3 + 70 * p * p * p;
            var damp = 0.9 + 9.5 * p;
            var wander = 1100 * Math.pow(1 - p, 1.4);
            var swirl = 160 * (1 - p);

            for (i = 0; i < parts.length; i++) {
                c = parts[i];
                if (c.locked) { continue; }
                var ax = (Math.random() - 0.5) * wander, ay = (Math.random() - 0.5) * wander;
                if (c.real) {
                    var dx = c.tx - c.x, dy = c.ty - c.y, d = Math.hypot(dx, dy) || 1;
                    ax += dx * k - (dy / d) * swirl; ay += dy * k + (dx / d) * swirl;
                    c.vx += ax * dt; c.vy += ay * dt;
                    var f = Math.exp(-damp * dt); c.vx *= f; c.vy *= f;
                    c.x += c.vx * dt; c.y += c.vy * dt;
                    c.d = d;
                    if (p > 0.9 && d < 1.2 && Math.hypot(c.vx, c.vy) < 40) { c.x = c.tx; c.y = c.ty; c.locked = true; }
                } else {
                    c.vx += ax * dt; c.vy += ay * dt;
                    var f2 = Math.exp(-1.4 * dt); c.vx *= f2; c.vy *= f2;
                    c.x += c.vx * dt; c.y += c.vy * dt;
                    if (c.x < -20) { c.x = W + 20; } else if (c.x > W + 20) { c.x = -20; }
                    if (c.y < -20) { c.y = H + 20; } else if (c.y > H + 20) { c.y = -20; }
                    if (p > 0.7) { c.a = Math.max(0, c.a - dt * 1.4); }
                }
                if (now > c.next) { c.ch = POOL[(Math.random() * POOL.length) | 0]; c.next = now + 45 + Math.random() * 120; }
            }

            if (p < 0.97) {
                var cnt = Math.min(parts.length, 150), reach = 78;
                ctx.lineWidth = 1;
                for (i = 0; i < cnt; i++) {
                    var a = parts[i];
                    for (j = i + 1; j < cnt; j++) {
                        var b = parts[j], ddx = a.x - b.x, ddy = a.y - b.y, d2 = ddx * ddx + ddy * ddy;
                        if (d2 < reach * reach) {
                            var al = (1 - Math.sqrt(d2) / reach) * 0.22 * (1 - p);
                            ctx.strokeStyle = 'rgba(234,208,143,' + al.toFixed(3) + ')';
                            ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
                        }
                    }
                }
            }

            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = '700 ' + gs.toFixed(1) + 'px ui-monospace, "SF Mono", Menlo, Consolas, monospace';
            var sx = shine >= 0 ? W * (-0.2 + 1.4 * clamp((now - shineStart) / 1000, 0, 1)) : -9999;
            for (i = 0; i < parts.length; i++) {
                c = parts[i];
                if (c.a <= 0.01) { continue; }
                var near = c.real ? clamp(1 - (c.d || 400) / 140, 0, 1) * clamp(p * 1.4, 0, 1) : 0;
                if (c.locked) { near = 1; }
                var ch = c.ch;
                if (c.real && ((c.d !== undefined && c.d < 16 && p > 0.55) || c.locked)) {
                    ch = (c.locked && Math.random() < 0.012) ? POOL[(Math.random() * POOL.length) | 0] : c.fin;
                }
                var tw = 0.75 + 0.25 * Math.sin(now / 260 + c.ph);
                var r = mix(120, 234, near), gg = mix(132, 208, near), bb = mix(158, 143, near);
                var alpha = (c.real ? (0.32 + 0.68 * near) : 0.4) * c.a * (c.locked ? tw : 1);
                var scale = 1;
                if (shine >= 0 && c.real) {
                    var hit = Math.exp(-Math.pow((c.x - sx) / (W * 0.07), 2));
                    r = mix(r, 255, hit); gg = mix(gg, 247, hit); bb = mix(bb, 214, hit);
                    alpha = Math.min(1, alpha + hit * 0.6); scale = 1 + hit * 0.25;
                }
                ctx.fillStyle = 'rgba(' + r + ',' + gg + ',' + bb + ',' + alpha.toFixed(3) + ')';
                if (scale !== 1) { ctx.save(); ctx.translate(c.x, c.y); ctx.scale(scale, scale); ctx.fillText(ch, 0, 0); ctx.restore(); }
                else { ctx.fillText(ch, c.x, c.y); }
            }

            var pct = Math.round(p * 100);
            pctEl.textContent = pct + '%';
            bar.style.width = pct + '%';
            label.textContent = p < 0.3 ? 'Scanning the horizon' : p < 0.6 ? 'Charting orbits' : p < 0.95 ? 'Gathering assets' : 'Saturn ready';

            if (p >= 1 && shine < 0 && lockedFrac > 0.985) { shine = 1; shineStart = now; }
            if (shine >= 0 && now - shineStart > 1050) { finish(); return; }

            requestAnimationFrame(frame);
        }

        var rt;
        window.addEventListener('resize', function () {
            clearTimeout(rt);
            rt = setTimeout(function () { if (!finished) { build(); parts.forEach(function (q) { q.locked = false; }); } }, 150);
        });
        window.addEventListener('pageshow', function (e) { if (e.persisted) { finish(); } });
        setTimeout(finish, MAX_MS + 2000);

        function go() { build(); started = lastT = performance.now(); requestAnimationFrame(frame); }
        if (document.fonts && document.fonts.load) {
            Promise.race([document.fonts.load('800 100px Manrope'), new Promise(function (r) { setTimeout(r, 600); })]).then(go, go);
        } else { go(); }
    })();
})();
</script>
</body>
</html>