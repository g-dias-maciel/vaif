<?php

namespace App\Enums;

/**
 * Lifecycle of a cost (saída).
 */
enum ExpenseStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'A pagar',
            self::Paid => 'Paga',
            self::Cancelled => 'Cancelada',
        };
    }

    /**
     * A UI tone token (used by the fin-badge classes).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Paid => 'ok',
            self::Cancelled => 'muted',
            default => 'pending',
        };
    }
}
