@php
    $kind = match (true) {
        $action === 'reactivate' => 'reactivation',
        $action === 'follow' => 'second_call',
        $prospect->booked_call_at !== null && $prospect->booked_call_at->isPast() => 'no_show',
        default => 'reminder',
    };
@endphp

<div class="queue-actions-inner">
    @if ($action === 'call')
        <form method="post" action="{{ route('sales.prospects.outcome', $prospect) }}">
            @csrf
            <input type="hidden" name="outcome" value="attended">
            <button class="btn btn--small" type="submit">Compareceu</button>
        </form>
        <form method="post" action="{{ route('sales.prospects.outcome', $prospect) }}">
            @csrf
            <input type="hidden" name="outcome" value="no_show">
            <button class="btn btn--ghost btn--small" type="submit">Não veio</button>
        </form>
        <form method="post" action="{{ route('sales.prospects.outcome', $prospect) }}">
            @csrf
            <input type="hidden" name="outcome" value="rescheduled">
            <button class="btn btn--ghost btn--small" type="submit">Reagendar</button>
        </form>
    @endif

    @if ($action === 'reactivate')
        <form method="post" action="{{ route('sales.backlog.promote', $prospect) }}">
            @csrf
            <button class="btn btn--small" type="submit">Reativar</button>
        </form>
    @endif

    <a class="btn btn--ghost btn--small" href="{{ route('sales.prospects.draft', ['prospect' => $prospect, 'kind' => $kind]) }}">Sugerir msg</a>

    @if ($prospect->hasChatStarted())
        <span class="chat-flag" title="Conversa já iniciada no WhatsApp">chat ✓</span>
    @else
        <form method="post" action="{{ route('sales.prospects.check-chat', $prospect) }}">
            @csrf
            <button class="btn btn--ghost btn--small" type="submit" title="Verifica se já existe conversa no WhatsApp">Ver conversa</button>
        </form>
    @endif
</div>
