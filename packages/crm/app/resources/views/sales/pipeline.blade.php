@extends('layouts.app')

@section('main-class', $view === 'kanban' ? 'is-wide' : '')

@section('title', 'Pipeline de vendas')

@section('content')
@include('sales.partials.styles')

<div class="panel" style="padding:16px 18px;">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:14px;">
        <div>
            <h1 style="margin:0;">Pipeline</h1>
            <p class="meta" style="margin-top:6px;">{{ $prospects->count() }} lead(s) neste filtro.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <a href="{{ route('sales.prospects.create') }}" class="btn btn--icon btn--icon-neutral" title="Novo prospect" aria-label="Novo prospect"><x-icon name="plus" /></a>
            <a href="{{ route('sales.backlog') }}" class="btn btn--icon btn--icon-neutral" title="Ver reativação" aria-label="Ver reativação"><x-icon name="rotate" /></a>
            <a href="{{ route('sales.dashboard') }}" class="btn btn--icon btn--icon-neutral" title="Cockpit" aria-label="Cockpit"><x-icon name="chart" /></a>
        </div>
    </div>

    <div style="display:flex; gap:8px; margin-bottom:14px;">
        <a href="{{ route('sales.pipeline', array_merge(request()->except('view'), ['view' => 'kanban'])) }}" class="btn btn--icon btn--icon-neutral {{ $view === 'kanban' ? 'is-active' : '' }}" title="Quadro geral" aria-label="Quadro geral"><x-icon name="grid" /></a>
        <a href="{{ route('sales.pipeline', array_merge(request()->except('view'), ['view' => 'list'])) }}" class="btn btn--icon btn--icon-neutral {{ $view === 'list' ? 'is-active' : '' }}" title="Lista" aria-label="Lista"><x-icon name="list" /></a>
    </div>

    <form method="get" data-auto-filter action="{{ route('sales.pipeline') }}" class="sales-toolbar">
        <input type="hidden" name="view" value="{{ $view }}">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar por nome, Instagram ou WhatsApp">

        <select name="status">
            <option value="active" @selected($status === 'active')>Ativos</option>
            <option value="backlog" @selected($status === 'backlog')>Backlog</option>
            <option value="archived" @selected($status === 'archived')>Arquivados</option>
        </select>

        <select name="stage">
            <option value="">Todos os estágios</option>
            @foreach ($stages as $stage)
                <option value="{{ $stage->key }}" @selected(request('stage') === $stage->key)>{{ $stage->label_pt }}</option>
            @endforeach
        </select>

        <select name="band">
            <option value="">Todos os produtos</option>
            @foreach ($bands as $key => $label)
                <option value="{{ $key }}" @selected(request('band') === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="owner">
            <option value="">Todos os donos</option>
            @foreach ($owners as $owner)
                <option value="{{ $owner->id }}" @selected((string) request('owner') === (string) $owner->id)>{{ $owner->name }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn btn--small btn--icon btn--icon-neutral" title="Filtrar" aria-label="Filtrar"><x-icon name="filter" /></button>
        <a href="{{ route('sales.pipeline', ['view' => $view]) }}" class="btn btn--small btn--icon btn--icon-neutral" title="Limpar" aria-label="Limpar"><x-icon name="x" /></a>
    </form>

    @if ($view === 'list')
        @include('sales.partials.pipeline-table')
    @elseif ($prospects->isEmpty())
        <p class="sales-empty">Nenhum lead encontrado com esses filtros.</p>
    @else
        <div class="kanban">
            @foreach ($columns as $column)
                @php
                    $items = $grouped[$column->key] ?? collect();
                @endphp
                <div class="kanban-col" data-stage="{{ $column->key }}">
                    <div class="kanban-col-head">
                        <span>{{ $column->label_pt }}</span>
                        <span class="kanban-count">{{ $items->count() }}</span>
                    </div>
                    <div class="kanban-col-body">
                        @foreach ($items as $prospect)
                            @php
                                $chip = $prospect->booked_call_at
                                    ? 'Call '.$prospect->booked_call_at->format('d/m H:i')
                                    : ($prospect->next_action_at ? 'Próx. '.$prospect->next_action_at->format('d/m H:i') : null);
                            @endphp
                            <div class="kanban-card" draggable="true"
                                 data-id="{{ $prospect->id }}"
                                 data-stage="{{ $prospect->stage_key?->value }}"
                                 data-url="{{ route('sales.prospects.stage', $prospect) }}">
                                <div class="kanban-card-top">
                                    <a href="{{ route('sales.prospects.show', $prospect) }}" class="kanban-card-name">{{ $prospect->name }}</a>
                                    @include('sales.partials.band', ['prospect' => $prospect])
                                </div>
                                <div class="kanban-card-meta">
                                    {{ $prospect->revenueLabel() }}
                                    <span class="kanban-dot">·</span> score {{ $prospect->score }}
                                </div>
                                <div class="kanban-card-sub">
                                    {{ $prospect->displayPhone() }}
                                    @if ($prospect->instagram) · &#64;{{ $prospect->instagram }} @endif
                                </div>
                                @if ($chip)
                                    <span class="kanban-time">{{ $chip }}</span>
                                @endif
                                <div style="margin-top:8px;">
                                    @include('sales.partials.assign', ['prospect' => $prospect])
                                </div>
                            </div>
                        @endforeach

                        @if ($items->isEmpty())
                            <p class="kanban-empty">—</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <script>
            (function () {
                var token = '{{ csrf_token() }}';
                var dragging = null;

                function updateCounts() {
                    document.querySelectorAll('.kanban-col').forEach(function (col) {
                        var badge = col.querySelector('.kanban-count');
                        if (badge) badge.textContent = col.querySelectorAll('.kanban-card').length;
                    });
                }

                document.querySelectorAll('.kanban-card').forEach(function (card) {
                    card.addEventListener('dragstart', function (e) {
                        dragging = card;
                        card.classList.add('is-dragging');
                        if (e.dataTransfer) {
                            e.dataTransfer.effectAllowed = 'move';
                            e.dataTransfer.setData('text/plain', card.dataset.id || '');
                        }
                    });
                    card.addEventListener('dragend', function () {
                        card.classList.remove('is-dragging');
                        dragging = null;
                    });
                });

                document.querySelectorAll('.kanban-col').forEach(function (col) {
                    col.addEventListener('dragover', function (e) {
                        e.preventDefault();
                        col.classList.add('is-over');
                    });
                    col.addEventListener('dragleave', function () {
                        col.classList.remove('is-over');
                    });
                    col.addEventListener('drop', function (e) {
                        e.preventDefault();
                        col.classList.remove('is-over');

                        if (!dragging) return;

                        var card = dragging;
                        var targetStage = col.dataset.stage;
                        if (!targetStage || targetStage === card.dataset.stage) return;

                        var body = col.querySelector('.kanban-col-body');
                        if (!body) return;

                        var previousBody = card.parentElement;
                        body.appendChild(card);
                        card.dataset.stage = targetStage;
                        updateCounts();

                        fetch(card.dataset.url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({ stage_key: targetStage })
                        }).then(function (resp) {
                            return resp.json().catch(function () { return {}; }).then(function (body) {
                                return { ok: resp.ok, body: body || {} };
                            });
                        }).then(function (result) {
                            if (result.ok && result.body.ok !== false) return;
                            var body = result.body || {};
                            var message = body.error
                                || (body.errors && body.errors.stage_key && body.errors.stage_key[0])
                                || body.message
                                || 'Não foi possível mover o lead. Tente novamente.';
                            throw new Error(message);
                        }).catch(function (err) {
                            if (previousBody) previousBody.appendChild(card);
                            var revertCol = previousBody ? previousBody.closest('.kanban-col') : null;
                            card.dataset.stage = revertCol ? revertCol.dataset.stage : '';
                            updateCounts();
                            var message = err && err.message ? err.message : 'Não foi possível mover o lead. Tente novamente.';
                            if (window.vaifToast) {
                                window.vaifToast(message, 'error');
                            }
                        });
                    });
                });
            })();
        </script>
    @endif
</div>
@endsection
