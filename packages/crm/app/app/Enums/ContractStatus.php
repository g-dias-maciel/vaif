<?php

namespace App\Enums;

/**
 * Lifecycle of a commercial contract.
 */
enum ContractStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Ended = 'ended';
    case Churned = 'churned';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Active => 'Ativo',
            self::Ended => 'Encerrado',
            self::Churned => 'Churn',
        };
    }

    /**
     * A UI tone token (used by the fin-badge classes).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Active => 'ok',
            self::Draft => 'pending',
            self::Churned => 'danger',
            default => 'muted',
        };
    }
}
