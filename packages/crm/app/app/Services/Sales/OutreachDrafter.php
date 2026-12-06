<?php

namespace App\Services\Sales;

use App\Models\Prospect;

/**
 * Suggest-only outreach drafts for the sales cockpit.
 *
 * Deliberately deterministic: the manager reviews/edits and sends. Each kind
 * has a few phrasings so "gerar outra" can rotate the suggestion without an
 * LLM call (and without inventing prices or promises).
 */
class OutreachDrafter
{
    public const REMINDER = 'reminder';

    public const NO_SHOW = 'no_show';

    public const RESCHEDULE = 'reschedule';

    public const REACTIVATION = 'reactivation';

    public const SECOND_CALL = 'second_call';

    public const KINDS = [
        self::REMINDER,
        self::NO_SHOW,
        self::RESCHEDULE,
        self::REACTIVATION,
        self::SECOND_CALL,
    ];

    public function suggest(Prospect $prospect, string $kind, int $variant = 0): string
    {
        $messages = match ($kind) {
            self::REMINDER => $this->reminders($prospect),
            self::NO_SHOW => $this->noShows($prospect),
            self::RESCHEDULE => $this->reschedules($prospect),
            self::SECOND_CALL => $this->secondCalls($prospect),
            default => $this->reactivations($prospect),
        };

        return $messages[abs($variant) % count($messages)];
    }

    /**
     * @return array<int, string>
     */
    private function reminders(Prospect $prospect): array
    {
        $first = $prospect->firstName();
        $when = $prospect->booked_call_at !== null
            ? 'de '.$prospect->booked_call_at->format('d/m').' às '.$prospect->booked_call_at->format('H:i')
            : 'que marcamos';

        return [
            "Oi, {$first}! Tudo bem? Passando pra confirmar nossa conversa {$when}. "
                .'Consegue comparecer? Se precisar, eu remarco sem problema.',
            "Oi, {$first}! Só confirmando nossa conversa {$when}. Está tudo certo pra você? "
                .'Se precisar remarcar, é só me avisar.',
            "Oi, {$first}! Passando pra lembrar da nossa conversa {$when}. "
                .'Me confirma se consegue participar? Qualquer coisa eu ajusto o horário.',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function noShows(Prospect $prospect): array
    {
        $first = $prospect->firstName();

        return [
            "Oi, {$first}! Sentimos sua falta na nossa conversa. "
                .'Quer que eu abra um novo horário pra você? É rapidinho e eu ajusto na sua agenda.',
            "Oi, {$first}! Não consegui te encontrar no horário que marcamos. "
                .'Quer que eu veja outro horário pra gente conversar?',
            "Oi, {$first}! Vi que não deu pra gente conversar no horário marcado. "
                .'Sem problema — me diz se prefere remarcar pra outro dia.',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function reschedules(Prospect $prospect): array
    {
        $first = $prospect->firstName();

        return [
            "Oi, {$first}! Sem problema remarcar. "
                .'Me diz qual período funciona melhor pra você que eu já ajusto a agenda.',
            "Oi, {$first}! Claro, vamos remarcar. Qual dia e período fica melhor pra você?",
            "Oi, {$first}! Tranquilo, a gente remarca. Me passa dois ou três horários que funcionem pra você "
                .'que eu vejo o que tenho livre.',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function reactivations(Prospect $prospect): array
    {
        $first = $prospect->firstName();

        return [
            "Oi, {$first}! Faz um tempo que conversamos sobre o crescimento do seu estúdio. "
                .'Ainda faz sentido pra você dar esse passo? Posso te mostrar o que mudou desde então.',
            "Oi, {$first}! Tudo bem? Lembrei da nossa conversa sobre o seu estúdio e quis te chamar. "
                .'Ainda está pensando em crescer esse ano? Posso te atualizar sobre o que mudou por aqui.',
            "Oi, {$first}! Passando pra saber como estão as coisas. Desde a nossa última conversa muita coisa "
                .'evoluiu no que a gente faz pra estúdios como o seu. Quer que eu te mostre?',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function secondCalls(Prospect $prospect): array
    {
        $first = $prospect->firstName();

        return [
            "Oi, {$first}! Fiquei pensando na nossa conversa e separei um ponto que acho que destrava "
                .'o seu próximo passo. Posso te ligar rapidinho?',
            "Oi, {$first}! Depois da nossa conversa, organizei uma ideia que pode fazer sentido pro seu momento. "
                .'Tem 10 minutos pra eu te contar?',
            "Oi, {$first}! Voltei a pensar no que você me contou e acho que encontrei um caminho interessante. "
                .'Podemos falar rapidinho essa semana?',
        ];
    }
}
