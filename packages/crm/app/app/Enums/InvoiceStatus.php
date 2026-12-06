<?php

namespace App\Enums;

/**
 * Lifecycle of a PIX/manual cobrança.
 */
enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Aguardando aprovação',
            self::Sent => 'Enviada',
            self::Paid => 'Paga',
            self::Overdue => 'Atrasada',
            self::Cancelled => 'Cancelada',
        };
    }

    /**
     * Statuses that still represent money owed to us.
     *
     * @return array<int, self>
     */
    public static function open(): array
    {
        return [self::Draft, self::Sent, self::Overdue];
    }

    /**
     * @return array<int, string>
     */
    public static function openValues(): array
    {
        return array_map(fn (self $status): string => $status->value, self::open());
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
