<?php

namespace App\Enums;

/**
 * Where a backlogged lead sits in the reactivation flow.
 */
enum ReactivationStatus: string
{
    case Queued = 'queued';
    case Contacted = 'contacted';
    case Reactivated = 'reactivated';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Na fila',
            self::Contacted => 'Contatado',
            self::Reactivated => 'Reativado',
        };
    }
}
