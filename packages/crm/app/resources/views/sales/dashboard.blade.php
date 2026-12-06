@extends('layouts.app')

@section('title', 'Cockpit de vendas')

@section('content')
@include('sales.partials.styles')

<style>
    .queue-section { margin-top: 26px; }
    .queue-section .section-title { display: flex; align-items: center; gap: 10px; }
    .queue-count { font-size: .7rem; color: var(--gold); border: 1px solid var(--border); border-radius: 999px; padding: 2px 9px; }
    .queue-actions-inner { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .queue-actions-inner form { margin: 0; }
    .chat-flag { color: #4ade80; font-size: .74rem; }
    .chat-missing { color: var(--muted); font-size: .74rem; }
</style>

<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 style="margin:0;">Cockpit de vendas</h1>
            <p class="meta" style="margin-top:6px;">Sua fila de ação do dia — calls, no-shows, follow-ups, deals parados e reativação.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('sales.pipeline') }}" class="btn">Abrir pipeline</a>
            <a href="{{ route('sales.backlog') }}" class="btn btn--ghost">Reativação</a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-value">{{ $callsToday }}</div>
            <div class="stat-label">Calls hoje/amanhã</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ $noShows }}</div>
            <div class="stat-label">No-shows</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ $proposals }}</div>
            <div class="stat-label">Em proposta</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">R$ {{ number_format($mrrCents / 100, 0, ',', '.') }}</div>
            <div class="stat-label">MRR contratado</div>
        </div>
    </div>

    @foreach ($queues as $queue)
        <div class="queue-section">
            <h2 class="section-title">
                {{ $queue['title'] }}
                <span class="queue-count">{{ $queue['items']->count() }}</span>
            </h2>
            <p class="meta" style="margin:-4px 0 10px;">{{ $queue['hint'] }}</p>

            @if ($queue['items']->isEmpty())
                <p class="sales-empty">Nada nesta fila.</p>
            @else
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>Prospect</th>
                            <th>Produto indicado</th>
                            <th>Score</th>
                            <th>Receita</th>
                            <th>Quando</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($queue['items'] as $prospect)
                            @php
                                $when = match ($queue['key']) {
                                    'today', 'awaiting' => $prospect->booked_call_at?->format('d/m H:i'),
                                    'followups' => $prospect->next_action_at?->format('d/m H:i'),
                                    'stuck' => $prospect->stage?->label_pt,
                                    default => $prospect->last_contact_at?->format('d/m/Y') ?? 'sem contato',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('sales.prospects.show', $prospect) }}"><strong>{{ $prospect->name }}</strong></a>
                                    <div class="sales-sub">
                                        {{ $prospect->displayPhone() }}
                                        @if ($prospect->instagram) · &#64;{{ $prospect->instagram }} @endif
                                    </div>
                                </td>
                                <td>@include('sales.partials.band', ['prospect' => $prospect])</td>
                                <td>{{ $prospect->score }}</td>
                                <td>{{ $prospect->revenueLabel() }}</td>
                                <td>
                                    {{ $when ?? '—' }}
                                    @if ($queue['key'] === 'awaiting')
                                        <div class="sales-sub">sem resultado</div>
                                    @endif
                                </td>
                                <td>
                                    @include('sales.partials.queue-actions', ['prospect' => $prospect, 'action' => $queue['action']])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endforeach
</div>
@endsection
