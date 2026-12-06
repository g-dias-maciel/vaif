<?php

namespace App\Enums;

/**
 * Where a lead sits in the CRM: active pipeline, reactivation backlog, or
 * archived after conversion.
 */
enum ProspectStatus: string
{
    case Active = 'active';
    case Backlog = 'backlog';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Backlog => 'Backlog',
            self::Archived => 'Arquivado',
        };
    }

    /**
     * A UI tone token (used by the sales badge classes).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Active => 'ok',
            self::Backlog => 'pending',
            self::Archived => 'muted',
        };
    }
}
