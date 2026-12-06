@extends('layouts.app')

@section('title', 'Sugestão de mensagem')

@section('content')
@include('sales.partials.styles')

<style>
    .draft-box { width: 100%; min-height: 150px; background: var(--bg); border: 1px solid var(--border); border-radius: 10px; color: var(--ink); padding: 14px; font-family: 'Montserrat', sans-serif; font-size: .92rem; line-height: 1.5; resize: vertical; }
    .draft-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px; align-items: center; }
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
        <div class="draft-note draft-note--ok">Conversa já iniciada no WhatsApp — você pode enviar do seu número com segurança.</div>
    @else
        <div class="draft-note draft-note--warn">
            Nenhuma conversa registrada com este número. Abra o contato manualmente (ou use "Ver conversa") antes de enviar, para não arriscar bloqueio do número.
        </div>
    @endif

    <textarea id="draft" class="draft-box" readonly>{{ $message }}</textarea>

    <div class="draft-actions">
        <button type="button" class="btn btn--small" onclick="copyDraft(this)">Copiar mensagem</button>
        @if ($prospect->whatsappUrl())
            <a class="btn btn--ghost btn--small" target="_blank" rel="noopener noreferrer"
               href="{{ $prospect->whatsappUrl() }}?text={{ urlencode($message) }}">Abrir no WhatsApp</a>
        @endif
        <span class="meta">A sugestão não é enviada automaticamente.</span>
    </div>
</div>

<script>
    function copyDraft(btn) {
        const el = document.getElementById('draft');
        el.select();
        el.setSelectionRange(0, el.value.length);
        navigator.clipboard?.writeText(el.value).catch(() => document.execCommand('copy'));
        const original = btn.textContent;
        btn.textContent = 'Copiado ✓';
        setTimeout(() => { btn.textContent = original; }, 1500);
    }
</script>
@endsection
