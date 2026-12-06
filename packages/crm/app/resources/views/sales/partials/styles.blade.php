<style>
    .sales-table { width: 100%; border-collapse: collapse; }
    .sales-table th, .sales-table td { padding: 10px 8px; border-bottom: 1px solid var(--border); text-align: left; font-size: .82rem; vertical-align: top; }
    .sales-table th { color: var(--muted); font-size: .65rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
    .sales-table tr:hover td { background: var(--panel-2); }
    .sales-table a { color: var(--ink); }
    .sales-table a:hover { color: var(--gold); }
    .sales-toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px; }
    .sales-toolbar input, .sales-toolbar select {
        background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
        color: var(--ink); padding: 9px 12px; font-family: 'Montserrat', sans-serif; font-size: .82rem;
    }
    .sales-toolbar input { flex: 1; min-width: 200px; }
    .sales-toolbar input:focus, .sales-toolbar select:focus { outline: none; border-color: var(--gold); }
    .sales-empty { color: var(--muted); font-size: .85rem; padding: 18px 4px; }
    .sales-check { display: inline-flex; align-items: center; gap: 6px; color: var(--muted); font-size: .78rem; }
    .sales-check input { accent-color: var(--gold); }
    .band { display: inline-block; padding: 3px 8px; border-radius: 999px; border: 1px solid var(--border); font-size: .66rem; text-transform: uppercase; letter-spacing: .5px; white-space: nowrap; }
    .band--full { border-color: var(--gold); color: var(--gold); }
    .band--retainer { border-color: #4ade80; color: #4ade80; }
    .band--entry { border-color: #60a5fa; color: #60a5fa; }
    .band--nurture { border-color: var(--muted); color: var(--muted); }
    .band--client { border-color: var(--gold); color: var(--ink); background: rgba(212, 176, 76, .12); }
    .sales-sub { color: var(--muted); font-size: .78rem; margin-top: 3px; }
    .sales-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 14px; }
    .sales-grid .label { font-size: .64rem; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 3px; }
    .sales-grid .value { font-size: .9rem; }
    .sales-form { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .sales-form label { display: flex; flex-direction: column; gap: 6px; font-size: .66rem; text-transform: uppercase; letter-spacing: .8px; color: var(--muted); }
    .sales-form input, .sales-form select, .sales-form textarea {
        background: var(--bg); border: 1px solid var(--border); border-radius: 8px;
        color: var(--ink); padding: 9px 12px; font-family: 'Montserrat', sans-serif; font-size: .85rem;
    }
    .sales-form input:focus, .sales-form select:focus, .sales-form textarea:focus { outline: none; border-color: var(--gold); }
    .sales-form textarea { min-height: 84px; resize: vertical; }
    .sales-form .full { grid-column: 1 / -1; }
    .sales-errors { background: #2a0a0a; border: 1px solid var(--danger); color: #fecaca; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-size: .85rem; }
    .sales-errors ul { margin: 0; padding-left: 18px; }
    .activity { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--border); }
    .activity:last-child { border-bottom: 0; }
    .activity-type { flex: 0 0 auto; font-size: .62rem; text-transform: uppercase; letter-spacing: .6px; color: var(--gold); border: 1px solid var(--border); border-radius: 999px; padding: 4px 8px; height: fit-content; }
    .activity-body { flex: 1; min-width: 0; }
    .activity-body strong { font-size: .88rem; }
    .activity-body p { color: var(--ink); font-size: .84rem; margin: 4px 0 0; white-space: pre-wrap; }
    .activity-meta { color: var(--muted); font-size: .68rem; margin-top: 5px; }
    .kanban { display: flex; gap: 14px; overflow-x: auto; padding-bottom: 8px; align-items: flex-start; }
    .kanban-col {
        flex: 1 1 200px; min-width: 200px; background: var(--bg); border: 1px solid var(--border);
        border-radius: 12px; display: flex; flex-direction: column; max-height: calc(100vh - 300px);
    }
    .kanban-col.is-over { border-color: var(--gold); background: rgba(212, 176, 76, .06); }
    .kanban-col-head {
        display: flex; justify-content: space-between; align-items: center; gap: 8px;
        padding: 10px 12px; border-bottom: 1px solid var(--border);
        font-size: .68rem; text-transform: uppercase; letter-spacing: .8px; color: var(--muted);
    }
    .kanban-count { color: var(--gold); border: 1px solid var(--border); border-radius: 999px; padding: 1px 8px; }
    .kanban-col-body { padding: 10px; display: flex; flex-direction: column; gap: 8px; overflow-y: auto; min-height: 60px; }
    .kanban-card {
        background: var(--panel-2); border: 1px solid var(--border); border-radius: 10px;
        padding: 10px 12px; cursor: grab; transition: border-color .15s ease;
    }
    .kanban-card:hover { border-color: var(--gold); }
    .kanban-card.is-dragging { opacity: .45; }
    .kanban-card-top { display: flex; justify-content: space-between; gap: 6px 8px; align-items: flex-start; flex-wrap: wrap; }
    .kanban-card-name { color: var(--ink); font-weight: 600; font-size: .86rem; text-decoration: none; word-break: break-word; }
    .kanban-card-name:hover { color: var(--gold); }
    .kanban-card .band { white-space: normal; max-width: 100%; }
    .kanban-card-meta { color: var(--muted); font-size: .74rem; margin-top: 5px; }
    .kanban-card-sub { color: var(--muted); font-size: .72rem; margin-top: 2px; }
    .kanban-dot { color: var(--border); }
    .kanban-time {
        display: inline-block; margin-top: 7px; font-size: .7rem; color: var(--gold);
        border: 1px solid var(--border); border-radius: 999px; padding: 2px 8px;
    }
    .kanban-empty { color: var(--muted); text-align: center; font-size: .8rem; padding: 8px 0; }
    .assign-form { margin: 0; }
    .assign-select {
        background: var(--bg); border: 1px solid var(--border); border-radius: 6px; color: var(--ink);
        font-family: 'Montserrat', sans-serif; font-size: .7rem; padding: 3px 6px; max-width: 150px;
    }
    .assign-select:focus { outline: none; border-color: var(--gold); }
    .assign-owner { color: var(--muted); font-size: .72rem; }
    .collapse > summary { cursor: pointer; list-style: none; font-size: .72rem; text-transform: uppercase; letter-spacing: .8px; color: var(--muted); display: flex; align-items: center; gap: 8px; }
    .collapse > summary::-webkit-details-marker { display: none; }
    .collapse > summary::before { content: '▸'; color: var(--gold); font-size: .8rem; }
    .collapse[open] > summary::before { content: '▾'; }
    .collapse[open] > summary { margin-bottom: 14px; color: var(--ink); }
    .collapse > summary:hover { color: var(--gold); }
</style>
