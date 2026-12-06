@extends('layouts.app')

@section('title', $contract->exists ? 'Editar contrato' : 'Vincular contrato')

@section('content')
@include('finance.partials.styles')
@php
    $editing = $contract->exists;
    $backUrl = \App\Support\FinanceNavigation::backUrl(request('return_to'), route('finance.clients'));
@endphp
@include('finance.partials.nav', ['active' => 'contracts', 'navMonth' => now(), 'backUrl' => $backUrl])
@include('finance.partials.breadcrumbs', ['items' => [
    ['label' => 'Contratos', 'url' => route('finance.clients')],
    ['label' => $prospect->name, 'url' => null],
    ['label' => $editing ? 'Editar contrato' : 'Vincular contrato', 'url' => null],
]])

@php
    $monthly = old('monthly_value', $contract->monthly_value_cents !== null && $contract->monthly_value_cents > 0
        ? number_format($contract->monthly_value_cents / 100, 2, '.', '')
        : '');
    $total = old('total_value', $contract->total_value_cents !== null && $contract->total_value_cents > 0
        ? number_format($contract->total_value_cents / 100, 2, '.', '')
        : '');
@endphp

<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:18px;">
        <div>
            <h1 style="margin:0;">{{ $editing ? 'Editar contrato' : 'Vincular contrato' }}</h1>
            <p class="meta" style="margin-top:6px;">
                {{ $prospect->name }} · {{ $prospect->displayPhone() }}
                @if ($prospect->artist)
                    · Artista {{ $prospect->artist->name }}
                @endif
            </p>
        </div>
        <div class="fin-actions">
            <a href="{{ $backUrl }}" class="btn btn--small btn--icon btn--icon-neutral" title="Voltar" aria-label="Voltar"><x-icon name="arrow-left" /></a>
            @if ($editing && $contract->prospect)
                <a href="{{ route('sales.prospects.show', $prospect) }}" class="btn btn--small btn--icon btn--icon-neutral" title="Prospect" aria-label="Prospect"><x-icon name="external" /></a>
            @endif
            @if ($editing && $contract->isPix() && $contract->status === \App\Enums\ContractStatus::Active)
                <form method="post" action="{{ route('finance.contracts.generate-invoice', $contract) }}" onsubmit="return confirm('Gerar a próxima cobrança agora?');">
                    @csrf
                    <input type="hidden" name="return_to" value="{{ url()->full() }}">
                    <button type="submit" class="btn btn--small">Gerar cobrança</button>
                </form>
            @endif
            @if ($editing && $contract->status === \App\Enums\ContractStatus::Active)
                <form method="post" action="{{ route('finance.contracts.finish', $contract) }}" onsubmit="return confirm('Encerrar este contrato? O cliente vai para Antigos clientes se não houver outro contrato ativo.');">
                    @csrf
                    <input type="hidden" name="return_to" value="{{ url()->full() }}">
                    <input type="hidden" name="outcome" value="ended">
                    <button type="submit" class="btn btn--ghost btn--small" style="color:#fca5a5;border-color:rgba(252,165,165,.45);">Encerrar contrato</button>
                </form>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="sales-errors">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ $editing ? route('finance.contracts.update', $contract) : route('finance.contracts.store', $prospect) }}" class="sales-form">
        @csrf
        <input type="hidden" name="return_to" value="{{ old('return_to', request('return_to')) }}">
        @if ($editing)
            @method('put')
            <input type="hidden" name="prospect_id" value="{{ $prospect->id }}">
        @endif

        <label>
            Plano
            <select name="plan" id="planSelect">
                @foreach ([
                    'mensal' => ['Mensal — R$ 3.250', '3250'],
                    'monthly_2k' => ['Mensal 2K — R$ 2.000', '2000'],
                    'semestral' => ['Semestral — R$ 1.800', '1800'],
                    'twelve_months' => ['12 meses — R$ 1.500', '1500'],
                    'full_service' => ['Full service — R$ 15.000', '15000'],
                    'members_area' => ['697 — Área de membros', '0'],
                ] as $value => [$label, $defaultMonthly])
                    <option value="{{ $value }}" data-monthly="{{ $defaultMonthly }}" @selected(old('plan', $contract->plan?->value) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label>
            Status
            <select name="status">
                @foreach (['draft' => 'Rascunho', 'active' => 'Ativo', 'ended' => 'Encerrado', 'churned' => 'Churn'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $contract->status?->value) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label>
            Valor mensal (R$)
            <input type="number" step="0.01" min="0" name="monthly_value" id="monthlyInput" value="{{ $monthly }}">
        </label>

        <label>
            Valor total (R$)
            <input type="number" step="0.01" min="0" name="total_value" value="{{ $total }}" placeholder="Calculado pelo plano se vazio">
        </label>

        <label>
            Início
            <input type="date" name="start_date" value="{{ old('start_date', $contract->start_date?->toDateString() ?? $today) }}">
        </label>

        <label>
            Fim (opcional)
            <input type="date" name="end_date" value="{{ old('end_date', $contract->end_date?->toDateString()) }}">
        </label>

        <label>
            Dia de vencimento
            <input type="number" min="1" max="31" name="billing_day" value="{{ old('billing_day', $contract->billing_day ?? 10) }}">
            <span class="fin-mini">O período começa no dia de início do contrato.</span>
        </label>

        <label>
            Assinado em
            <input type="date" name="signed_at" value="{{ old('signed_at', $contract->signed_at?->toDateString() ?? $today) }}">
        </label>

        <label>
            Modo de cobrança
            <select name="billing_mode">
                <option value="pix" @selected(old('billing_mode', $contract->billing_mode ?? 'pix') === 'pix')>PIX — gera cobrança</option>
                <option value="card" @selected(old('billing_mode', $contract->billing_mode ?? 'pix') === 'card')>Cartão — link de pagamento recorrente</option>
            </select>
        </label>

        <label>
            Forma de pagamento
            <select name="payment_method">
                @foreach (['pix' => 'PIX', 'credit_card' => 'Cartão de crédito', 'boleto' => 'Boleto', 'transfer' => 'Transferência', 'cash' => 'Dinheiro', 'other' => 'Outro'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('payment_method', $contract->payment_method ?? 'pix') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label>
            Próxima cobrança PIX
            <input type="date" name="next_invoice_at" value="{{ old('next_invoice_at', $contract->next_invoice_at?->toDateString()) }}">
            <span class="fin-mini">Ajustada para o dia de início do contrato.</span>
        </label>

        <label>
            Próxima cobrança no cartão
            <input type="date" name="next_charge_at" value="{{ old('next_charge_at', $contract->next_charge_at?->toDateString()) }}">
            <span class="fin-mini">Ajustada para o dia de início do contrato.</span>
        </label>

        <label class="full">
            Endereço de cobrança do cliente
            <textarea name="billing_address" placeholder="Usado na fatura">{{ old('billing_address', $prospect->billing_address) }}</textarea>
        </label>

        <label>
            CPF / CNPJ do cliente
            <input type="text" name="tax_id" value="{{ old('tax_id', $prospect->tax_id) }}" placeholder="Opcional">
        </label>

        <label class="full">
            Observações
            <textarea name="notes">{{ old('notes', $contract->notes) }}</textarea>
        </label>

        <div class="full">
            <p class="fin-note" style="margin-bottom:10px;">
                O contrato não cria login, convite ou tarefa de onboarding. Para o 697, o valor mensal é zerado e o total deve ser R$ 697.
                A cobrança PIX é gerada alguns dias antes do próximo período e entra na fila de aprovação; o cartão é registrado como pagamento.
                <strong>Para clientes já existentes, informe a próxima cobrança em aberto</strong> — assim o sistema não gera meses retroativos.
            </p>
            <button type="submit" class="btn">{{ $editing ? 'Salvar contrato' : 'Criar contrato' }}</button>
        </div>
    </form>
</div>

<script>
    (function () {
        var plan = document.getElementById('planSelect');
        var monthly = document.getElementById('monthlyInput');

        if (!plan || !monthly) return;

        plan.addEventListener('change', function () {
            var amount = plan.options[plan.selectedIndex]?.dataset?.monthly;

            if (amount && (!monthly.value || monthly.value === '0' || monthly.value === '0.00')) {
                monthly.value = amount;
            }
        });
    })();
</script>
@endsection
