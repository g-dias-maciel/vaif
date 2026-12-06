<?php

namespace App\Services\Sales;

use App\Models\Prospect;
use Illuminate\Support\Carbon;

/**
 * Suggest-only outreach drafts for the sales cockpit.
 *
 * Deliberately deterministic: the manager reads/edits and sends the message
 * themselves. This is the safe default while the WhatsApp ban risk of
 * unsolicited outbound is unresolved; an AI generator can replace `suggest()`
 * later without changing callers.
 */
class OutreachDrafter
{
    public const REMINDER = 'reminder';

    public const NO_SHOW = 'no_show';

    public const RESCHEDULE = 'reschedule';

    public const REACTIVATION = 'reactivation';

    public const SECOND_CALL = 'second_call';

    public function suggest(Prospect $prospect, string $kind): string
    {
        return match ($kind) {
            self::REMINDER => $this->reminder($prospect),
            self::NO_SHOW => $this->noShow($prospect),
            self::RESCHEDULE => $this->reschedule($prospect),
            self::REACTIVATION => $this->reactivation($prospect),
            self::SECOND_CALL => $this->secondCall($prospect),
            default => $this->reactivation($prospect),
        };
    }

    private function reminder(Prospect $prospect): string
    {
        $when = $prospect->booked_call_at !== null
            ? 'de '.$prospect->booked_call_at->format('d/m').' às '.$prospect->booked_call_at->format('H:i')
            : 'que marcamos';

        return "Oi, {$prospect->firstName()}! Tudo bem? Passando pra confirmar nossa conversa {$when}. "
            .'Consegue comparecer? Se precisar, eu remarco sem problema.';
    }

    private function noShow(Prospect $prospect): string
    {
        return "Oi, {$prospect->firstName()}! Sentimos sua falta na nossa conversa. "
            .'Quer que eu abra um novo horário pra você? É rapidinho e eu ajusto na sua agenda.';
    }

    private function reschedule(Prospect $prospect): string
    {
        return "Oi, {$prospect->firstName()}! Sem problema remarcar. "
            .'Me diz qual período funciona melhor pra você que eu já ajusto a agenda.';
    }

    private function reactivation(Prospect $prospect): string
    {
        return "Oi, {$prospect->firstName()}! Faz um tempo que conversamos sobre o crescimento do seu estúdio. "
            .'Ainda faz sentido pra você dar esse passo? Posso te mostrar o que mudou desde então.';
    }

    private function secondCall(Prospect $prospect): string
    {
        return "Oi, {$prospect->firstName()}! Fiquei pensando na nossa conversa e separei um ponto "
            .'que acho que destrava o seu próximo passo. Posso te ligar rapidinho?';
    }
}
