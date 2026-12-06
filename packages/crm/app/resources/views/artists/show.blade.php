@extends('layouts.app')

@section('title', $artist->displayName())

@section('content')
<a href="{{ route('artists.index') }}" class="back">&larr; Voltar para artistas</a>
<h1 class="page-title">{{ $artist->displayName() }}</h1>

<div style="display:flex; gap:10px; flex-wrap:wrap; margin: -8px 0 24px; align-items:center;">
    <a href="{{ route('artists.select', $artist) }}" class="btn">Abrir CRM do artista</a>
    <x-menu>
        <a class="menu__item" href="{{ route('artists.edit', $artist) }}"><x-icon name="edit" /> Editar artista</a>
        <a class="menu__item" href="{{ route('artists.landing-page', $artist) }}"><x-icon name="external" /> Landing page</a>
        <a class="menu__item" href="{{ route('promotions.index', ['artist_id' => $artist->id]) }}"><x-icon name="promo" /> Promoções do artista</a>
        <a class="menu__item" href="{{ route('calibration.show', $artist) }}"><x-icon name="target" /> Calibração do agente</a>
        <form method="post" action="{{ route('artists.invite', $artist) }}">
            @csrf
            <button type="submit" class="menu__item"><x-icon name="send" /> Reenviar convite de senha</button>
        </form>
    </x-menu>
</div>

<h2 class="section-title">Agendamentos</h2>
@include('partials.bookings-list', ['bookings' => $bookings, 'readonly' => false])

<h2 class="section-title">Pipeline</h2>
@include('partials.project-board', ['projects' => $projects, 'pipeline' => $pipeline, 'readonly' => false])
@endsection
