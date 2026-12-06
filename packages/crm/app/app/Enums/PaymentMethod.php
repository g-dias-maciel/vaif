<?php

namespace App\Enums;

/**
 * How a receivable (invoice) or payable (expense) is settled.
 */
enum PaymentMethod: string
{
    case Pix = 'pix';
    case CreditCard = 'credit_card';
    case Boleto = 'boleto';
    case Transfer = 'transfer';
    case Cash = 'cash';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Pix => 'PIX',
            self::CreditCard => 'Cartão',
            self::Boleto => 'Boleto',
            self::Transfer => 'Transferência',
            self::Cash => 'Dinheiro',
            self::Other => 'Outro',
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
