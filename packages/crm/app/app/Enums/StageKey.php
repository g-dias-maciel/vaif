<?php

namespace App\Enums;

/**
 * The internal sales pipeline stages. The `prospect_stages` table owns the
 * display labels/order; this enum centralizes the *behavior* (which stage is
 * won/lost/open) so code stops comparing raw strings.
 */
enum StageKey: string
{
    case Novo = 'novo';
    case Qualificado = 'qualificado';
    case CallAgendada = 'call_agendada';
    case CallRealizada = 'call_realizada';
    case Proposta = 'proposta';
    case Ganho = 'ganho';
    case Perdido = 'perdido';
    case Nutricao = 'nutricao';

    public function isWon(): bool
    {
        return $this === self::Ganho;
    }

    public function isLost(): bool
    {
        return $this === self::Perdido;
    }

    public function isOpen(): bool
    {
        return ! $this->isWon() && ! $this->isLost();
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
