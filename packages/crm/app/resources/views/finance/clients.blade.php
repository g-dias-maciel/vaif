@extends('layouts.app')

@section('title', 'Clientes e contratos')

@section('content')
@include('finance.partials.styles')
@include('finance.partials.nav', ['active' => 'contracts'])
@include('finance.partials.breadcrumbs', ['items' => [['label' => 'Contratos', 'url' => null]]])

@php($isFormer = ($view ?? 'active') === 'former')

<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:14px;">
        <div>
            <h1 style="margin:0;">{{ $isFormer ? 'Antigos clientes' : 'Clientes e contratos' }}</h1>
            <p class="meta" style="margin-top:6px;">
                @if ($isFormer)
                    {{ $prospects->total() }} antigo(s) — contratos encerrados ou churn.
                @else
                    {{ $prospects->total() }} cliente(s) ativo(s). MRR vinculado: <x-money :cents="$mrr" />.
                @endif
            </p>
        </div>
    </div>

    <div class="fin-actions" style="margin-bottom:14px;">
        <a href="{{ route('finance.clients') }}" class="btn btn--small {{ $isFormer ? 'btn--ghost' : '' }}">Clientes ativos</a>
        <a href="{{ route('finance.clients', ['view' => 'former']) }}" class="btn btn--small {{ $isFormer ? '' : 'btn--ghost' }}">Antigos clientes ({{ $formerCount }})</a>
    </div>

    @if (! $isFormer && $withoutContract > 0)
        <div class="flash" style="background:#2a1f0a;border-color:#fbbf24;color:#fde68a;">
            <strong>{{ $withoutContract }}</strong> cliente(s) sem contrato. Use <em>Vincular contrato</em> para começar a cobrar.
        </div>
    @endif

    <form method="get" data-auto-filter action="{{ route('finance.clients') }}" class="sales-toolbar">
        @if ($isFormer)
            <input type="hidden" name="view" value="former">
        @endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar por nome, Instagram ou telefone">
        @if (! $isFormer)
            <select name="mode">
                <option value="">Todos os modos</option>
                <option value="pix" @selected(request('mode') === 'pix')>PIX</option>
                <option value="card" @selected(request('mode') === 'card')>Cartão</option>
            </select>
            <label class="sales-check">
                <input type="checkbox" name="without_contract" value="1" @checked(request()->boolean('without_contract'))>
                Só sem contrato
            </label>
        @endif
        <button type="submit" class="btn btn--small btn--icon btn--icon-neutral" title="Filtrar" aria-label="Filtrar"><x-icon name="filter" /></button>
        <a href="{{ $isFormer ? route('finance.clients', ['view' => 'former']) : route('finance.clients') }}" class="btn btn--small btn--icon btn--icon-neutral" title="Limpar" aria-label="Limpar"><x-icon name="x" /></a>
    </form>

    @if ($prospects->isEmpty())
        <p class="sales-empty">{{ $isFormer ? 'Nenhum antigo cliente registrado.' : 'Nenhum cliente ativo com esses filtros.' }}</p>
    @else
        <table class="sales-table">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Contato</th>
                    <th>Plano</th>
                    @if (! $isFormer)
                        <th>Modo</th>
                    @endif
                    <th>Status</th>
                    <th>Mensal</th>
                    <th>{{ $isFormer ? 'Encerrado em' : 'Próxima' }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($prospects as $prospect)
                    @php($contract = $isFormer ? $prospect->contracts->first() : $prospect->activeContract)
                    <tr>
                        <td>
                            <a href="{{ route('finance.clients.show', ['prospect' => $prospect, 'return_to' => url()->full()]) }}"><strong>{{ $prospect->name }}</strong></a>
                            @if ($prospect->artist)
                                <div class="sales-sub">Artista: {{ $prospect->artist->name }} · {{ $prospect->artist->status }}</div>
                            @endif
                        </td>
                        <td>
                            {{ $prospect->displayPhone() }}
                            @if ($prospect->instagram)
                                <div class="sales-sub">&#64;{{ $prospect->instagram }}</div>
                            @endif
                        </td>
                        <td>{{ $contract?->planLabel() ?? '—' }}</td>
                        @if (! $isFormer)
                            <td>{{ $contract?->billingModeLabel() ?? '—' }}</td>
                        @endif
                        <td>
                            @if ($contract)
                                <span class="fin-badge fin-badge--{{ $contract->statusTone() }}">{{ $contract->statusLabel() }}</span>
                            @else
                                <span class="fin-badge fin-badge--pending">Sem contrato</span>
                            @endif
                        </td>
                        <td>
                            @if ($contract)
                                <x-money :cents="$contract->monthly_value_cents" />
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if ($isFormer)
                                {{ $contract?->end_date?->format('d/m/Y') ?? '—' }}
                            @elseif ($contract?->nextBillingDate())
                                {{ $contract->nextBillingDate()->format('d/m/Y') }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <div class="fin-actions" style="align-items:center;">
                                @if ($contract)
                                    @if (! $isFormer)
                                        @if ($contract->isPix())
                                            <a href="{{ route('finance.invoices.create', ['contract' => $contract->id, 'return_to' => url()->full()]) }}" class="btn btn--small">Cobrança</a>
                                        @else
                                            <a href="{{ route('finance.payments.index', ['contract' => $contract->id, 'return_to' => url()->full()]) }}" class="btn btn--small">Registrar cartão</a>
                                        @endif
                                    @endif
                                    <x-menu>
                                        <a class="menu__item" href="{{ route('finance.contracts.edit', ['contract' => $contract, 'return_to' => url()->full()]) }}"><x-icon name="edit" /> Editar</a>
                                        <a class="menu__item" href="{{ route('sales.prospects.show', $prospect) }}"><x-icon name="external" /> Prospect</a>
                                    </x-menu>
                                @else
                                    <a href="{{ route('finance.contracts.create', ['prospect' => $prospect, 'return_to' => url()->full()]) }}" class="btn btn--small">Vincular contrato</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-top:16px;">{{ $prospects->links() }}</div>
    @endif
</div>
@endsection
