@extends('layouts.app')

@section('title', 'Reativação de vendas')

@section('content')
@include('sales.partials.styles')

<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:12px;">
        <div>
            <h1 style="margin:0;">Reativação</h1>
            <p class="meta" style="margin-top:6px;">{{ $prospects->count() }} lead(s) no backlog para reativar — priorize por banda e por no-show.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('sales.dashboard') }}" class="btn btn--ghost">Cockpit</a>
            <a href="{{ route('sales.pipeline') }}" class="btn btn--ghost">Pipeline</a>
        </div>
    </div>

    <div class="flash" style="background:#0a1f2a;border-color:#60a5fa;color:#93c5fd;">
        No-shows e leads frios caem aqui. <strong>Reativar</strong> devolve o lead ao pipeline para uma nova tentativa.
    </div>

    <form method="get" data-auto-filter action="{{ route('sales.backlog') }}" class="sales-toolbar">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar por nome ou Instagram">

        <select name="band">
            <option value="">Todos os produtos</option>
            @foreach ($bands as $key => $label)
                <option value="{{ $key }}" @selected(request('band') === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="source">
            <option value="">Todas as fontes</option>
            @foreach ($sources as $source)
                <option value="{{ $source }}" @selected(request('source') === $source)>{{ $source }}</option>
            @endforeach
        </select>

        <select name="outcome">
            <option value="">Todos os resultados</option>
            @foreach ($outcomes as $key => $label)
                <option value="{{ $key }}" @selected(request('outcome') === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <label class="sales-check">
            <input type="checkbox" name="with_revenue" value="1" @checked(request()->boolean('with_revenue'))>
            Só com receita
        </label>

        <button type="submit" class="btn btn--small btn--icon btn--icon-neutral" title="Filtrar" aria-label="Filtrar"><x-icon name="filter" /></button>
        <a href="{{ route('sales.backlog') }}" class="btn btn--small btn--icon btn--icon-neutral" title="Limpar" aria-label="Limpar"><x-icon name="x" /></a>
    </form>

    @if ($prospects->isEmpty())
        <p class="sales-empty">Nenhum lead na reativação com esses filtros.</p>
    @else
        <table class="sales-table">
            <thead>
                <tr>
                    <th>Prospect</th>
                    <th>Produto indicado</th>
                    <th>Receita</th>
                    <th>Resultado</th>
                    <th>Último contato</th>
                    <th>Dono</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($prospects as $prospect)
                    <tr>
                        <td>
                            <a href="{{ route('sales.prospects.show', $prospect) }}"><strong>{{ $prospect->name }}</strong></a>
                            <div class="sales-sub">
                                {{ $prospect->displayPhone() }}
                                @if ($prospect->instagram)
                                    · &#64;{{ $prospect->instagram }}
                                @endif
                            </div>
                        </td>
                        <td>@include('sales.partials.band', ['prospect' => $prospect])</td>
                        <td>{{ $prospect->revenueLabel() }}</td>
                        <td>{{ $prospect->callOutcomeLabel() ?? '—' }}</td>
                        <td>{{ $prospect->last_contact_at?->format('d/m/Y') ?? 'sem contato' }}</td>
                        <td>{{ $prospect->owner?->name ?? '—' }}</td>
                        <td>
                            <x-menu>
                                <form method="post" action="{{ route('sales.backlog.promote', $prospect) }}">
                                    @csrf
                                    <button type="submit" class="menu__item"><x-icon name="rotate" /> Reativar</button>
                                </form>
                                <a class="menu__item" href="{{ route('sales.prospects.draft', ['prospect' => $prospect, 'kind' => 'reactivation']) }}"><x-icon name="message" /> Sugerir msg</a>
                            </x-menu>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
