@extends('layouts.app')

@section('title', 'Artistas')

@section('content')
<div class="panel">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
        <h1 style="margin:0;">Artistas</h1>
        <a href="{{ route('artists.create') }}" class="btn btn--icon btn--icon-neutral" title="Novo artista" aria-label="Novo artista"><x-icon name="plus" /></a>
    </div>
    <ul class="artist-list">
        @forelse ($artists as $a)
            <li>
                <a href="{{ route('artists.show', $a) }}">
                    <strong>{{ $a->displayName() }}</strong>
                    <span class="meta">{{ $a->leads_count }} lead(s)</span>
                    <span class="badge">{{ $a->status }}</span>
                </a>
                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                    <x-menu>
                        <a class="menu__item" href="{{ route('artists.select', $a) }}"><x-icon name="external" /> Abrir CRM</a>
                        <a class="menu__item" href="{{ route('artists.edit', $a) }}"><x-icon name="edit" /> Editar</a>
                        <form method="post" action="{{ route('artists.toggle', $a) }}">
                            @csrf
                            @if ($a->status === 'live' || $a->status === 'onboarding')
                                <button type="submit" class="menu__item"><x-icon name="bell-off" /> Pausar agente</button>
                            @elseif ($a->status === 'suspended')
                                <button type="submit" class="menu__item"><x-icon name="rotate" /> Reativar agente</button>
                            @endif
                        </form>
                    </x-menu>
                </div>
            </li>
        @empty
            <li class="empty">Nenhum artista cadastrado.</li>
        @endforelse
    </ul>
</div>
@endsection
