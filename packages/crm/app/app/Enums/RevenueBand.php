<?php

namespace App\Enums;

/**
 * The artist revenue band used to route the offer. Labels live here so the
 * model and views stop duplicating the mapping.
 */
enum RevenueBand: string
{
    case FullService = 'full_service';
    case Retainer = 'retainer';
    case Entry = 'entry';
    case Nurture = 'nurture';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::FullService => 'Full service',
            self::Retainer => 'Retainer',
            self::Entry => '697',
            self::Nurture => 'Nutrição',
            self::Unknown => 'Sem dado',
        };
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
