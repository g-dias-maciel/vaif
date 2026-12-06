@props(['label' => 'Mais ações'])

<div class="menu" data-menu>
    <button type="button" class="btn btn--icon btn--icon-neutral" data-menu-trigger
            aria-haspopup="true" aria-expanded="false" aria-label="{{ $label }}" title="{{ $label }}">
        <x-icon name="more" />
    </button>
    <div class="menu__panel" data-menu-panel hidden>
        {{ $slot }}
    </div>
</div>
