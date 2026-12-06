<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CRM') — VAIF</title>
    <link rel="icon" href="{{ asset('img/favicon/favicon.ico') }}" sizes="any" type="image/x-icon">
    <link rel="icon" href="{{ asset('img/favicon/favicon-16x16.png') }}" sizes="16x16" type="image/png">
    <link rel="icon" href="{{ asset('img/favicon/favicon-32x32.png') }}" sizes="32x32" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('img/favicon/apple-touch-icon.png') }}">
    <link rel="icon" href="{{ asset('img/favicon/android-chrome-192x192.png') }}" sizes="192x192" type="image/png">
    <link rel="icon" href="{{ asset('img/favicon/android-chrome-512x512.png') }}" sizes="512x512" type="image/png">
    <link rel="manifest" href="{{ asset('img/favicon/site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0A0A0A;
            --panel: #121212;
            --panel-2: #1a1a1a;
            --border: #222222;
            --ink: rgb(242, 237, 228);
            --muted: rgb(160, 154, 142);
            --gold: #D4B04C;
            --danger: #f87171;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* ---- Scrollbars: one dark/gold theme for the whole CRM ---- */
        * {
            scrollbar-width: thin;
            scrollbar-color: var(--border) var(--panel-2);
        }
        *::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        *::-webkit-scrollbar-track {
            background: var(--panel-2);
            border-radius: 999px;
        }
        *::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 999px;
        }
        *::-webkit-scrollbar-thumb:hover {
            background: var(--gold);
        }
        *::-webkit-scrollbar-corner {
            background: var(--panel-2);
        }

        body {
            background: radial-gradient(ellipse at top, #1a1a1a 0%, var(--bg) 70%);
            color: var(--ink);
            font-family: 'Montserrat', sans-serif;
            min-height: 100vh;
            line-height: 1.5;
        }
        a { color: var(--gold); text-decoration: none; }
        a:hover { opacity: 0.85; }

        /* ---- App shell + sidebar ---- */
        .app-shell { display: flex; min-height: 100vh; }

        .sidebar {
            position: fixed; top: 0; bottom: 0; left: 0; z-index: 40;
            width: 258px; flex: 0 0 258px;
            display: flex; flex-direction: column;
            padding: 22px 16px 18px;
            background: linear-gradient(180deg, #0d0d0d 0%, #070707 100%);
            border-right: 1px solid var(--border);
            overflow-y: auto;
        }
        .sidebar-head {
            display: flex; align-items: center; justify-content: space-between;
            gap: 8px; padding: 0 0 22px 10px;
        }
        .brand {
            font-family: 'Montserrat', sans-serif; font-size: 1.35rem; font-weight: 600;
            letter-spacing: 1px; color: var(--ink); text-decoration: none;
        }
        .brand:hover { color: var(--ink); opacity: 1; }
        .brand span { color: var(--gold); font-size: 0.72rem; letter-spacing: 3px; text-transform: uppercase; margin-left: 6px; }

        .side-nav { display: flex; flex-direction: column; }
        .nav-group { display: flex; flex-direction: column; gap: 3px; margin-bottom: 20px; }
        .nav-group-label {
            font-size: 0.6rem; text-transform: uppercase; letter-spacing: 1.8px;
            color: var(--muted); opacity: 0.7; padding: 0 12px 8px;
        }
        .nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 12px; border-radius: 9px;
            border: 1px solid transparent;
            color: var(--ink); font-size: 0.85rem; font-weight: 500; text-decoration: none;
            transition: background .15s ease, color .15s ease, border-color .15s ease;
        }
        .nav-item svg { width: 17px; height: 17px; flex: 0 0 17px; fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; opacity: 0.8; }
        .nav-item:hover { background: var(--panel-2); color: var(--gold); opacity: 1; }
        .nav-item:hover svg { opacity: 1; }
        .nav-item.is-active {
            background: linear-gradient(90deg, rgba(212,176,76,0.16), rgba(212,176,76,0.03));
            border-color: rgba(212,176,76,0.35); color: var(--gold);
        }
        .nav-item.is-active svg { opacity: 1; }
        .nav-item:focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }
        .nav-item .nav-ext { margin-left: auto; font-size: 0.65rem; opacity: 0.55; letter-spacing: 1px; }

        .sidebar-foot { margin-top: auto; padding-top: 16px; border-top: 1px solid var(--border); }
        .who { display: flex; flex-direction: column; gap: 2px; padding: 0 12px 12px; }
        .who-avatar {
            display: none; width: 34px; height: 34px; border-radius: 50%;
            border: 1px solid var(--border); background: var(--panel-2); color: var(--gold);
            align-items: center; justify-content: center;
            font-size: 0.78rem; font-weight: 700; text-transform: uppercase;
        }
        .who-name { font-size: 0.83rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .who-role { font-size: 0.64rem; letter-spacing: 1.2px; text-transform: uppercase; color: var(--muted); }
        .who-context { font-size: 0.7rem; color: var(--gold); margin-top: 4px; }
        .logout-btn {
            display: flex; align-items: center; gap: 10px; width: 100%;
            padding: 10px 12px; border-radius: 9px; border: 1px solid transparent;
            background: none; color: var(--muted); cursor: pointer; text-align: left;
            font-family: 'Montserrat', sans-serif; font-size: 0.82rem;
        }
        .logout-btn svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
        .logout-btn:hover { background: var(--panel-2); color: var(--danger); }

        .app-main { flex: 1; min-width: 0; margin-left: 258px; }
        main { max-width: 1180px; margin: 0 auto; padding: 30px 30px 60px; }
        main.is-wide { max-width: none; }

        .mobile-bar { display: none; }
        .backdrop { display: none; }

        /* ---- Collapsible sidebar (desktop) ---- */
        .collapse-btn {
            display: inline-flex; align-items: center; justify-content: center;
            width: 26px; height: 26px; flex: 0 0 26px; padding: 0;
            background: none; border: 1px solid transparent; border-radius: 7px;
            color: var(--muted); cursor: pointer;
        }
        .collapse-btn svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; transition: transform .18s ease; }
        .collapse-btn:hover { color: var(--gold); background: var(--panel-2); }
        .collapse-btn:focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }

        @media (min-width: 901px) {
            .sidebar { transition: width .18s ease, padding .18s ease; }
            .app-main { transition: margin-left .18s ease; }

            html.is-collapsed .sidebar {
                width: 76px; flex-basis: 76px;
                padding-left: 12px; padding-right: 12px;
            }
            html.is-collapsed .app-main { margin-left: 76px; }
            html.is-collapsed .sidebar-head { justify-content: center; padding: 0 0 18px; }
            html.is-collapsed .sidebar-head .brand { display: none; }
            html.is-collapsed .brand span,
            html.is-collapsed .nav-group-label,
            html.is-collapsed .nav-item span,
            html.is-collapsed .who-name,
            html.is-collapsed .who-role,
            html.is-collapsed .who-context,
            html.is-collapsed .logout-btn span { display: none; }
            html.is-collapsed .nav-group { margin-bottom: 12px; }
            html.is-collapsed .nav-item { justify-content: center; padding: 11px 0; }
            html.is-collapsed .who { align-items: center; padding: 0 0 10px; }
            html.is-collapsed .who-avatar { display: flex; margin: 0 auto; }
            html.is-collapsed .collapse-btn svg { transform: rotate(180deg); }
            html.is-collapsed .logout-btn { justify-content: center; padding: 10px 0; }
        }

        @media (max-width: 900px) {
            .collapse-btn { display: none; }
        }
        h1.page-title, .panel h1 {
            font-family: 'Montserrat', sans-serif; font-weight: 600; font-size: 1.9rem; margin-bottom: 20px;
        }
        h2.section-title {
            font-family: 'Montserrat', sans-serif; font-weight: 600; font-size: 1.3rem;
            text-transform: uppercase; letter-spacing: 1.5px; color: var(--ink); margin: 28px 0 14px;
        }
        .flash {
            background: #0a2a0a; color: #4ade80; border: 1px solid #4ade80;
            padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 0.9rem;
        }
        .flash.error { background: #2a0a0a; color: var(--danger); border-color: var(--danger); }

        /* Transient error toast for action failures (validation errors stay inline). */
        .toast {
            position: fixed; top: 18px; right: 18px; z-index: 100;
            display: flex; align-items: flex-start; gap: 12px;
            max-width: min(440px, calc(100vw - 36px));
            padding: 14px 16px; border-radius: 10px;
            border: 1px solid var(--border); background: var(--panel);
            box-shadow: 0 16px 40px rgba(0,0,0,0.45);
            font-size: 0.84rem; line-height: 1.45; color: var(--ink);
        }
        .toast-error { border-color: var(--danger); background: #2a0a0a; color: #fecaca; }
        .toast button {
            margin-left: auto; background: transparent; border: 0; color: inherit;
            font-size: 1.15rem; line-height: 1; cursor: pointer; padding: 0 2px; opacity: 0.75;
        }
        .toast button:hover { opacity: 1; }
        .toast-stack { position: fixed; top: 18px; right: 18px; z-index: 100; display: flex; flex-direction: column; gap: 10px; align-items: flex-end; }
        .toast-stack .toast { position: static; top: auto; right: auto; }
        .toast-success { border-color: #4ade80; background: #0a2a16; color: #bbf7d0; }

        /* Lightboxes: destructive confirmations and success notices. */
        .lightbox {
            position: fixed; inset: 0; z-index: 200;
            display: flex; align-items: center; justify-content: center;
            padding: 20px; background: rgba(0, 0, 0, 0.72);
            backdrop-filter: blur(3px);
        }
        .lightbox[hidden] { display: none; }
        .lightbox-card {
            width: min(460px, 100%); background: var(--panel);
            border: 1px solid var(--border); border-radius: 16px;
            padding: 26px; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
        }
        .lightbox-card h2 { font-size: 1.15rem; margin: 0 0 8px; }
        .lightbox-card p { color: var(--muted); font-size: 0.88rem; line-height: 1.6; margin: 0; }
        .lightbox-card strong { color: var(--ink); }
        .lightbox-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 22px; }
        .lightbox-icon {
            width: 42px; height: 42px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            background: rgba(74, 222, 128, 0.12); color: #4ade80;
            font-size: 1.3rem; margin-bottom: 14px;
        }
        .lightbox-icon--warn { background: rgba(212, 176, 76, 0.14); color: var(--gold); }
        .lightbox-icon--danger { background: rgba(212, 76, 76, 0.14); color: var(--danger); }
        .btn--danger-solid { background: var(--danger); color: #0A0A0A; }
        .btn--danger-solid:hover { background: #e05c5c; opacity: 1; }

        /* Clients tab */
        .clients-toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; }
        .clients-toolbar input, .clients-toolbar select {
            background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
            color: var(--ink); padding: 9px 12px; font-family: 'Montserrat', sans-serif; font-size: 0.82rem;
        }
        .clients-toolbar input { flex: 1; min-width: 220px; }
        .clients-toolbar input:focus, .clients-toolbar select:focus { outline: none; border-color: var(--gold); }
        .clients-count { color: var(--muted); font-size: 0.75rem; margin-left: auto; white-space: nowrap; }
        .clients-list { display: flex; flex-direction: column; gap: 10px; }
        .client-item {
            display: flex; align-items: center; justify-content: space-between; gap: 14px;
            padding: 14px 16px; background: var(--panel-2); border: 1px solid var(--border);
            border-radius: 12px; min-width: 0;
        }
        .client-item[hidden] { display: none; }
        .client-main { display: flex; flex-direction: column; gap: 5px; flex: 1; min-width: 0; }
        .client-name { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; min-width: 0; }
        .client-name a { color: var(--ink); font-weight: 600; overflow-wrap: anywhere; }
        .client-name a:hover { color: var(--gold); }
        .client-meta {
            display: flex; align-items: center; gap: 6px 14px; flex-wrap: wrap;
            color: var(--muted); font-size: 0.74rem; line-height: 1.45;
        }
        .client-meta .tag { margin-left: 0; }
        .client-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .clients-empty { color: var(--muted); font-size: 0.85rem; padding: 18px 4px; }

        .promo-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 12px; border-radius: 999px;
            border: 1px solid var(--border); color: var(--muted);
            font-size: 0.75rem; letter-spacing: 0.3px;
        }
        .promo-pill.is-active { border-color: var(--gold); color: var(--gold); background: rgba(212,176,76,0.08); }

        .promo-row {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            background: var(--panel-2); border: 1px solid var(--border); border-radius: 10px;
            padding: 12px 16px; margin-bottom: 10px;
        }
        .promo-row.is-active { border-color: var(--gold); }
        .promo-main { display: flex; flex-direction: column; gap: 2px; }
        .promo-main strong { font-size: 0.92rem; }

        .board { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; align-items: start; }
        .column { background: var(--panel); border: 1px solid var(--border); border-radius: 12px; padding: 14px; }
        .column-title {
            font-family: 'Montserrat', sans-serif; font-size: 1.05rem; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1px; color: var(--gold); margin-bottom: 12px;
            display: flex; justify-content: space-between; align-items: baseline;
        }
        .column-title .count { color: var(--muted); font-family: 'Montserrat', sans-serif; font-size: 0.75rem; }
        .cards { display: flex; flex-direction: column; gap: 10px; }
        .card {
            background: var(--panel-2); border: 1px solid var(--border); border-radius: 10px; padding: 12px;
        }
        .card-head { display: flex; flex-direction: column; gap: 2px; margin-bottom: 6px; }
        .card-head strong { font-size: 0.95rem; }
        .card-head .phone { color: var(--muted); font-size: 0.78rem; }
        .meta { color: var(--muted); font-size: 0.75rem; margin-top: 2px; }
        .meta.gold { color: var(--gold); text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; }
        .meta.price { color: var(--gold); font-weight: 700; font-size: 0.82rem; }

        .notes { margin-top: 10px; border-top: 1px dashed var(--border); padding-top: 8px; }
        .note { font-size: 0.8rem; color: var(--ink); margin-bottom: 6px; }
        .note-by { color: var(--muted); font-size: 0.68rem; }

        .actions { margin-top: 10px; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .note-form { display: flex; gap: 8px; }
        .note-form input {
            flex: 1; background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
            color: var(--ink); padding: 8px 10px; font-family: 'Montserrat', sans-serif; font-size: 0.8rem; min-width: 0;
        }
        .note-form input:focus { outline: none; border-color: var(--gold); }

        .pricing-add, .pricing-edit { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .pricing-add input, .pricing-edit input {
            background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
            color: var(--ink); padding: 8px 10px; font-family: 'Montserrat', sans-serif; font-size: 0.8rem;
        }
        .pricing-add input:focus, .pricing-edit input:focus { outline: none; border-color: var(--gold); }
        .pricing-add input { flex: 1; min-width: 110px; }
        .pricing-edit input { width: 76px; }
        .pricing-edit input[name="price"] { width: 100px; }

        .pricing-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
        .pricing-tab { background: var(--panel-2); border: 1px solid var(--border); color: var(--ink); border-radius: 8px; padding: 8px 16px; cursor: pointer; font-family: 'Montserrat', sans-serif; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 1px; }
        .pricing-tab.active { background: var(--gold); color: #0A0A0A; border-color: var(--gold); }
        .pricing-panel { display: none; }
        .pricing-panel.active { display: block; }
        .pricing-matrix { overflow-x: auto; margin-top: 6px; }
        .pricing-matrix table { width: 100%; border-collapse: collapse; min-width: 520px; }
        .pricing-matrix th, .pricing-matrix td { padding: 8px; text-align: left; border-bottom: 1px solid var(--border); vertical-align: top; }
        .pricing-matrix th { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--muted); }
        .pricing-matrix th.sub { font-size: 0.6rem; color: var(--gold); padding-top: 2px; text-align: center; white-space: nowrap; }
        .pricing-matrix .loc-label { font-weight: 600; font-size: 0.85rem; white-space: nowrap; }
        .pricing-matrix input { background: var(--bg); border: 1px solid var(--border); border-radius: 6px; color: var(--ink); padding: 6px 8px; font-family: 'Montserrat', sans-serif; font-size: 0.78rem; width: 76px; }
        .pricing-matrix input[name*="[duration]"] { width: 56px; }
        .pricing-matrix input:focus { outline: none; border-color: var(--gold); }
        .pricing-add-row { display: flex; flex-direction: column; gap: 10px; margin-top: 18px; }
        .pricing-add select { background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--ink); padding: 8px 10px; font-family: 'Montserrat', sans-serif; font-size: 0.8rem; }

        .stat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; }
        .stat-card { background: var(--panel); border: 1px solid var(--border); border-radius: 12px; padding: 18px; }
        .stat-value { font-family: 'Montserrat', sans-serif; font-size: 1.8rem; font-weight: 600; color: var(--gold); line-height: 1.1; }
        /* Revenue cards share the full row; their amounts must never wrap. */
        .stat-grid--revenue { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .stat-grid--revenue .stat-value { font-size: clamp(1.2rem, 2vw, 1.8rem); white-space: nowrap; }
        .stat-label { color: var(--muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1px; margin-top: 6px; }
        .bar-row { margin-bottom: 14px; }
        .bar-label { display: flex; justify-content: space-between; font-size: 0.82rem; margin-bottom: 5px; }
        .bar-label .count { color: var(--muted); }
        .bar-track { background: var(--panel-2); border-radius: 6px; height: 6px; overflow: hidden; }
        .bar-fill { background: var(--gold); height: 6px; }

        .week-nav { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; flex-wrap: wrap; }
        .week-range { font-family: 'Montserrat', sans-serif; font-size: 1.25rem; color: var(--ink); }
        #dash-agenda { scroll-margin-top: 16px; }
        .week-scroll {
            overflow-x: auto;
            overflow-y: hidden;
            padding-bottom: 8px;
            scrollbar-gutter: stable;
        }
        /* Fit all seven days on desktop; the mobile rule below keeps a readable
           minimum width so it scrolls instead of squashing. */
        .week-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 10px; }
        .week-day { background: var(--panel); border: 1px solid var(--border); border-radius: 12px; padding: 10px; min-height: 220px; }
        .week-day.today { border-color: var(--gold); }
        .week-day-head { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 8px; display: flex; flex-direction: column; gap: 2px; }
        .week-day-head .date { color: var(--gold); font-weight: 700; font-size: 0.8rem; }
        .week-slot { display: block; color: var(--ink); text-decoration: none; background: var(--panel-2); border: 1px solid var(--border); border-radius: 8px; padding: 8px 10px; margin-bottom: 8px; font-size: 0.78rem; }
        .week-slot:hover { border-color: var(--gold); }
        .week-slot .time { color: var(--gold); font-weight: 600; font-size: 0.7rem; margin-bottom: 2px; }
        .week-slot .name { font-weight: 600; }
        .week-slot .place { color: var(--muted); font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .week-slot.blocked { opacity: 0.5; }
        .week-empty { color: var(--muted); font-size: 0.75rem; padding: 6px 0; }

        .detail-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; }
        .detail-grid .meta { display: block; margin-bottom: 2px; }

        .period-form { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .period-form label { font-size: 0.72rem; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); }
        .period-form select {
            background: var(--panel); border: 1px solid var(--border); border-radius: 8px;
            color: var(--ink); padding: 9px 12px; font-family: 'Montserrat', sans-serif; font-size: 0.85rem;
        }
        .period-form select:focus { outline: none; border-color: var(--gold); }

        .ref-grid { display: flex; flex-wrap: wrap; gap: 10px; }
        .ref-grid img { width: 120px; height: 120px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border); background: var(--panel-2); }
        .ref-grid .ref-thumb { display: block; }
        .ref-link { display: flex; flex-direction: column; justify-content: center; gap: 4px; width: 170px; min-height: 56px; padding: 10px 12px; border: 1px solid var(--border); border-radius: 10px; background: var(--panel-2); color: var(--ink); }
        .ref-link span { font-size: 0.8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ref-link small { color: var(--muted); font-size: 0.65rem; }

        /* ---- Lead conversation overview ---- */
        .chat-thread { display: flex; flex-direction: column; gap: 10px; max-height: 460px; overflow-y: auto; padding-right: 6px; }
        .chat-bubble { max-width: 78%; padding: 9px 12px; border-radius: 12px; border: 1px solid var(--border); background: var(--panel-2); }
        .chat-bubble.inbound { align-self: flex-start; border-top-left-radius: 4px; }
        .chat-bubble.outbound { align-self: flex-end; border-top-right-radius: 4px; background: rgba(212,176,76,0.10); border-color: rgba(212,176,76,0.35); }
        .chat-bubble.outbound.artist { background: rgba(96,165,250,0.10); border-color: rgba(96,165,250,0.35); }
        .chat-who { font-size: 0.6rem; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 3px; }
        .chat-text { font-size: 0.86rem; line-height: 1.45; white-space: pre-wrap; overflow-wrap: anywhere; }
        .chat-time { font-size: 0.62rem; color: var(--muted); margin-top: 4px; text-align: right; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            background: var(--gold); color: #0A0A0A; padding: 9px 18px; border-radius: 8px;
            text-decoration: none; border: none; cursor: pointer; font-family: 'Montserrat', sans-serif;
            font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; text-transform: uppercase;
        }
        .btn svg {
            width: 15px; height: 15px; flex: 0 0 15px; fill: none; stroke: currentColor;
            stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round;
        }
        .btn.btn--small svg { width: 13px; height: 13px; flex-basis: 13px; }
        .btn:hover { opacity: 0.9; }
        .btn--ghost { background: transparent; color: var(--ink); border: 1px solid var(--gold); padding: 7px 14px; }
        .btn--ghost:hover { background: var(--gold); color: #0A0A0A; opacity: 1; }
        .btn--danger { background: transparent; color: var(--danger); border: 1px solid var(--danger); padding: 7px 14px; }
        .btn--danger:hover { background: var(--danger); color: #0A0A0A; opacity: 1; }
        .btn--small { padding: 6px 12px; font-size: 0.68rem; }
        .btn.is-muted { opacity: 0.45; cursor: default; }
        .btn--icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 34px; height: 34px; padding: 0; border-radius: 8px;
            background: transparent; color: var(--muted); border: 0;
        }
        .btn--icon svg {
            width: 16px; height: 16px; fill: none; stroke: currentColor;
            stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round;
        }
        .btn--icon.btn--small { width: 28px; height: 28px; }
        .btn--icon.btn--small svg { width: 14px; height: 14px; }
        .btn--icon:hover { color: var(--danger); background: transparent; opacity: 1; }
        .btn--icon.btn--icon-neutral:hover { color: var(--gold); background: transparent; opacity: 1; }
        .btn--icon.btn--icon-ok:hover { color: #4ade80; background: transparent; opacity: 1; }
        .btn--icon.is-active { color: var(--gold); }
        .btn--icon.is-active:hover { color: var(--gold); background: rgba(212,176,76,0.10); }
        .btn--whatsapp { background: #25D366; color: #0A0A0A; border: none; text-align: center; }
        .btn--whatsapp:hover { background: #1fb855; opacity: 1; }

        /* ---- Pagination ---- */
        .pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .pagination__summary { color: var(--muted); font-size: 0.72rem; letter-spacing: 0.04em; }
        .pagination__links { display: flex; align-items: center; gap: 4px; }
        .pagination__item {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 30px; height: 30px; padding: 0 8px; border: 1px solid var(--border);
            border-radius: 8px; color: var(--ink); background: transparent;
            text-decoration: none; font-size: 0.72rem; font-weight: 600; font-family: 'Montserrat', sans-serif;
        }
        .pagination__item svg {
            width: 14px; height: 14px; fill: none; stroke: currentColor;
            stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round;
        }
        .pagination__item:hover { border-color: var(--gold); color: var(--gold); }
        .pagination__item.is-active { background: var(--gold); color: #0A0A0A; border-color: var(--gold); }
        .pagination__item.is-disabled { opacity: 0.4; cursor: default; }
        .menu { position: relative; display: inline-block; }
        .menu__panel {
            position: absolute; right: 0; top: calc(100% + 6px); z-index: 50; min-width: 210px;
            background: var(--panel); border: 1px solid var(--border); border-radius: 10px; padding: 6px;
            box-shadow: 0 14px 34px rgba(0, 0, 0, .45);
        }
        .menu__panel[hidden] { display: none; }
        .menu__panel form { margin: 0; }
        .menu__item {
            display: flex; align-items: center; gap: 9px; width: 100%; text-align: left;
            padding: 8px 10px; border-radius: 7px; color: var(--ink); text-decoration: none;
            background: transparent; border: 0; cursor: pointer; font-size: .8rem; font-family: 'Montserrat', sans-serif;
        }
        .menu__item:hover { background: var(--panel-2); color: var(--gold); }
        .menu__item.is-danger { color: var(--danger); }
        .menu__item.is-danger:hover { color: #fca5a5; }
        .menu__item svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .inline { display: inline; }

        .slot-list { list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .slot-list li {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            background: var(--panel); border: 1px solid var(--border); border-radius: 10px; padding: 14px 16px;
        }
        .slot-main { display: flex; flex-direction: column; gap: 2px; }
        .slot-main strong { font-size: 0.95rem; }
        .slot-main span { color: var(--muted); font-size: 0.8rem; }
        .slot-main .gold { color: var(--gold); text-transform: uppercase; letter-spacing: 0.5px; font-size: 0.7rem; font-weight: 600; }
        .empty { color: var(--muted); font-size: 0.85rem; padding: 12px 4px; }

        .panel { background: var(--panel); border: 1px solid var(--border); border-radius: 14px; padding: 24px; }
        .back { display: inline-block; margin-bottom: 16px; font-size: 0.8rem; }

        /* Collapsible alert sections: the handoff list can grow large, so it
           starts closed and keeps its open state across the 15s live refresh. */
        details.accordion { padding: 0; }
        details.accordion > summary {
            display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
            padding: 18px 24px; cursor: pointer; list-style: none; user-select: none;
            border-radius: 14px;
        }
        details.accordion > summary::-webkit-details-marker { display: none; }
        details.accordion > summary::after {
            content: ''; width: 8px; height: 8px; margin-left: auto;
            border-right: 2px solid var(--muted); border-bottom: 2px solid var(--muted);
            transform: rotate(45deg); transition: transform 0.15s ease;
        }
        details.accordion[open] > summary::after { transform: rotate(-135deg); }
        details.accordion[open] > summary {
            border-bottom: 1px solid var(--border); border-radius: 14px 14px 0 0;
        }
        details.accordion > summary:hover { background: var(--panel-2); }
        details.accordion > summary:focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }
        details.accordion > summary h2 { margin: 0; }
        details.accordion .accordion-hint { color: var(--muted); font-size: 0.8rem; }
        details.accordion .accordion-body { padding: 16px 24px 24px; }
        details.accordion .accordion-body .slot-list { margin-top: 0; }
        details.accordion .accordion-body > .meta:first-child { margin-top: 0; }

        /* Dashboard: a three-KPI summary and three collapsible pipeline lanes
           instead of one long wall of columns. */
        .dash-kpis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 20px; }
        .kpi {
            display: flex; flex-direction: column; gap: 4px;
            background: var(--panel); border: 1px solid var(--border);
            border-radius: 12px; padding: 14px 16px;
            color: var(--ink); text-decoration: none;
        }
        .kpi-value { font-family: 'Montserrat', sans-serif; font-size: 1.4rem; font-weight: 700; color: var(--gold); }
        .kpi-label { color: var(--muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1px; }
        .kpi.is-alert { border-color: var(--danger); }
        .kpi.is-alert .kpi-value { color: var(--danger); }

        .pipeline-head { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin: 28px 0 14px; }
        .board-search {
            flex: 1 1 220px; max-width: 320px;
            background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
            color: var(--ink); padding: 8px 10px; font-size: 0.85rem;
        }
        .board-search:focus { outline: 2px solid var(--gold); outline-offset: 1px; }

        details.pipeline-lane { border: 1px solid var(--border); border-radius: 12px; background: var(--panel); margin-bottom: 14px; }
        details.pipeline-lane > summary {
            display: flex; align-items: center; gap: 10px;
            padding: 12px 16px; cursor: pointer; list-style: none; user-select: none;
            font-family: 'Montserrat', sans-serif; font-size: 0.95rem; color: var(--ink);
        }
        details.pipeline-lane > summary::-webkit-details-marker { display: none; }
        details.pipeline-lane > summary::after {
            content: ''; width: 8px; height: 8px; margin-left: auto;
            border-right: 2px solid var(--muted); border-bottom: 2px solid var(--muted);
            transform: rotate(45deg); transition: transform 0.15s ease;
        }
        details.pipeline-lane[open] > summary::after { transform: rotate(-135deg); }
        details.pipeline-lane > summary:hover { background: var(--panel-2); border-radius: 12px; }
        details.pipeline-lane .lane-body { padding: 0 16px 16px; }

        details.cards-more { margin-top: 2px; }
        details.cards-more > summary { cursor: pointer; color: var(--gold); font-size: 0.78rem; padding: 6px 2px; }
        details.cards-more > summary::-webkit-details-marker { display: none; }
        details.cards-more[open] > summary { margin-bottom: 8px; }

        .handoff-group + .handoff-group { margin-top: 18px; }
        .handoff-group-title {
            display: flex; align-items: center; gap: 8px;
            margin: 0 0 8px; font-family: 'Montserrat', sans-serif;
            font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; color: var(--muted);
        }

        .slots { display: flex; flex-direction: column; gap: 8px; margin: 16px 0; max-height: 420px; overflow-y: auto; }
        .slot-option {
            display: block; padding: 12px 14px; background: var(--panel-2); border: 1px solid var(--border);
            border-radius: 8px; cursor: pointer; font-size: 0.9rem;
        }
        .slot-option:has(input:checked) { border-color: var(--gold); }
        .slot-option input { margin-right: 10px; }

        .login-card { max-width: 380px; margin: 60px auto; background: var(--panel); border: 1px solid var(--border); border-radius: 16px; padding: 36px 30px; }
        .login-logo { display: block; width: 190px; max-width: 100%; height: auto; margin: 0 auto 18px; }
        .login-card h1 { font-family: 'Montserrat', sans-serif; font-weight: 600; font-size: 2rem; margin-bottom: 20px; }
        .login-card label { display: flex; flex-direction: column; gap: 6px; font-size: 0.75rem; letter-spacing: 0.5px; text-transform: uppercase; color: var(--muted); margin-bottom: 14px; }
        .login-card input { background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--ink); padding: 11px 12px; font-family: 'Montserrat', sans-serif; font-size: 0.9rem; }
        .login-card input:focus { outline: none; border-color: var(--gold); }

        .artist-list { list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .artist-list li {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            background: var(--panel-2); border: 1px solid var(--border); border-radius: 10px; padding: 14px 18px;
        }
        .artist-list li a {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            flex: 1; color: var(--ink);
        }
        .artist-list li a:hover { color: var(--gold); opacity: 1; }
        .artist-list .badge { background: var(--panel); border: 1px solid var(--border); border-radius: 12px; padding: 3px 10px; font-size: 0.68rem; letter-spacing: 1px; text-transform: uppercase; color: var(--gold); }
        .tag { display: inline-block; margin-left: 6px; padding: 2px 8px; border-radius: 10px; font-size: 0.6rem; letter-spacing: 0.5px; text-transform: uppercase; background: var(--panel); color: var(--gold); border: 1px solid var(--gold); vertical-align: middle; }
        .tag-success { color: #4ade80; border-color: #4ade80; }
        .tag-muted { color: var(--muted); border-color: var(--border); }

        .actions-row { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .pagination { display: flex; gap: 12px; list-style: none; padding: 0; margin: 0; }
        .pagination a, .pagination span { color: var(--gold); font-size: 0.8rem; }
        .pagination .disabled span { color: var(--muted); }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; margin-top: 16px; }
        .form-field { display: flex; flex-direction: column; gap: 6px; }
        .form-field label { font-size: 0.72rem; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); }
        .form-field input, .form-field select { background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--ink); padding: 10px 12px; font-family: 'Montserrat', sans-serif; font-size: 0.9rem; }
        .form-field input:focus, .form-field select:focus { outline: none; border-color: var(--gold); }

        .tag-field__label { display: block; font-size: 0.72rem; letter-spacing: 1px; text-transform: uppercase; color: var(--muted); margin-bottom: 6px; }
        .tag-field { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 8px 10px; min-height: 46px; }
        .tag-field:focus-within { border-color: var(--gold); }
        .tag-field__chip { display: inline-flex; align-items: center; gap: 6px; padding: 3px 8px; border-radius: 10px; font-size: 0.72rem; letter-spacing: 0.3px; background: var(--panel); color: var(--gold); border: 1px solid var(--gold); }
        .tag-field__chip button { background: none; border: none; padding: 0; color: inherit; font-size: 0.95rem; line-height: 1; cursor: pointer; }
        .tag-field__chip button:hover { color: var(--danger); }
        .tag-field input[type="text"] { flex: 1 1 160px; min-width: 140px; border: none; background: transparent; color: var(--ink); padding: 4px 2px; font-family: 'Montserrat', sans-serif; font-size: 0.85rem; }
        .tag-field input[type="text"]:focus { outline: none; }

        .nav-toggle { display: none; background: none; border: none; color: var(--ink); font-size: 1.6rem; line-height: 1; cursor: pointer; padding: 4px 8px; }
        .nav-toggle:hover { color: var(--gold); }

        @media (max-width: 900px) {
            .sidebar {
                width: 274px; flex-basis: 274px;
                transform: translateX(-100%);
                transition: transform .22s ease;
                box-shadow: 0 0 40px rgba(0,0,0,0.65);
            }
            .sidebar.open { transform: translateX(0); }
            .app-main { margin-left: 0; }
            #dash-agenda { scroll-margin-top: 72px; }
            .mobile-bar {
                display: flex; align-items: center; gap: 10px;
                position: sticky; top: 0; z-index: 30;
                padding: 10px 14px; border-bottom: 1px solid var(--border);
                background: rgba(10,10,10,0.88); backdrop-filter: blur(6px);
            }
            .mobile-bar .brand { font-size: 1.15rem; }
            .mobile-bar .nav-toggle { display: block; }
            .backdrop.open { display: block; position: fixed; inset: 0; z-index: 35; background: rgba(0,0,0,0.62); }
            body.nav-open { overflow: hidden; }
        }

        @media (max-width: 768px) {
            main { padding: 20px 16px 48px; }
            h1.page-title, .panel h1 { font-size: 1.5rem; margin-bottom: 14px; }
            h2.section-title { font-size: 1.15rem; margin: 22px 0 12px; }
            .panel { padding: 16px; }
            details.accordion > summary { padding: 14px 16px; }
            details.accordion .accordion-body { padding: 12px 16px 18px; }
            .dash-kpis { grid-template-columns: 1fr; gap: 8px; }
            .kpi { flex-direction: row; align-items: baseline; justify-content: space-between; padding: 12px 14px; }
            .pipeline-head { gap: 10px; }
            .board-search { max-width: none; }
            details.pipeline-lane .lane-body { padding: 0 12px 12px; }
            .board { grid-template-columns: 1fr; gap: 12px; }
            .week-grid { grid-template-columns: repeat(7, minmax(118px, 1fr)); }
            .stat-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .stat-grid--revenue { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .stat-card { padding: 14px; }
            .stat-value { font-size: 1.4rem; }
            .stat-grid--revenue .stat-value { font-size: 1.35rem; }
            .clients-toolbar input { min-width: 100%; }
            .clients-count { margin-left: 0; }
            .client-item { flex-direction: column; align-items: stretch; }
            .client-actions { justify-content: flex-end; }
            .detail-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .slot-list li { flex-direction: column; align-items: stretch; }
            .artist-list li { flex-direction: column; align-items: stretch; }
            .artist-list li a { flex-direction: column; align-items: flex-start; gap: 4px; }
            .promo-row { flex-direction: column; align-items: flex-start; }
            .note-form { flex-wrap: wrap; }
            .login-card { margin: 30px auto; padding: 26px 20px; }
            .ref-grid img { width: 96px; height: 96px; }
        }
    </style>
    <script>
        // Apply the saved sidebar state before paint to avoid a flash.
        try {
            if (localStorage.getItem('crm.sidebar.collapsed') === '1') {
                document.documentElement.classList.add('is-collapsed');
            }
        } catch (e) {}
    </script>
    @stack('styles')
</head>
<body>
    @auth
        @php($navUser = auth()->user())

        <div class="app-shell">
            <aside class="sidebar" id="sidebar">
                <div class="sidebar-head">
                    <a class="brand" href="{{ $navUser->isArtist() ? route('dashboard') : ($navUser->isSales() ? route('sales.dashboard') : route('artists.index')) }}">VAIF <span>CRM</span></a>
                    <button type="button" class="collapse-btn" id="collapseBtn" aria-label="Recolher menu" title="Recolher menu">
                        <x-icon name="chevrons-left" />
                    </button>
                </div>

                <nav class="side-nav">
                    @if ($navUser->isArtist())
                        <div class="nav-group">
                            <span class="nav-group-label">Painel</span>
                            <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                                <x-icon name="grid" /> <span>Dashboard</span>
                            </a>
                            <a href="{{ route('bookings.index') }}" class="nav-item {{ request()->routeIs('bookings.*') ? 'is-active' : '' }}">
                                <x-icon name="calendar" /> <span>Agenda</span>
                            </a>
                            <a href="{{ route('clients.index') }}" class="nav-item {{ request()->routeIs('clients.*') ? 'is-active' : '' }}">
                                <x-icon name="user" /> <span>Clientes</span>
                            </a>
                            <a href="{{ route('remarketing.index') }}" class="nav-item {{ request()->routeIs('remarketing.*') ? 'is-active' : '' }}">
                                <x-icon name="target" /> <span>Remarketing</span>
                            </a>
                            <a href="{{ route('analytics.index') }}" class="nav-item {{ request()->routeIs('analytics.*') ? 'is-active' : '' }}">
                                <x-icon name="chart" /> <span>Análises</span>
                            </a>
                        </div>

                        <div class="nav-group">
                            <span class="nav-group-label">Conta</span>
                            <a href="{{ route('settings.index') }}" class="nav-item {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                                <x-icon name="settings" /> <span>Configuração</span>
                            </a>
                            <a href="{{ config('crm.member_area_url') }}" target="_blank" rel="noopener noreferrer" class="nav-item">
                                <x-icon name="external" /> <span>Área do Membro</span>
                                <span class="nav-ext">&#8599;</span>
                            </a>
                        </div>
                    @else
                        @if ($navUser->isStaff())
                            <div class="nav-group">
                                <span class="nav-group-label">Equipe VAIF</span>
                                <a href="{{ route('artists.index') }}" class="nav-item {{ request()->routeIs('artists.*') ? 'is-active' : '' }}">
                                    <x-icon name="users" /> <span>Artistas</span>
                                </a>
                                <a href="{{ route('team.index') }}" class="nav-item {{ request()->routeIs('team.*') ? 'is-active' : '' }}">
                                    <x-icon name="user" /> <span>Equipe</span>
                                </a>
                                <a href="{{ route('calendar.index') }}" class="nav-item {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}">
                                    <x-icon name="calendar" /> <span>Calendário</span>
                                </a>
                                <a href="{{ route('promotions.index') }}" class="nav-item {{ request()->routeIs('promotions.*') ? 'is-active' : '' }}">
                                    <x-icon name="promo" /> <span>Promoções</span>
                                </a>
                                <a href="{{ route('metrics.index') }}" class="nav-item {{ request()->routeIs('metrics.*') ? 'is-active' : '' }}">
                                    <x-icon name="chart" /> <span>Performance</span>
                                </a>
                                <a href="{{ route('calibration.index') }}" class="nav-item {{ request()->routeIs('calibration.*') ? 'is-active' : '' }}">
                                    <x-icon name="chart" /> <span>Calibração</span>
                                </a>
                                <a href="{{ route('copilot.index') }}" class="nav-item {{ request()->routeIs('copilot.*') ? 'is-active' : '' }}">
                                    <x-icon name="grid" /> <span>Copiloto</span>
                                </a>
                                <a href="{{ route('content.index') }}" class="nav-item {{ request()->routeIs('content.*') ? 'is-active' : '' }}">
                                    <x-icon name="grid" /> <span>Conteúdo</span>
                                </a>
                            </div>
                        @endif

                        @if ($navUser->isSales() || $navUser->isStaff())
                            <div class="nav-group">
                                <span class="nav-group-label">Vendas</span>
                                <a href="{{ route('sales.dashboard') }}" class="nav-item {{ request()->routeIs('sales.dashboard') ? 'is-active' : '' }}">
                                    <x-icon name="chart" /> <span>Cockpit</span>
                                </a>
                                <a href="{{ route('sales.pipeline') }}" class="nav-item {{ request()->routeIs('sales.pipeline') ? 'is-active' : '' }}">
                                    <x-icon name="grid" /> <span>Pipeline</span>
                                </a>
                                <a href="{{ route('sales.backlog') }}" class="nav-item {{ request()->routeIs('sales.backlog') ? 'is-active' : '' }}">
                                    <x-icon name="users" /> <span>Reativação</span>
                                </a>
                                <a href="{{ route('sales.campaigns.index') }}" class="nav-item {{ request()->routeIs('sales.campaigns.*') ? 'is-active' : '' }}">
                                    <x-icon name="promo" /> <span>Campanhas</span>
                                </a>
                            </div>
                        @endif

                        @if ($navUser->isStaff())
                            <div class="nav-group">
                                <span class="nav-group-label">Financeiro</span>
                                <a href="{{ route('finance.dashboard') }}" class="nav-item {{ request()->routeIs('finance.dashboard') || request()->routeIs('finance.months') || request()->routeIs('finance.invoices.*') || request()->routeIs('finance.expenses.*') || request()->routeIs('finance.payments.*') ? 'is-active' : '' }}">
                                    <x-icon name="chart" /> <span>Financeiro</span>
                                </a>
                                <a href="{{ route('finance.clients') }}" class="nav-item {{ request()->routeIs('finance.clients') || request()->routeIs('finance.contracts.*') ? 'is-active' : '' }}">
                                    <x-icon name="users" /> <span>Contratos</span>
                                </a>
                                <a href="{{ route('finance.settings') }}" class="nav-item {{ request()->routeIs('finance.settings*') || request()->routeIs('finance.partners.*') ? 'is-active' : '' }}">
                                    <x-icon name="settings" /> <span>Configuração financeira</span>
                                </a>
                            </div>
                        @endif

                        @if ($navUser->isStaff() && session('staff_artist_id') && $navArtist)
                            <div class="nav-group">
                                <span class="nav-group-label">{{ $navArtist->displayName() }}</span>
                                <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                                    <x-icon name="grid" /> <span>Dashboard</span>
                                </a>
                                <a href="{{ route('bookings.index') }}" class="nav-item {{ request()->routeIs('bookings.*') ? 'is-active' : '' }}">
                                    <x-icon name="calendar" /> <span>Agenda</span>
                                </a>
                                <a href="{{ route('clients.index') }}" class="nav-item {{ request()->routeIs('clients.*') ? 'is-active' : '' }}">
                                    <x-icon name="user" /> <span>Clientes</span>
                                </a>
                                <a href="{{ route('remarketing.index') }}" class="nav-item {{ request()->routeIs('remarketing.*') ? 'is-active' : '' }}">
                                    <x-icon name="target" /> <span>Remarketing</span>
                                </a>
                                <a href="{{ route('analytics.index') }}" class="nav-item {{ request()->routeIs('analytics.*') ? 'is-active' : '' }}">
                                    <x-icon name="chart" /> <span>Análises</span>
                                </a>
                                <a href="{{ route('settings.index') }}" class="nav-item {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                                    <x-icon name="settings" /> <span>Configuração</span>
                                </a>
                                <a href="{{ route('artists.index') }}" class="nav-item">
                                    <x-icon name="switch" /> <span>Trocar artista</span>
                                </a>
                            </div>
                        @endif
                    @endif
                </nav>

                <div class="sidebar-foot">
                    <div class="who">
                        <span class="who-avatar" title="{{ $navArtist?->displayName() ?: $navUser->name }}">{{ mb_substr($navArtist?->displayName() ?: $navUser->name, 0, 1) }}</span>
                        <span class="who-name">{{ $navUser->name }}</span>
                        <span class="who-role">{{ $navUser->isArtist() ? 'Artista' : ($navUser->isSales() ? 'Vendas' : 'Equipe VAIF') }}</span>
                        @if (! $navUser->isArtist() && $navArtist)
                            <span class="who-context">Visualizando: {{ $navArtist->displayName() }}</span>
                        @endif
                    </div>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="logout-btn">
                            <x-icon name="logout" /> <span>Sair</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="backdrop" id="backdrop"></div>

            <div class="app-main">
                <div class="mobile-bar">
                    <button class="nav-toggle" id="navToggle" aria-label="Abrir menu" aria-expanded="false" aria-controls="sidebar">&#9776;</button>
                    <a class="brand" href="{{ $navUser->isArtist() ? route('dashboard') : ($navUser->isSales() ? route('sales.dashboard') : route('artists.index')) }}">VAIF <span>CRM</span></a>
                </div>

                <main class="@yield('main-class')">
                    @if (session('status'))
                        <div class="flash">{{ session('status') }}</div>
                    @endif
                    @yield('content')
                </main>
            </div>
        </div>

        <script>
            var navToggle = document.getElementById('navToggle');
            var sidebar = document.getElementById('sidebar');
            var backdrop = document.getElementById('backdrop');

            function setNav(open) {
                if (!sidebar) return;
                sidebar.classList.toggle('open', open);
                backdrop.classList.toggle('open', open);
                document.body.classList.toggle('nav-open', open);
                navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            if (navToggle && sidebar) {
                navToggle.addEventListener('click', function () {
                    setNav(!sidebar.classList.contains('open'));
                });
            }
            if (backdrop) {
                backdrop.addEventListener('click', function () { setNav(false); });
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') setNav(false);
            });

            // ---- Collapse / expand the sidebar (desktop) ----
            var collapseBtn = document.getElementById('collapseBtn');

            function syncCollapse() {
                var collapsed = document.documentElement.classList.contains('is-collapsed');

                if (collapseBtn) {
                    collapseBtn.setAttribute('aria-label', collapsed ? 'Expandir menu' : 'Recolher menu');
                    collapseBtn.setAttribute('title', collapsed ? 'Expandir menu' : 'Recolher menu');
                }

                if (sidebar) {
                    sidebar.querySelectorAll('.nav-item').forEach(function (el) {
                        var label = el.querySelector('span');
                        if (!label) return;
                        if (collapsed) el.setAttribute('title', label.textContent.trim());
                        else el.removeAttribute('title');
                    });
                }
            }

            syncCollapse();

            if (collapseBtn) {
                collapseBtn.addEventListener('click', function () {
                    var collapsed = document.documentElement.classList.toggle('is-collapsed');
                    try { localStorage.setItem('crm.sidebar.collapsed', collapsed ? '1' : '0'); } catch (e) {}
                    syncCollapse();
                });
            }
        </script>
    @else
        <main>
            @if (session('status'))
                <div class="flash">{{ session('status') }}</div>
            @endif
            @yield('content')
        </main>
    @endauth

    <div class="toast-stack" id="toast-stack" aria-live="polite"></div>

    <div class="lightbox" id="confirm-lightbox" hidden>
        <div class="lightbox-card" role="dialog" aria-modal="true"
             aria-labelledby="confirm-lightbox-title" aria-describedby="confirm-lightbox-message">
            <div class="lightbox-icon lightbox-icon--warn" id="confirm-lightbox-icon" aria-hidden="true">!</div>
            <h2 id="confirm-lightbox-title">Confirmar ação</h2>
            <p id="confirm-lightbox-message"></p>
            <div class="lightbox-actions">
                <button type="button" class="btn btn--ghost btn--small" data-confirm-cancel>Cancelar</button>
                <button type="button" class="btn btn--small" data-confirm-ok>Confirmar</button>
            </div>
        </div>
    </div>

    @if (session('lightbox'))
        <div class="lightbox" id="status-lightbox" role="dialog" aria-modal="true" aria-labelledby="status-lightbox-title">
            <div class="lightbox-card">
                <div class="lightbox-icon">&#10003;</div>
                <h2 id="status-lightbox-title">{{ session('lightbox.title') }}</h2>
                <p>{{ session('lightbox.message') }}</p>
                <div class="lightbox-actions">
                    <button type="button" class="btn btn--small"
                        onclick="document.getElementById('status-lightbox').remove()">OK</button>
                </div>
            </div>
        </div>
        <script>
            setTimeout(function () {
                var el = document.getElementById('status-lightbox');
                if (el) el.remove();
            }, 8000);
        </script>
    @endif

    <script>
        (function () {
            // Filter forms marked with data-auto-filter submit as soon as a
            // select, date/month input or checkbox changes. Text search keeps
            // its normal Enter/submit behavior.
            document.addEventListener('change', function (event) {
                var form = event.target.closest('form[data-auto-filter]');

                if (!form) return;

                if (!event.target.matches('select, input[type="date"], input[type="month"], input[type="checkbox"], input[type="radio"]')) {
                    return;
                }

                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });

            // Native date/month inputs often open the picker only from the
            // calendar icon. Open it when the field itself is clicked too.
            document.addEventListener('click', function (event) {
                var input = event.target.closest('input[type="month"], input[type="date"]');

                if (!input || typeof input.showPicker !== 'function') return;

                try {
                    input.showPicker();
                } catch (e) {
                    // The picker is already open or the browser blocked it.
                }
            });
        })();
    </script>

    <script>
        (function () {
            function closeMenus(except) {
                document.querySelectorAll('[data-menu]').forEach(function (menu) {
                    if (menu === except) return;
                    var panel = menu.querySelector('[data-menu-panel]');
                    var trigger = menu.querySelector('[data-menu-trigger]');
                    if (panel) panel.setAttribute('hidden', '');
                    if (trigger) trigger.setAttribute('aria-expanded', 'false');
                });
            }

            document.addEventListener('click', function (event) {
                var trigger = event.target.closest('[data-menu-trigger]');

                if (trigger) {
                    var menu = trigger.closest('[data-menu]');
                    var panel = menu ? menu.querySelector('[data-menu-panel]') : null;
                    if (!panel) return;
                    var isOpen = !panel.hasAttribute('hidden');
                    closeMenus(null);
                    if (!isOpen) {
                        panel.removeAttribute('hidden');
                        trigger.setAttribute('aria-expanded', 'true');
                    }
                    event.preventDefault();
                    return;
                }

                if (!event.target.closest('[data-menu-panel]')) {
                    closeMenus(null);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') closeMenus(null);
            });
        })();
    </script>

    <script>
        window.vaifToast = function (message, type) {
            var stack = document.getElementById('toast-stack');
            if (!stack) { if (window.console) console.warn(message); return; }
            var el = document.createElement('div');
            el.className = 'toast ' + (type === 'success' ? 'toast-success' : 'toast-error');
            el.setAttribute('role', 'alert');
            var span = document.createElement('span');
            span.textContent = message;
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('aria-label', 'Fechar');
            btn.innerHTML = '&times;';
            btn.addEventListener('click', function () { el.remove(); });
            el.appendChild(span);
            el.appendChild(btn);
            stack.appendChild(el);
            setTimeout(function () { el.remove(); }, 7000);
        };
        @if (session('error'))
            window.vaifToast(@json(session('error')), 'error');
        @endif
    </script>

    <script>
        (function () {
            var modal = document.getElementById('confirm-lightbox');
            if (!modal) return;

            var titleEl = document.getElementById('confirm-lightbox-title');
            var messageEl = document.getElementById('confirm-lightbox-message');
            var iconEl = document.getElementById('confirm-lightbox-icon');
            var okBtn = modal.querySelector('[data-confirm-ok]');
            var cancelBtn = modal.querySelector('[data-confirm-cancel]');
            var pending = null;
            var lastFocused = null;

            function close() {
                modal.hidden = true;
                pending = null;
                if (lastFocused && typeof lastFocused.focus === 'function') {
                    lastFocused.focus();
                }
                lastFocused = null;
            }

            function open(message, onConfirm, options) {
                options = options || {};
                var danger = options.danger === true;

                titleEl.textContent = options.title || (danger ? 'Confirmar exclusão' : 'Confirmar ação');
                messageEl.textContent = message;
                okBtn.textContent = options.confirmLabel || (danger ? 'Confirmar' : 'Continuar');
                okBtn.classList.toggle('btn--danger-solid', danger);
                iconEl.className = 'lightbox-icon ' + (danger ? 'lightbox-icon--danger' : 'lightbox-icon--warn');
                iconEl.textContent = danger ? '!' : '?';

                pending = onConfirm;
                lastFocused = document.activeElement;
                modal.hidden = false;
                (danger ? cancelBtn : okBtn).focus();
            }

            window.vaifConfirm = open;

            okBtn.addEventListener('click', function () {
                var callback = pending;
                close();
                if (callback) callback();
            });

            cancelBtn.addEventListener('click', close);
            modal.addEventListener('click', function (event) {
                if (event.target === modal) close();
            });

            document.addEventListener('keydown', function (event) {
                if (!modal.hidden && event.key === 'Escape') {
                    event.preventDefault();
                    close();
                }
            });

            // data-confirm on a <form>.
            document.addEventListener('submit', function (event) {
                var form = event.target;

                if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;

                if (form.dataset.confirmed === '1') {
                    delete form.dataset.confirmed;
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                var submitter = event.submitter || null;

                open(form.dataset.confirm, function () {
                    form.dataset.confirmed = '1';
                    if (typeof form.requestSubmit === 'function') {
                        submitter ? form.requestSubmit(submitter) : form.requestSubmit();
                    } else {
                        form.submit();
                    }
                }, { danger: form.dataset.confirmDanger === '1' });
            }, true);

            // data-confirm on a link or submit button.
            document.addEventListener('click', function (event) {
                var el = event.target.closest('[data-confirm]');

                if (!el || el.tagName === 'FORM') return;

                // A form-level confirmation wins for its own submit button.
                if (el.form && el.form.dataset.confirm) return;

                if (el.dataset.confirmed === '1') {
                    delete el.dataset.confirmed;
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();

                open(el.dataset.confirm, function () {
                    if (el.tagName === 'A') {
                        el.dataset.confirmed = '1';
                        el.click();
                        return;
                    }

                    if (el.form && typeof el.form.requestSubmit === 'function') {
                        el.form.requestSubmit(el);
                        return;
                    }

                    el.dataset.confirmed = '1';
                    el.click();
                }, { danger: el.dataset.confirmDanger === '1' });
            }, true);
        })();
    </script>

    @stack('scripts')
</body>
</html>
