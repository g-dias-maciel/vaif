@extends('layouts.app')

@section('title', $prospect->name.' — Financeiro')

@section('content')
@include('finance.partials.styles')

@php
    $backUrl = \App\Support\FinanceNavigation::backUrl(request('return_to'), route('finance.clients'));
    $initial = mb_substr($prospect->name, 0, 1);
@endphp

@include('finance.partials.nav', ['active' => 'contracts', 'navMonth' => now(), 'backUrl' => $backUrl])
@include('finance.partials.breadcrumbs', ['items' => [
    ['label' => 'Contratos', 'url' => route('finance.clients')],
    ['label' => $prospect->name, 'url' => null],
]])

<div class="panel">
    <div class="fin-client-hero">
        <div class="fin-client-identity">
            <div class="fin-client-avatar">{{ mb_strtoupper($initial) }}</div>
            <div>
                <h1 class="fin-client-name">
                    {{ $prospect->name }}
                    <span class="fin-pill fin-pill--{{ $prospect->statusTone() }}">{{ $prospect->statusLabel() }}</span>
                </h1>
                <div class="fin-client-meta">
                    @if ($prospect->artist)
                        <span>Artista: {{ $prospect->artist->name }}</span>
                        <span class="fin-avatar-dot"></span>
                    @endif
                    <span>{{ $prospect->displayPhone() }}</span>
                    @if ($prospect->instagram)
                        <span class="fin-avatar-dot"></span>
                        <span>&#64;{{ $prospect->instagram }}</span>
                    @endif
                    @if ($prospect->email)
                        <span class="fin-avatar-dot"></span>
                        <span>{{ $prospect->email }}</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="fin-actions-row">
            <a href="{{ route('sales.prospects.show', ['prospect' => $prospect, 'return_to' => url()->full()]) }}" class="btn btn--small btn--icon btn--icon-neutral" title="Abrir prospect" aria-label="Abrir prospect"><x-icon name="eye" /></a>
            @if ($currentContract)
                <a href="{{ route('finance.contracts.edit', ['contract' => $currentContract, 'return_to' => url()->full()]) }}" class="btn btn--small btn--icon btn--icon-neutral" title="Ver contrato" aria-label="Ver contrato"><x-icon name="eye" /></a>
            @else
                <a href="{{ route('finance.contracts.create', ['prospect' => $prospect, 'return_to' => url()->full()]) }}" class="btn btn--small">Vincular contrato</a>
            @endif

            @if ($activeContract && $activeContract->status === \App\Enums\ContractStatus::Active)
                <form method="post" action="{{ route('finance.contracts.finish', $activeContract) }}" onsubmit="return confirm('Encerrar este contrato? O cliente vai para Antigos clientes se não houver outro contrato ativo.');">
                    @csrf
                    <input type="hidden" name="return_to" value="{{ url()->full() }}">
                    <input type="hidden" name="outcome" value="ended">
                    <button type="submit" class="btn btn--ghost btn--small" style="color:#fca5a5;border-color:rgba(252,165,165,.45);">Encerrar contrato</button>
                </form>
            @endif
        </div>
    </div>

    <div class="fin-grid" style="margin-bottom:18px;">
        <div class="fin-card">
            <div class="label">Total recebido</div>
            <div class="value fin-tone-ok"><x-money :cents="$paymentsTotal" /></div>
            <div class="hint">
                {{ $paymentCount }} recebimento(s)
                @if ($paymentCount > 0)
                    · ticket médio <x-money :cents="$averageTicket" />
                @endif
            </div>
        </div>
        <div class="fin-card">
            <div class="label">Total cobrado</div>
            <div class="value"><x-money :cents="$invoicedTotal" /></div>
            <div class="hint">{{ $invoiceCount }} cobrança(s) emitida(s)</div>
        </div>
        <div class="fin-card">
            <div class="label">Em aberto</div>
            <div class="value fin-tone-pending"><x-money :cents="$openBalance" /></div>
            <div class="hint">{{ $openCount }} cobrança(s) em aberto</div>
        </div>
        <div class="fin-card">
            <div class="label">Atrasado</div>
            <div class="value {{ $overdueTotal > 0 ? 'fin-tone-danger' : 'fin-tone-ok' }}"><x-money :cents="$overdueTotal" /></div>
            <div class="hint">
                @if ($overdueCount > 0)
                    {{ $overdueCount }} cobrança(s)
                    @if ($oldestOverdue?->period_start)
                        · {{ $oldestOverdue->period_start->format('m/Y') }}
                    @endif
                @else
                    em dia
                @endif
            </div>
        </div>
        <div class="fin-card">
            <div class="label">MRR</div>
            <div class="value"><x-money :cents="$mrr" /></div>
            <div class="hint">
                @if ($activeContract)
                    {{ $activeContract->planLabel() }} · {{ $activeContract->billingModeLabel() }}
                @else
                    Sem contrato ativo
                @endif
            </div>
        </div>
        <div class="fin-card">
            <div class="label">Tempo conosco</div>
            <div class="value">{{ $tenureLabel }}</div>
            <div class="hint">desde {{ $tenureStart?->format('d/m/Y') ?? '—' }}</div>
        </div>
    </div>

    <div class="fin-section">
        <div class="fin-section-head">
            <h2>Contrato atual</h2>
            @if ($currentContract)
                <span class="fin-pill fin-pill--{{ $currentContract->statusTone() }}">{{ $currentContract->statusLabel() }}</span>
            @endif
        </div>

        @if ($currentContract)
            <div class="fin-card fin-contract-card">
                <div class="fin-contract-grid">
                    <div class="fin-contract-item">
                        <div class="label">Plano</div>
                        <div class="value">{{ $currentContract->planLabel() }}</div>
                    </div>
                    <div class="fin-contract-item">
                        <div class="label">Valor mensal</div>
                        <div class="value"><x-money :cents="$currentContract->monthly_value_cents" /></div>
                    </div>
                    <div class="fin-contract-item">
                        <div class="label">Forma</div>
                        <div class="value">{{ $currentContract->paymentMethodLabel() }}</div>
                    </div>
                    <div class="fin-contract-item">
                        <div class="label">Dia de cobrança</div>
                        <div class="value">{{ $currentContract->billing_day ?: '—' }}</div>
                    </div>
                    <div class="fin-contract-item">
                        <div class="label">Início</div>
                        <div class="value">{{ $currentContract->start_date?->format('d/m/Y') ?? '—' }}</div>
                    </div>
                    <div class="fin-contract-item">
                        <div class="label">Fim</div>
                        <div class="value">{{ $currentContract->end_date?->format('d/m/Y') ?? '—' }}</div>
                    </div>
                    <div class="fin-contract-item">
                        <div class="label">Próxima cobrança</div>
                        <div class="value">{{ $currentContract->nextBillingDate()?->format('d/m/Y') ?? '—' }}</div>
                    </div>
                    <div class="fin-contract-item">
                        <div class="label">Valor total</div>
                        <div class="value"><x-money :cents="$currentContract->total_value_cents" /></div>
                    </div>
                </div>
            </div>
        @else
            <p class="sales-empty">Nenhum contrato vinculado. Use <strong>Vincular contrato</strong> para começar a cobrar.</p>
        @endif
    </div>

    @if ($overdueCount > 0)
        <div class="fin-alert-card">
            <span><strong>{{ $overdueCount }} cobrança(s) atrasada(s)</strong> — <x-money :cents="$overdueTotal" />.</span>
            <form method="post" action="{{ route('finance.clients.remind', $prospect) }}">
                @csrf
                <input type="hidden" name="return_to" value="{{ url()->full() }}">
                <button type="submit" class="btn btn--ghost btn--small" onclick="return confirm('Enviar cobrança de atraso para este cliente?');">Cobrar atraso</button>
            </form>
        </div>
    @endif

    <div class="fin-section">
        <div class="fin-section-head">
            <h2>Cobranças</h2>
            <div class="fin-stats-inline">
                <span><strong>{{ $invoiceCount }}</strong> emitidas</span>
                <span><strong><x-money :cents="$paidTotal" /></strong> recebido</span>
                <span><strong><x-money :cents="$openBalance" /></strong> em aberto</span>
            </div>
        </div>

        @if ($invoices->isEmpty())
            <p class="sales-empty">Nenhuma cobrança para este cliente.</p>
        @else
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>Cobrança</th>
                        <th>Período</th>
                        <th>Vencimento</th>
                        <th>Status</th>
                        <th>Valor</th>
                        <th>Pago</th>
                        <th>Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td>
                                <a href="{{ route('finance.invoices.show', ['invoice' => $invoice, 'return_to' => url()->full()]) }}">
                                    <strong>{{ $invoice->number }}</strong>
                                </a>
                            </td>
                            <td>{{ $invoice->period_start?->format('m/Y') ?? '—' }}</td>
                            <td>{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td>
                            <td><span class="fin-badge fin-badge--{{ $invoice->statusTone() }}">{{ $invoice->statusLabel() }}</span></td>
                            <td><x-money :cents="$invoice->amount_cents" /></td>
                            <td><x-money :cents="$invoice->paid_cents" /></td>
                            <td class="{{ $invoice->balanceCents() > 0 ? 'fin-tone-pending' : '' }}">
                                <x-money :cents="$invoice->balanceCents()" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4"><strong>Total</strong></td>
                        <td><strong><x-money :cents="$invoicedTotal" /></strong></td>
                        <td><strong><x-money :cents="$paidTotal" /></strong></td>
                        <td><strong><x-money :cents="$openBalance" /></strong></td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </div>

    <div class="fin-section">
        <div class="fin-section-head">
            <h2>Recebimentos</h2>
            <span class="meta">Histórico completo de pagamentos</span>
        </div>

        @if ($payments->isEmpty())
            <p class="sales-empty">Nenhum recebimento para este cliente.</p>
        @else
            <table class="sales-table">
                <thead>
                    <tr><th>Data</th><th>Método</th><th>Referência</th><th>Cobrança</th><th>Valor</th></tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $payment->methodLabel() }}</td>
                            <td>{{ $payment->external_ref ?: ($payment->reference ?: '—') }}</td>
                            <td>
                                @if ($payment->invoice)
                                    <a href="{{ route('finance.invoices.show', ['invoice' => $payment->invoice, 'return_to' => url()->full()]) }}">{{ $payment->invoice->number }}</a>
                                @else
                                    <span class="fin-note">Sem cobrança</span>
                                @endif
                            </td>
                            <td><x-money :cents="$payment->amount_cents" /></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td colspan="4"><strong>Total recebido</strong></td><td><strong><x-money :cents="$paymentsTotal" /></strong></td></tr>
                </tfoot>
            </table>
        @endif
    </div>

    <div class="fin-section">
        <div class="fin-section-head">
            <h2>Últimos 12 meses</h2>
            <span class="meta">Cobrado e recebido por mês</span>
        </div>
        <table class="sales-table fin-summary-table">
            <thead><tr><th>Mês</th><th>Cobrado</th><th>Recebido</th><th>Saldo</th></tr></thead>
            <tbody>
                @foreach ($months as $row)
                    @php($hasData = $row['invoiced'] > 0 || $row['received'] > 0 || $row['balance'] > 0)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>@if ($hasData && $row['invoiced'] > 0)<x-money :cents="$row['invoiced']" />@else—@endif</td>
                        <td>@if ($hasData && $row['received'] > 0)<x-money :cents="$row['received']" />@else—@endif</td>
                        <td class="{{ $row['balance'] > 0 ? 'fin-tone-danger' : '' }}">@if ($hasData && $row['balance'] > 0)<x-money :cents="$row['balance']" />@else—@endif</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong><x-money :cents="$months->sum('invoiced')" /></strong></td>
                    <td><strong><x-money :cents="$months->sum('received')" /></strong></td>
                    <td><strong><x-money :cents="$months->sum('balance')" /></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
