<?php

namespace App\Enums;

/**
 * The commercial plans VAIF sells.
 */
enum ContractPlan: string
{
    case Mensal = 'mensal';
    case Monthly2k = 'monthly_2k';
    case Semestral = 'semestral';
    case TwelveMonths = 'twelve_months';
    case FullService = 'full_service';
    case MembersArea = 'members_area';

    public function label(): string
    {
        return match ($this) {
            self::Mensal => 'Mensal',
            self::Monthly2k => 'Mensal 2K',
            self::Semestral => 'Semestral',
            self::TwelveMonths => '12 meses',
            self::FullService => 'Full service',
            self::MembersArea => 'Área de membros (697)',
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
