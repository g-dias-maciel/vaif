<?php

namespace App\Enums;

/**
 * The cost bucket of an expense.
 */
enum ExpenseCategory: string
{
    case Ads = 'ads';
    case Software = 'software';
    case Payroll = 'payroll';
    case Contractors = 'contractors';
    case Taxes = 'taxes';
    case Office = 'office';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Ads => 'Anúncios',
            self::Software => 'Ferramentas',
            self::Payroll => 'Salários / pró-labore',
            self::Contractors => 'Freelancers',
            self::Taxes => 'Impostos',
            self::Office => 'Estrutura',
            self::Other => 'Outros',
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
