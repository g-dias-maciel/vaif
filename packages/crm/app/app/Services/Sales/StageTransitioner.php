<?php

namespace App\Services\Sales;

use App\Enums\StageKey;
use App\Models\Prospect;
use App\Models\ProspectActivity;
use App\Models\ProspectStage;
use App\Models\User;

/**
 * Single source of truth for moving a Prospect between pipeline stages.
 *
 * The per-stage side effects (next action, booked call, last contact) and the
 * timeline entry live here — not duplicated across controllers, commands and
 * importers. Callers only decide *that* a move happens.
 */
class StageTransitioner
{
    /**
     * @return bool false when the prospect was already in the target stage
     */
    public function move(
        Prospect $prospect,
        StageKey $to,
        ?string $lostReason = null,
        ?string $note = null,
        ?User $actor = null,
    ): bool {
        $from = $prospect->stage_key;

        if ($from === $to) {
            return false;
        }

        $attributes = ['stage_key' => $to->value];

        if ($to === StageKey::Perdido) {
            $attributes['lost_reason'] = $lostReason;
            $attributes['next_action_at'] = null;
        } else {
            $attributes['lost_reason'] = null;
        }

        switch ($to) {
            case StageKey::Nutricao:
                $attributes['next_action_at'] = now()->addDays(30);
                break;

            case StageKey::Novo:
            case StageKey::Qualificado:
                $attributes['next_action_at'] = now()->addDay();
                break;

            case StageKey::CallAgendada:
                $attributes['next_action_at'] = now()->addDays(2);

                if ($prospect->booked_call_at === null) {
                    $attributes['booked_call_at'] = now();
                }
                break;

            case StageKey::CallRealizada:
                $attributes['next_action_at'] = now()->addDay();
                $attributes['last_contact_at'] = now();
                break;

            case StageKey::Proposta:
                $attributes['next_action_at'] = now()->addDays(2);
                break;
        }

        $prospect->update($attributes);

        $fromValue = $from?->value;
        $toValue = $to->value;

        $fromLabel = $fromValue !== null
            ? (ProspectStage::whereKey($fromValue)->value('label_pt') ?? $fromValue)
            : '—';
        $toLabel = ProspectStage::whereKey($toValue)->value('label_pt') ?? $toValue;

        $prospect->activities()->create([
            'user_id' => $actor?->id,
            'type' => ProspectActivity::TYPE_STAGE_CHANGE,
            'title' => 'Estágio: '.$fromLabel.' → '.$toLabel,
            'body' => $note,
            'metadata' => [
                'from' => $fromValue,
                'to' => $toValue,
                'lost_reason' => $lostReason,
            ],
            'completed_at' => now(),
        ]);

        return true;
    }
}
