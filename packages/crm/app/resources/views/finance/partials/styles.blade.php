@include('sales.partials.styles')
<style>
    .fin-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; }
    .fin-card { background: var(--panel-2); border: 1px solid var(--border); border-radius: 12px; padding: 16px; }
    .fin-card .label { color: var(--muted); font-size: .62rem; text-transform: uppercase; letter-spacing: 1px; }
    .fin-card .value { font-size: 1.35rem; margin-top: 6px; }
    .fin-card .hint { color: var(--muted); font-size: .72rem; margin-top: 5px; }
    .fin-tone-ok { color: #4ade80; }
    .fin-tone-danger { color: #f87171; }
    .fin-tone-pending { color: #fbbf24; }
    .fin-tone-muted { color: var(--muted); }
    .fin-badge { display: inline-block; padding: 3px 8px; border-radius: 999px; border: 1px solid var(--border); font-size: .64rem; text-transform: uppercase; letter-spacing: .5px; white-space: nowrap; }
    .fin-badge--ok { color: #4ade80; border-color: #4ade80; }
    .fin-badge--danger { color: #f87171; border-color: #f87171; }
    .fin-badge--pending { color: #fbbf24; border-color: #fbbf24; }
    .fin-badge--muted { color: var(--muted); }
    .fin-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .fin-section { margin-top: 22px; }
    .fin-section h2 { margin: 0 0 10px; font-size: 1rem; }
    .fin-note { color: var(--muted); font-size: .78rem; }
    .fin-client-hero { display: flex; justify-content: space-between; gap: 20px; align-items: flex-start; flex-wrap: wrap; padding-bottom: 18px; border-bottom: 1px solid var(--border); margin-bottom: 18px; }
    .fin-client-identity { display: flex; gap: 14px; align-items: center; min-width: 280px; }
    .fin-client-avatar { width: 56px; height: 56px; border-radius: 15px; background: linear-gradient(135deg, #fbbf24, #f97316); color: #0A0A0A; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.35rem; flex: 0 0 56px; }
    .fin-client-name { font-size: 1.55rem; margin: 0; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .fin-client-meta { display: flex; flex-wrap: wrap; gap: 6px 18px; color: var(--muted); font-size: .76rem; margin-top: 5px; }
    .fin-client-meta span { display: inline-flex; align-items: center; gap: 5px; }
    .fin-avatar-dot { width: 5px; height: 5px; border-radius: 50%; background: var(--border); display: inline-block; }
    .fin-contract-card { padding: 16px 18px; }
    .fin-contract-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 14px; margin-top: 12px; }
    .fin-contract-item .label { color: var(--muted); font-size: .6rem; text-transform: uppercase; letter-spacing: 1px; }
    .fin-contract-item .value { margin-top: 4px; font-size: .86rem; }
    .fin-section-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
    .fin-section-head h2 { margin: 0; font-size: 1rem; }
    .fin-section-head .meta { margin: 0; }
    .fin-stats-inline { display: flex; gap: 18px; flex-wrap: wrap; color: var(--muted); font-size: .74rem; }
    .fin-stats-inline strong { color: var(--ink); font-weight: 600; }
    .fin-pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; border-radius: 999px; font-size: .62rem; text-transform: uppercase; letter-spacing: .5px; border: 1px solid var(--border); color: var(--muted); }
    .fin-pill--ok { border-color: #4ade80; color: #4ade80; }
    .fin-pill--danger { border-color: #f87171; color: #f87171; }
    .fin-pill--pending { border-color: #fbbf24; color: #fbbf24; }
    .fin-alert-card { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; padding: 13px 16px; border-radius: 10px; border: 1px solid var(--danger); background: #2a0a0a; color: #fecaca; margin: 16px 0 2px; font-size: .82rem; }
    .fin-alert-card strong { color: #fff; }
    .fin-actions-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .fin-summary-table td:first-child { color: var(--muted); }
    .fin-subnav { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; padding-bottom: 10px; margin: -4px 0 14px; border-bottom: 1px solid var(--border); }
    .fin-subnav__item { color: var(--muted); font-size: .78rem; padding: 7px 10px; border-radius: 8px; white-space: nowrap; }
    .fin-subnav__item:hover { color: var(--ink); background: var(--panel-2); opacity: 1; }
    .fin-subnav__item.is-active { color: #0A0A0A; background: #fbbf24; font-weight: 600; }
    .fin-subnav__back { color: var(--ink); font-size: .78rem; padding: 7px 10px; margin-right: 4px; border: 1px solid var(--border); border-radius: 8px; white-space: nowrap; }
    .fin-subnav__back:hover { border-color: #fbbf24; background: var(--panel-2); opacity: 1; }
    .fin-breadcrumbs { display: flex; flex-wrap: wrap; gap: 5px; align-items: center; font-size: .72rem; color: var(--muted); margin: 0 0 12px; }
    .fin-breadcrumbs a { color: var(--muted); }
    .fin-breadcrumbs a:hover { color: var(--ink); opacity: 1; }
    .fin-breadcrumbs__current { color: var(--ink); font-weight: 600; }
    .fin-breadcrumbs__sep { color: #3a3a3a; }
    .fin-month-nav { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
    .fin-month-nav a { font-size: .75rem; }
    .fin-tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border); margin: 22px 0 16px; flex-wrap: wrap; }
    .fin-tab { background: transparent; border: 0; color: var(--muted); padding: 9px 14px; cursor: pointer; font: inherit; font-size: .82rem; border-bottom: 2px solid transparent; }
    .fin-tab:hover { color: var(--ink); }
    .fin-tab.is-active { color: var(--ink); border-bottom-color: #fbbf24; font-weight: 600; }
    .fin-tab-panel { display: none; }
    .fin-tab-panel.is-active { display: block; }
    .fin-partner { border: 1px solid var(--border); border-radius: 12px; padding: 16px; margin-bottom: 14px; background: var(--panel-2); }
    .fin-partner__head { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; flex-wrap: wrap; margin-bottom: 10px; }
    .fin-partner__name { font-weight: 600; }
    .fin-partner__total { font-size: 1.1rem; }
    .fin-expense-pick { display: flex; justify-content: space-between; gap: 10px; padding: 6px 0; border-bottom: 1px solid var(--border); font-size: .8rem; }
    .fin-expense-pick:last-child { border-bottom: 0; }
    .fin-expense-pick label { display: flex; gap: 8px; align-items: flex-start; flex: 1; cursor: pointer; }
    .fin-subtotal { display: flex; justify-content: space-between; gap: 12px; padding-top: 10px; margin-top: 8px; border-top: 1px dashed var(--border); font-size: .8rem; }
    .fin-item-row { display: grid; grid-template-columns: 1fr 90px 130px 34px; gap: 8px; margin-bottom: 8px; align-items: end; }
    .fin-item-row label { font-size: .7rem; color: var(--muted); display: flex; flex-direction: column; gap: 4px; }
    .fin-mini { font-size: .7rem; color: var(--muted); }
    .fin-print-only { display: none; }
    @media print {
        .nav, .sidebar, .topbar, .fin-no-print { display: none !important; }
        body { background: #fff !important; color: #000 !important; }
        .panel { border: 0 !important; background: #fff !important; box-shadow: none !important; }
        .fin-print-only { display: block; }
    }
</style>
