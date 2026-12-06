@extends('layouts.app')

@section('title', 'Financeiro — '.$month->format('m/Y'))

@section('content')
@include('finance.partials.styles')
@include('finance.partials.nav', ['active' => 'month', 'navMonth' => $month, 'backUrl' => route('finance.dashboard', ['year' => $month->year])])
@include('finance.partials.breadcrumbs', ['items' => [['label' => $month->format('m/Y'), 'url' => null]]])

@php
    $profit = (int) $summary['profit_cents'];
    $reserve = max(0, (int) $reserveCents);
    $distributable = max(0, $profit - $reserve);
    $profitRows = $distributions->where('kind', \App\Models\FinanceDistribution::KIND_PROFIT)->keyBy('partner_id');
    $reimbursementRows = $distributions->where('kind', \App\Models\FinanceDistribution::KIND_REIMBURSEMENT)->keyBy('partner_id');
@endphp

<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:14px;">
        <div>
            <h1 style="margin:0;">{{ $month->format('m/Y') }}</h1>
            <p class="meta" style="margin-top:6px;">Entradas, saídas e distribuição de lucros do mês.</p>
        </div>
        <div class="fin-actions">
            <a href="{{ route('finance.invoices.create', ['month' => $month->format('Y-m'), 'return_to' => url()->full()]) }}" class="btn btn--small btn--icon btn--icon-neutral" title="Nova cobrança" aria-label="Nova cobrança"><x-icon name="plus" /></a>
            <a href="{{ route('finance.expenses.create', ['month' => $month->format('Y-m'), 'return_to' => url()->full()]) }}" class="btn btn--small btn--icon btn--icon-neutral" title="Nova despesa" aria-label="Nova despesa"><x-icon name="plus" /></a>
            <a href="{{ route('finance.dashboard', ['year' => $month->year]) }}" class="btn btn--ghost btn--small">Visão anual</a>
        </div>
    </div>

    <form method="get" action="{{ route('finance.months') }}" class="sales-toolbar">
        <input type="month" name="month" value="{{ $month->format('Y-m') }}" required>
        <span class="meta">Atualiza ao selecionar o mês.</span>
    </form>

    <div class="fin-month-nav" style="margin-bottom:18px;">
        <a href="{{ route('finance.months', ['month' => $month->copy()->subMonthNoOverflow()->format('Y-m')]) }}" class="btn btn--ghost btn--small">&lsaquo; {{ $month->copy()->subMonthNoOverflow()->format('m/Y') }}</a>
        <a href="{{ route('finance.months', ['month' => now()->format('Y-m')]) }}" class="btn btn--ghost btn--small">Hoje</a>
        <a href="{{ route('finance.months', ['month' => $month->copy()->addMonthNoOverflow()->format('Y-m')]) }}" class="btn btn--ghost btn--small">{{ $month->copy()->addMonthNoOverflow()->format('m/Y') }} &rsaquo;</a>
    </div>

    <div class="fin-grid" style="margin-bottom:20px;">
        <div class="fin-card">
            <div class="label">Recebido</div>
            <div class="value fin-tone-ok"><x-money :cents="$summary['received_cents']" /></div>
            <div class="hint">Cartão: <x-money :cents="$summary['received_card_cents']" /></div>
        </div>
        <div class="fin-card">
            <div class="label">Saídas pagas</div>
            <div class="value fin-tone-pending"><x-money :cents="$summary['expenses_paid_cents']" /></div>
            <div class="hint">A pagar: <x-money :cents="$summary['payables_cents']" /></div>
        </div>
        <div class="fin-card">
            <div class="label">Lucro líquido</div>
            <div class="value {{ $profit >= 0 ? 'fin-tone-ok' : 'fin-tone-danger' }}"><x-money :cents="$profit" /></div>
            <div class="hint">Recebido − saídas pagas</div>
        </div>
        <div class="fin-card">
            <div class="label">Distribuído</div>
            <div class="value"><x-money :cents="$summary['distributed_profit_cents']" /></div>
            <div class="hint">Reembolsos: <x-money :cents="$summary['distributed_reimbursement_cents']" /></div>
        </div>
        <div class="fin-card">
            <div class="label">Guardado</div>
            <div class="value {{ $summary['saved_cents'] >= 0 ? 'fin-tone-ok' : 'fin-tone-danger' }}"><x-money :cents="$summary['saved_cents']" /></div>
            <div class="hint">{{ $savedOverride !== null ? 'Valor histórico/manual' : 'Lucro − distribuições' }}</div>
        </div>
        <div class="fin-card">
            <div class="label">ROI</div>
            <div class="value {{ ($summary['roi_percent'] ?? 0) >= 0 ? 'fin-tone-ok' : 'fin-tone-danger' }}">
                {{ $summary['roi_percent'] !== null ? number_format($summary['roi_percent'], 2, ',', '.').'%' : '—' }}
            </div>
            <div class="hint">Lucro ÷ saídas pagas</div>
        </div>
        <div class="fin-card">
            <div class="label">A receber</div>
            <div class="value fin-tone-pending"><x-money :cents="$summary['receivable_cents']" /></div>
            <div class="hint">{{ $summary['awaiting_approval_count'] }} a aprovar</div>
        </div>
        <div class="fin-card">
            <div class="label">A pagar</div>
            <div class="value fin-tone-pending"><x-money :cents="$summary['payables_cents']" /></div>
            <div class="hint">Vencido: <x-money :cents="$summary['overdue_payables_cents']" /></div>
        </div>
    </div>

    <div class="fin-tabs">
        <button type="button" class="fin-tab is-active" data-fin-tab="entradas">Entradas</button>
        <button type="button" class="fin-tab" data-fin-tab="saidas">Saídas</button>
        <button type="button" class="fin-tab" data-fin-tab="distribuicao">Distribuição</button>
    </div>

    {{-- ENTRADAS --------------------------------------------------------- --}}
    <div class="fin-tab-panel is-active" data-fin-panel="entradas">
        @if ($entries->isEmpty())
            <p class="sales-empty">Nenhuma entrada neste mês.</p>
        @else
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Cliente</th>
                        <th>Descrição</th>
                        <th>Forma</th>
                        <th>Status</th>
                        <th>Valor</th>
                        <th>Pago</th>
                        <th>Saldo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entries as $entry)
                        <tr>
                            <td>{{ $entry['date']?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                @if (! empty($entry['prospect_id']))
                                    <a href="{{ route('finance.clients.show', ['prospect' => $entry['prospect_id'], 'return_to' => url()->full()]) }}"><strong>{{ $entry['client'] }}</strong></a>
                                @else
                                    <strong>{{ $entry['client'] }}</strong>
                                @endif
                            </td>
                            <td>
                                @if ($entry['invoice'])
                                    <a href="{{ route('finance.invoices.show', ['invoice' => $entry['invoice'], 'return_to' => url()->full()]) }}"><strong>{{ $entry['reference'] }}</strong></a>
                                    <div class="sales-sub">{{ \Illuminate\Support\Str::limit($entry['description'], 90) }}</div>
                                @else
                                    <strong>{{ $entry['reference'] }}</strong>
                                    <div class="sales-sub">{{ $entry['description'] }}</div>
                                @endif
                            </td>
                            <td>{{ $entry['method'] }}</td>
                            <td><span class="fin-badge fin-badge--{{ $entry['tone'] }}">{{ $entry['status'] }}</span></td>
                            <td><x-money :cents="$entry['amount_cents']" /></td>
                            <td><x-money :cents="$entry['paid_cents']" /></td>
                            <td><x-money :cents="$entry['balance_cents']" /></td>
                            <td>
                                @if ($entry['invoice'])
                                    <x-menu>
                                        @if ($entry['is_draft'])
                                            <form method="post" action="{{ route('finance.invoices.approve', $entry['invoice']) }}">
                                                @csrf
                                                <input type="hidden" name="return_to" value="{{ url()->full() }}">
                                                <button type="submit" class="menu__item" onclick="return confirm('Aprovar e enviar esta fatura pelo WhatsApp?');"><x-icon name="send" /> Aprovar e enviar</button>
                                            </form>
                                            <a class="menu__item" href="{{ route('finance.invoices.edit', ['invoice' => $entry['invoice'], 'return_to' => url()->full()]) }}"><x-icon name="edit" /> Editar</a>
                                        @elseif ($entry['can_remind'])
                                            <form method="post" action="{{ route('finance.invoices.remind', $entry['invoice']) }}">
                                                @csrf
                                                <input type="hidden" name="return_to" value="{{ url()->full() }}">
                                                <button type="submit" class="menu__item" onclick="return confirm('Enviar cobrança de atraso?');"><x-icon name="bell" /> Cobrar atraso</button>
                                            </form>
                                        @endif
                                        <a class="menu__item" href="{{ route('finance.invoices.show', ['invoice' => $entry['invoice'], 'return_to' => url()->full()]) }}"><x-icon name="eye" /> Abrir</a>
                                    </x-menu>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5"><strong>Total</strong></td>
                        <td><strong><x-money :cents="$entries->sum('amount_cents')" /></strong></td>
                        <td><strong><x-money :cents="$entries->sum('paid_cents')" /></strong></td>
                        <td><strong><x-money :cents="$entries->sum('balance_cents')" /></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        @endif

        <p class="fin-note" style="margin-top:12px;">
            Entradas = cobranças PIX + recebimentos de cartão/manuais sem cobrança. Pagamentos vinculados a uma cobrança já aparecem na coluna <strong>Pago</strong>.
        </p>
    </div>

    {{-- SAÍDAS ----------------------------------------------------------- --}}
    <div class="fin-tab-panel" data-fin-panel="saidas">
        <div class="fin-actions" style="margin-bottom:12px;">
            <form method="post" action="{{ route('finance.expenses.copy.store') }}">
                @csrf
                <input type="hidden" name="source" value="{{ $month->copy()->subMonthNoOverflow()->format('Y-m') }}">
                <input type="hidden" name="target" value="{{ $month->format('Y-m') }}">
                <input type="hidden" name="redirect" value="month">
                <button type="submit" class="btn btn--ghost btn--small">Repetir mês anterior</button>
            </form>
            <form method="post" action="{{ route('finance.expenses.generate-recurring') }}">
                @csrf
                <button type="submit" class="btn btn--ghost btn--small">Gerar recorrentes</button>
            </form>
        </div>

        @if ($expenses->isEmpty())
            <p class="sales-empty">Nenhuma despesa neste mês.</p>
        @else
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>Vencimento</th>
                        <th>Descrição</th>
                        <th>Categoria</th>
                        <th>Pago por</th>
                        <th>Status</th>
                        <th>Valor</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($expenses as $expense)
                        <tr>
                            <td>
                                {{ $expense->due_date?->format('d/m/Y') ?? '—' }}
                                @if ($expense->isOverdue())
                                    <div class="sales-sub fin-tone-danger">vencida</div>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('finance.expenses.edit', ['expense' => $expense, 'return_to' => url()->full()]) }}"><strong>{{ $expense->description }}</strong></a>
                                @if ($expense->notes)
                                    <div class="sales-sub">{{ \Illuminate\Support\Str::limit($expense->notes, 90) }}</div>
                                @endif
                            </td>
                            <td>{{ $expense->categoryLabel() }}</td>
                            <td>
                                {{ $expense->payerLabel() }}
                                @if ($expense->paid_by_partner_id)
                                    <div class="sales-sub {{ $expense->reimbursed_at ? 'fin-tone-ok' : 'fin-tone-pending' }}">
                                        {{ $expense->reimbursed_at ? 'reembolsado' : 'a reembolsar' }}
                                    </div>
                                @endif
                            </td>
                            <td><span class="fin-badge fin-badge--{{ $expense->statusTone() }}">{{ $expense->statusLabel() }}</span></td>
                            <td><x-money :cents="$expense->amount_cents" /></td>
                            <td>
                                <x-menu>
                                    @if ($expense->status === \App\Enums\ExpenseStatus::Pending)
                                        <form method="post" action="{{ route('finance.expenses.paid', $expense) }}">
                                            @csrf
                                            <button type="submit" class="menu__item"><x-icon name="check" /> Pagar</button>
                                        </form>
                                    @endif
                                    <a class="menu__item" href="{{ route('finance.expenses.edit', ['expense' => $expense, 'return_to' => url()->full()]) }}"><x-icon name="edit" /> Editar</a>
                                    @if ($expense->status === \App\Enums\ExpenseStatus::Pending)
                                        <form method="post" action="{{ route('finance.expenses.cancel', $expense) }}" onsubmit="return confirm('Cancelar esta despesa?');">
                                            @csrf
                                            <button type="submit" class="menu__item is-danger"><x-icon name="x" /> Cancelar</button>
                                        </form>
                                    @endif
                                </x-menu>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5"><strong>Total</strong></td>
                        <td><strong><x-money :cents="$expenses->sum('amount_cents')" /></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </div>

    {{-- DISTRIBUIÇÃO ----------------------------------------------------- --}}
    <div class="fin-tab-panel" data-fin-panel="distribuicao">
        @if ($partners->isEmpty())
            <p class="sales-empty">Cadastre os sócios em <a href="{{ route('finance.settings') }}">Configuração financeira</a> para distribuir o lucro.</p>
        @else
            <div class="fin-grid" style="margin-bottom:16px;">
                <div class="fin-card">
                    <div class="label">Lucro distribuível</div>
                    <div class="value {{ $distributable > 0 ? 'fin-tone-ok' : 'fin-tone-muted' }}"><x-money :cents="$distributable" /></div>
                    <div class="hint">Lucro − reserva da empresa</div>
                </div>
                <div class="fin-card">
                    <div class="label">Reserva da empresa</div>
                    <div class="value"><x-money :cents="$reserve" /></div>
                    <div class="hint">{{ $reserveOverride ? 'Definida para este mês' : number_format($reservePercent, 2, ',', '.').'% do lucro' }}</div>
                </div>
                <div class="fin-card">
                    <div class="label">Distribuído</div>
                    <div class="value"><x-money :cents="$summary['distributed_profit_cents']" /></div>
                </div>
                <div class="fin-card">
                    <div class="label">Reembolsos</div>
                    <div class="value fin-tone-pending"><x-money :cents="$summary['distributed_reimbursement_cents']" /></div>
                </div>
                <div class="fin-card">
                    <div class="label">Guardado</div>
                    <div class="value {{ $summary['saved_cents'] >= 0 ? 'fin-tone-ok' : 'fin-tone-danger' }}"><x-money :cents="$summary['saved_cents']" /></div>
                </div>
            </div>

            <form method="post" action="{{ route('finance.months.distribution') }}" id="distributionForm">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">

                <div class="fin-partner">
                    <div class="fin-partner__head">
                        <div>
                            <div class="fin-partner__name">Guardar na empresa</div>
                            <div class="fin-mini">Reserva antes de dividir o lucro entre os sócios.</div>
                        </div>
                    </div>
                    <div class="sales-form" style="display:grid;grid-template-columns:1fr 2fr;gap:14px;align-items:end;">
                        <label>
                            Reserva (R$)
                            <input type="number" step="0.01" min="0" name="reserve" value="{{ number_format($reserve / 100, 2, '.', '') }}" data-reserve-input>
                        </label>
                        <p class="fin-mini" style="margin:0;">
                            Sugestão de {{ number_format($reservePercent, 2, ',', '.') }}% do lucro.
                            O restante (<x-money :cents="$distributable" />) é dividido pela participação.
                        </p>
                    </div>
                </div>

                @foreach ($partners as $partner)
                    @php
                        $profitRow = $profitRows->get($partner->id);
                        $reimbursementRow = $reimbursementRows->get($partner->id);
                        $profitValue = $profitRow
                            ? $profitRow->amount_cents / 100
                            : round($distributable * $partner->share_bps / 10000 / 100, 2);
                        $partnerExpenses = $unreimbursed->get($partner->id, collect());
                        $reimbursementValue = $partnerExpenses->sum('amount_cents') / 100;
                    @endphp

                    <div class="fin-partner" data-partner-row data-share-bps="{{ $partner->share_bps }}">
                        <div class="fin-partner__head">
                            <div>
                                <div class="fin-partner__name">{{ $partner->name }}</div>
                                <div class="fin-mini">Participação: {{ $partner->shareLabel() }}</div>
                            </div>
                            <div class="fin-partner__total">
                                Total: <strong data-partner-total>R$ {{ number_format($profitValue + $reimbursementValue, 2, ',', '.') }}</strong>
                            </div>
                        </div>

                        <div class="sales-form" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                            <label>
                                Lucro (R$)
                                <input type="number" step="0.01" min="0" name="distributions[{{ $partner->id }}][profit]" value="{{ number_format($profitValue, 2, '.', '') }}" data-profit-input>
                            </label>
                            <label>
                                Reembolso (R$)
                                <input type="text" value="{{ number_format($reimbursementValue, 2, ',', '.') }}" data-reimbursement-display readonly>
                            </label>
                        </div>

                        <div style="margin-top:12px;">
                            <div class="fin-mini" style="margin-bottom:4px;">Despesas pagas por {{ $partner->name }} a reembolsar</div>
                            @if ($partnerExpenses->isEmpty())
                                <p class="fin-mini">Nenhuma despesa pendente de reembolso.</p>
                            @else
                                @foreach ($partnerExpenses as $expense)
                                    <div class="fin-expense-pick">
                                        <label>
                                            <input type="checkbox" name="distributions[{{ $partner->id }}][expense_ids][]" value="{{ $expense->id }}" checked data-expense-checkbox data-amount="{{ $expense->amount_cents }}">
                                            <span>
                                                {{ $expense->description }}
                                                <span class="fin-mini">· {{ $expense->paid_at?->format('d/m/Y') ?? $expense->due_date?->format('d/m/Y') }}</span>
                                            </span>
                                        </label>
                                        <span><x-money :cents="$expense->amount_cents" /></span>
                                    </div>
                                @endforeach
                            @endif
                        </div>

                        @if ($reimbursementRow)
                            <p class="fin-mini" style="margin-top:8px;">Reembolso registrado em {{ $reimbursementRow->paid_at?->format('d/m/Y') ?? '—' }}.</p>
                        @endif
                    </div>
                @endforeach

                <div class="fin-actions">
                    <button type="submit" name="action" value="auto" class="btn btn--ghost"
                            onclick="return confirm('Distribuir o lucro restante pela participação de cada sócio?')">
                        <x-icon name="rotate" /> Distribuir pela participação
                    </button>
                    <button type="submit" name="action" value="manual" class="btn">Salvar distribuição</button>
                </div>
                <p class="fin-mini" style="margin-top:8px;">
                    <strong>Distribuir</strong> calcula (lucro − reserva) pela participação de cada sócio.
                    <strong>Salvar</strong> mantém os valores que você ajustou à mão.
                </p>
            </form>

            @if ($distributions->isNotEmpty())
                <h2 style="margin:24px 0 10px; font-size:1rem;">Histórico do mês</h2>
                <table class="sales-table">
                    <thead><tr><th>Sócio</th><th>Tipo</th><th>Pago em</th><th>Valor</th></tr></thead>
                    <tbody>
                        @foreach ($distributions->sortBy('partner.name') as $distribution)
                            <tr>
                                <td>{{ $distribution->partner?->name ?? '—' }}</td>
                                <td>{{ $distribution->kindLabel() }}</td>
                                <td>{{ $distribution->paid_at?->format('d/m/Y') ?? '—' }}</td>
                                <td><x-money :cents="$distribution->amount_cents" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endif
    </div>
</div>

<script>
    (function () {
        const tabs = document.querySelectorAll('[data-fin-tab]');
        const panels = document.querySelectorAll('[data-fin-panel]');

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                tabs.forEach((t) => t.classList.remove('is-active'));
                panels.forEach((p) => p.classList.remove('is-active'));
                tab.classList.add('is-active');
                document.querySelector('[data-fin-panel="' + tab.dataset.finTab + '"]')?.classList.add('is-active');
            });
        });

        function money(cents) {
            return 'R$ ' + (cents / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function refresh(row) {
            const input = row.querySelector('[data-profit-input]');
            const total = row.querySelector('[data-partner-total]');
            const reimbursement = row.querySelector('[data-reimbursement-display]');
            let cents = Math.round((parseFloat(input?.value || '0') || 0) * 100);
            let reimbursementCents = 0;

            row.querySelectorAll('[data-expense-checkbox]').forEach((checkbox) => {
                if (checkbox.checked) {
                    reimbursementCents += parseInt(checkbox.dataset.amount || '0', 10);
                }
            });

            if (reimbursement) reimbursement.value = (reimbursementCents / 100).toFixed(2).replace('.', ',');
            if (total) total.textContent = money(cents + reimbursementCents);
        }

        document.querySelectorAll('[data-partner-row]').forEach((row) => {
            row.querySelector('[data-profit-input]')?.addEventListener('input', () => refresh(row));
            row.querySelectorAll('[data-expense-checkbox]').forEach((checkbox) => {
                checkbox.addEventListener('change', () => refresh(row));
            });
            refresh(row);
        });

        const reserveInput = document.querySelector('[data-reserve-input]');
        const profitCents = {{ (int) $profit }};

        reserveInput?.addEventListener('input', () => {
            const reserveCents = Math.round((parseFloat(reserveInput.value || '0') || 0) * 100);
            const remainder = Math.max(0, profitCents - reserveCents);

            document.querySelectorAll('[data-partner-row]').forEach((row) => {
                const bps = parseFloat(row.dataset.shareBps || '0') || 0;
                const input = row.querySelector('[data-profit-input]');

                if (input) {
                    input.value = (Math.round(remainder * bps / 10000) / 100).toFixed(2);
                }

                refresh(row);
            });
        });
    })();
</script>
@endsection
