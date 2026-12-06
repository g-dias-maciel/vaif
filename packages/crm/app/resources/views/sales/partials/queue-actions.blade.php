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
            <button class="btn btn--icon btn--icon-ok" type="submit" title="Compareceu" aria-label="Compareceu"><x-icon name="check" /></button>
        </form>
        <form method="post" action="{{ route('sales.prospects.outcome', $prospect) }}">
            @csrf
            <input type="hidden" name="outcome" value="no_show">
            <button class="btn btn--icon" type="submit" title="Não veio" aria-label="Não veio"><x-icon name="x" /></button>
        </form>
        <form method="post" action="{{ route('sales.prospects.outcome', $prospect) }}">
            @csrf
            <input type="hidden" name="outcome" value="rescheduled">
            <button class="btn btn--icon btn--icon-neutral" type="submit" title="Reagendar" aria-label="Reagendar"><x-icon name="calendar" /></button>
        </form>
    @endif

    @if ($action === 'reactivate')
        <form method="post" action="{{ route('sales.backlog.promote', $prospect) }}">
            @csrf
            <button class="btn btn--icon btn--icon-ok" type="submit" title="Reativar" aria-label="Reativar"><x-icon name="rotate" /></button>
        </form>
    @endif

    <a class="btn btn--icon btn--icon-neutral" href="{{ route('sales.prospects.draft', ['prospect' => $prospect, 'kind' => $kind]) }}" title="Sugerir mensagem" aria-label="Sugerir mensagem"><x-icon name="message" /></a>

    @if ($prospect->hasChatStarted())
        <span class="chat-flag" title="Conversa já iniciada no WhatsApp">chat ✓</span>
    @else
        <form method="post" action="{{ route('sales.prospects.check-chat', $prospect) }}">
            @csrf
            <button class="btn btn--icon btn--icon-neutral" type="submit" title="Ver conversa no WhatsApp" aria-label="Ver conversa"><x-icon name="phone" /></button>
        </form>
    @endif

    @include('sales.partials.assign', ['prospect' => $prospect])
</div>
