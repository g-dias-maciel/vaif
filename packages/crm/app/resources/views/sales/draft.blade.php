@extends('layouts.app')

@section('title', 'Sugestão de mensagem')

@section('content')
@include('sales.partials.styles')

<style>
    .draft-box { width: 100%; min-height: 150px; background: var(--bg); border: 1px solid var(--border); border-radius: 10px; color: var(--ink); padding: 14px; font-family: 'Montserrat', sans-serif; font-size: .92rem; line-height: 1.5; resize: vertical; }
    .draft-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px; align-items: center; }
    .draft-actions .btn[disabled] { opacity: .45; cursor: not-allowed; }
    .draft-note { border-radius: 10px; padding: 10px 14px; font-size: .84rem; margin-bottom: 14px; }
    .draft-note--ok { background: rgba(74, 222, 128, .08); border: 1px solid rgba(74, 222, 128, .35); color: #bbf7d0; }
    .draft-note--warn { background: rgba(212, 176, 76, .08); border: 1px solid rgba(212, 176, 76, .35); color: #fde68a; }
</style>

<div class="panel">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:16px;">
        <div>
            <h1 style="margin:0;">Sugestão de mensagem</h1>
            <p class="meta" style="margin-top:6px;">
                {{ $prospect->name }} · {{ $prospect->displayPhone() }}
                @if ($prospect->instagram) · &#64;{{ $prospect->instagram }} @endif
            </p>
        </div>
        <a href="{{ route('sales.prospects.show', $prospect) }}" class="btn btn--ghost">Voltar ao prospect</a>
    </div>

    @if ($chatStarted)
        <div class="draft-note draft-note--ok">Conversa já iniciada no WhatsApp — o envio direto está liberado.</div>
    @else
        <div class="draft-note draft-note--warn">
            <span>Nenhuma conversa registrada com este número. O envio direto fica bloqueado até verificar a conversa, para não arriscar bloqueio do número.</span>
            <form method="post" action="{{ route('sales.prospects.check-chat', $prospect) }}" style="display:inline; margin-left:8px;">
                @csrf
                <button type="submit" class="btn btn--small"><x-icon name="phone" /> Ver conversa</button>
            </form>
        </div>
    @endif

    <form method="post" action="{{ route('sales.prospects.draft.send', $prospect) }}">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        <input type="hidden" name="variant" value="{{ $variant }}">

        <textarea id="draft" name="message" class="draft-box">{{ old('message', $message) }}</textarea>

        <div class="draft-actions">
            <a class="btn btn--ghost btn--small"
               href="{{ route('sales.prospects.draft', ['prospect' => $prospect, 'kind' => $kind, 'variant' => $variant + 1]) }}">
                <x-icon name="rotate" /> Gerar outra
            </a>

            <button type="button" class="btn btn--ghost btn--small" onclick="copyDraft(this)">
                <x-icon name="copy" /> Copiar
            </button>

            @if ($chatStarted)
                <button type="submit" class="btn btn--small"
                        onclick="return confirm('Enviar esta mensagem agora pelo WhatsApp?')">
                    <x-icon name="send" /> Enviar pelo WhatsApp
                </button>
            @else
                <button type="button" class="btn btn--small" disabled
                        title="Só é possível enviar para números que já têm conversa no WhatsApp.">
                    <x-icon name="send" /> Enviar pelo WhatsApp
                </button>
            @endif

            @if ($prospect->whatsappUrl())
                <a class="btn btn--ghost btn--small" target="_blank" rel="noopener noreferrer"
                   href="{{ $prospect->whatsappUrl() }}?text={{ urlencode(old('message', $message)) }}">
                    <x-icon name="external" /> Abrir no WhatsApp
                </a>
            @endif
        </div>

        <p class="meta" style="margin-top:10px;">Revise a mensagem antes de enviar. O envio direto só é liberado para números com conversa iniciada.</p>
    </form>
</div>

<script>
    function copyDraft(btn) {
        const el = document.getElementById('draft');
        el.select();
        el.setSelectionRange(0, el.value.length);
        navigator.clipboard?.writeText(el.value).catch(() => document.execCommand('copy'));
        const original = btn.innerHTML;
        btn.textContent = 'Copiado ✓';
        setTimeout(() => { btn.innerHTML = original; }, 1500);
    }
</script>
@endsection
