@php
    $kind = match (true) {
        $action === 'reactivate' => 'reactivation',
        $action === 'follow' => 'second_call',
        $prospect->booked_call_at !== null && $prospect->booked_call_at->isPast() => 'no_show',
        default => 'reminder',
    };
@endphp

<div class="queue-actions-inner">
    <x-menu>
        @if ($action === 'call')
            <form method="post" action="{{ route('sales.prospects.outcome', $prospect) }}">
                @csrf
                <input type="hidden" name="outcome" value="attended">
                <button type="submit" class="menu__item"><x-icon name="check" /> Compareceu</button>
            </form>
            <form method="post" action="{{ route('sales.prospects.outcome', $prospect) }}">
                @csrf
                <input type="hidden" name="outcome" value="no_show">
                <button type="submit" class="menu__item is-danger"><x-icon name="x" /> Não veio</button>
            </form>
            <form method="post" action="{{ route('sales.prospects.outcome', $prospect) }}">
                @csrf
                <input type="hidden" name="outcome" value="rescheduled">
                <button type="submit" class="menu__item"><x-icon name="calendar" /> Reagendar</button>
            </form>
        @endif

        @if ($action === 'reactivate')
            <form method="post" action="{{ route('sales.backlog.promote', $prospect) }}">
                @csrf
                <button type="submit" class="menu__item"><x-icon name="rotate" /> Reativar</button>
            </form>
        @endif

        <a class="menu__item" href="{{ route('sales.prospects.draft', ['prospect' => $prospect, 'kind' => $kind]) }}"><x-icon name="message" /> Sugerir mensagem</a>

        @if (! $prospect->hasChatStarted())
            <form method="post" action="{{ route('sales.prospects.check-chat', $prospect) }}">
                @csrf
                <button type="submit" class="menu__item"><x-icon name="phone" /> Ver conversa</button>
            </form>
        @endif
    </x-menu>

    @if ($prospect->hasChatStarted())
        <span class="chat-flag" title="Conversa já iniciada no WhatsApp">✓</span>
    @endif

    @include('sales.partials.assign', ['prospect' => $prospect])
</div>
