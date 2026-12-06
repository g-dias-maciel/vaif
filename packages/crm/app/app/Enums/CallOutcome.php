<?php

namespace App\Enums;

/**
 * The outcome recorded for a booked sales call.
 */
enum CallOutcome: string
{
    case Scheduled = 'scheduled';
    case Attended = 'attended';
    case NoShow = 'no_show';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::Attended => 'Compareceu',
            self::NoShow => 'Não compareceu',
            self::Rescheduled => 'Reagendou',
            self::Cancelled => 'Cancelou',
        };
    }
}
