<?php

namespace App\Enums;

/**
 * Where a received payment was recorded from.
 */
enum PaymentSource: string
{
    case Manual = 'manual';
    case MercadoPago = 'mercado_pago';
    case N8n = 'n8n';
    case Notion = 'notion';

    public function label(): string
    {
        return match ($this) {
            self::MercadoPago => 'Mercado Pago',
            self::N8n => 'n8n',
            self::Notion => 'Notion',
            self::Manual => 'Manual',
        };
    }
}
