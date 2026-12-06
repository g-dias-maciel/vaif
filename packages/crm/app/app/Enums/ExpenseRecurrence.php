<?php

namespace App\Enums;

/**
 * Whether a cost repeats every month.
 */
enum ExpenseRecurrence: string
{
    case OneOff = 'one_off';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::OneOff => 'Avulsa',
            self::Monthly => 'Mensal',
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
