@php($turns = $turns ?? [])
@php($artistName = $artistName ?? 'Artista')
@php($artist = $artist ?? null)

<div class="chat-thread" style="max-height:60vh; overflow-y:auto; padding-right:6px;">
    @forelse ($turns as $turn)
        <div style="margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid var(--border);">
            @foreach (($turn['clients'] ?? []) as $client)
                <div class="chat-bubble inbound">
                    <div class="chat-who">
                        {{ $client['sender'] ?? 'Cliente' }}
                        <span class="meta">· {{ $client['at']?->format('d/m H:i') }}</span>
                    </div>
                    <div class="chat-text">{{ $client['content'] ?? '' }}</div>
                </div>
            @endforeach

            @foreach (($turn['artists'] ?? []) as $artistMessage)
                <div class="chat-bubble outbound {{ ($artistMessage['is_artist'] ?? false) ? 'artist' : '' }}">
                    <div class="chat-who">
                        {{ $artistMessage['sender'] ?? $artistName }}
                        <span class="meta">· {{ $artistMessage['at']?->format('d/m H:i') }}</span>
                    </div>
                    <div class="chat-text">{{ $artistMessage['content'] ?? '' }}</div>
                </div>
            @endforeach

            @if (! empty($turn['media_note']))
                <div class="meta" style="margin:-2px 0 8px 0;">
                    Mídia enviada pelo artista (nota da equipe): {{ $turn['media_note'] }}
                </div>
            @endif

            @if ($turn['draft'])
                @php($draft = $turn['draft'])
                <div style="margin:10px 0; padding:11px 13px; border:1px dashed var(--gold, #D4B04C); border-radius:10px; background:rgba(212,176,76,.05);">
                    <div class="meta" style="text-transform:uppercase; letter-spacing:.5px;">
                        <strong style="color:var(--gold, #D4B04C);">
                            {{ ($draft['is_simulated'] ?? false) ? 'SDR responderia (simulação)' : 'SDR teria respondido' }}
                        </strong>
                        · {{ $draft['draft']->created_at?->format('d/m H:i') }}

                        @if (($draft['status'] ?? null) === 'pending')
                            <span class="tag tag-muted">aguardando o artista</span>
                        @elseif (($draft['status'] ?? null) === 'replied')
                            <span class="tag tag-muted">comparando</span>
                        @elseif (($draft['status'] ?? null) === 'compared')
                            <span class="tag {{ ($draft['acceptable'] ?? false) ? 'tag-success' : 'tag-muted' }}">
                                {{ ($draft['acceptable'] ?? false) ? 'aceitável' : 'revisar' }}
                            </span>
                        @elseif (($draft['status'] ?? null) === 'superseded')
                            <span class="tag tag-muted">substituída</span>
                        @elseif (($draft['status'] ?? null) === 'simulated')
                            <span class="tag tag-muted">simulação</span>
                        @endif
                    </div>

                    <div class="chat-text" style="margin-top:6px;">{{ $draft['draft']->draft_reply }}</div>

                    @if (($draft['media_only'] ?? false) && ! ($draft['is_simulated'] ?? false))
                        <div style="margin-top:8px; padding-top:8px; border-top:1px dashed var(--border);">
                            <div class="meta">
                                O artista respondeu só com mídia. Descreva o que ele enviou para este par entrar na comparação.
                            </div>

                            @if (($draft['media_note'] ?? '') !== '')
                                <div class="meta" style="margin-top:4px;">Nota atual: {{ $draft['media_note'] }}</div>
                            @endif

                            @if ($artist)
                                <form method="POST" action="{{ route('calibration.media-note', [$artist, $draft['draft']]) }}" style="display:flex; gap:8px; margin-top:6px;">
                                    @csrf
                                    <input type="text" name="note" maxlength="500" required
                                           value="{{ $draft['media_note'] ?? '' }}"
                                           placeholder="Ex.: mandou a tabela de preços, R$ 250 no quadril"
                                           style="flex:1;">
                                    <button type="submit" class="btn btn--ghost">Salvar</button>
                                </form>
                            @endif
                        </div>
                    @elseif (! empty($draft['media_note']))
                        <div class="meta" style="margin-top:6px;">Mídia do artista: {{ $draft['media_note'] }}</div>
                    @endif

                    @if (! empty($draft['rationale']))
                        <div class="meta" style="margin-top:6px;">
                            @if (($draft['verdict'] ?? null) === 'draft_better')
                                Rascunho melhor ·
                            @elseif (($draft['verdict'] ?? null) === 'artist_better')
                                Artista melhor ·
                            @elseif (($draft['verdict'] ?? null) === 'tie')
                                Equivalente ·
                            @endif
                            {{ $draft['rationale'] }}
                        </div>
                    @endif

                    @php($review = $draft['draft']->review)
                    @if ($artist)
                        <div style="margin-top:8px; padding-top:8px; border-top:1px dashed var(--border);">
                            @if ($review)
                                <div class="meta">
                                    <strong>Revisão da equipe:</strong>
                                    <span class="tag {{ $review->needsFix() ? 'tag-muted' : 'tag-success' }}">
                                        {{ $review->needsFix() ? 'deveria ser diferente' : 'boa resposta' }}
                                    </span>
                                    @if ($review->category)
                                        · {{ \App\Models\AgentDraftReview::CATEGORIES[$review->category] ?? $review->category }}
                                    @endif
                                    @if ($review->reviewer)
                                        · {{ $review->reviewer->name }}
                                    @endif
                                    @if ($review->updated_at)
                                        · {{ $review->updated_at->format('d/m H:i') }}
                                    @endif
                                    @if ($review->incorporated_at)
                                        · <span class="tag tag-success">incorporada</span>
                                    @endif
                                </div>

                                @if ($review->note)
                                    <div class="chat-text" style="margin-top:4px;">{{ $review->note }}</div>
                                @endif

                                @if ($review->corrected_reply)
                                    <div style="margin-top:6px; padding:8px 10px; border-left:3px solid var(--gold, #D4B04C); background:rgba(212,176,76,.08);">
                                        <div class="meta" style="text-transform:uppercase; letter-spacing:.4px;">Resposta correta sugerida</div>
                                        <div class="chat-text">{{ $review->corrected_reply }}</div>
                                    </div>
                                @endif
                            @endif

                            <details style="margin-top:6px;">
                                <summary class="meta" style="cursor:pointer;">
                                    {{ $review ? 'Editar revisão' : 'Revisar resposta' }}
                                </summary>

                                <form method="POST" action="{{ route('calibration.review', [$artist, $draft['draft']]) }}" style="margin-top:6px; display:grid; gap:6px;">
                                    @csrf
                                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                        <select name="verdict" style="min-width:180px;">
                                            <option value="good" {{ ($review?->verdict ?? '') === 'good' ? 'selected' : '' }}>Boa resposta</option>
                                            <option value="needs_fix" {{ ($review?->verdict ?? 'needs_fix') === 'needs_fix' ? 'selected' : '' }}>Deveria ser diferente</option>
                                        </select>
                                        <select name="category" style="min-width:160px;">
                                            <option value="">Categoria</option>
                                            @foreach (\App\Models\AgentDraftReview::CATEGORIES as $value => $label)
                                                <option value="{{ $value }}" {{ ($review?->category ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <textarea name="note" maxlength="2000" rows="2" placeholder="O que deveria ser diferente? (contexto, regra, tom...)">{{ $review?->note }}</textarea>
                                    <textarea name="corrected_reply" maxlength="2000" rows="2" placeholder="Resposta correta que a Beatriz deveria ter enviado (opcional)">{{ $review?->corrected_reply }}</textarea>
                                    <label class="meta" style="display:flex; gap:6px; align-items:center;">
                                        <input type="checkbox" name="incorporated" value="1" @checked($review?->incorporated_at)>
                                        Incorporada na calibração
                                    </label>
                                    <div style="display:flex; gap:8px; align-items:center;">
                                        <button type="submit" class="btn btn--ghost">Salvar revisão</button>
                                        @if ($review)
                                            <span class="meta">A revisão é única por sugestão; salvar substitui a anterior.</span>
                                        @endif
                                    </div>
                                </form>

                                @if ($review)
                                    <form method="POST" action="{{ route('calibration.review.destroy', [$artist, $draft['draft']]) }}" style="margin-top:4px;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--ghost" data-confirm="Remover esta revisão?" data-confirm-danger="1">Remover revisão</button>
                                    </form>
                                @endif
                            </details>
                        </div>
                    @endif
                </div>

                @if (! empty($turn['alternates']))
                    <details style="margin:-2px 0 10px 0;">
                        <summary class="meta" style="cursor:pointer;">
                            Outras tentativas do SDR ({{ count($turn['alternates']) }})
                        </summary>

                        <div style="margin-top:6px;">
                            @foreach (array_slice($turn['alternates'], 0, 8) as $alternate)
                                <div style="padding:7px 0; border-top:1px solid var(--border);">
                                    <div class="meta">
                                        {{ $alternate['draft']->created_at?->format('d/m H:i') }}
                                        · {{ $alternate['status'] }}
                                    </div>
                                    <div class="chat-text" style="opacity:.8;">
                                        {{ \Illuminate\Support\Str::limit($alternate['draft']->draft_reply, 240) }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
            @elseif (! empty($turn['clients']) || ! empty($turn['artists']))
                <div class="meta" style="margin:8px 0;">
                    Sem sugestão do SDR registrada para este turno.
                </div>
            @endif
        </div>
    @empty
        <p class="meta">Nenhuma mensagem nesta conversa.</p>
    @endforelse
</div>
