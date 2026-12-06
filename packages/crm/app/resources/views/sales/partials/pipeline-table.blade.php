@if ($prospects->isEmpty())
    <p class="sales-empty">Nenhum lead encontrado com esses filtros.</p>
@else
    <table class="sales-table">
        <thead>
            <tr>
                <th>Prospect</th>
                <th>Produto indicado</th>
                <th>Receita</th>
                <th>Estágio</th>
                <th>Dono</th>
                <th>Próxima ação</th>
                <th>Atualizado</th>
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
                    <td>{{ $prospect->stage?->label_pt ?? '—' }}</td>
                    <td>
                        @include('sales.partials.assign', ['prospect' => $prospect])
                    </td>
                    <td>{{ $prospect->next_action_at?->format('d/m H:i') ?? '—' }}</td>
                    <td>{{ $prospect->updated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
