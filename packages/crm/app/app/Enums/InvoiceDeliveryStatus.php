<?php

namespace App\Enums;

/**
 * Whether the invoice was delivered (WhatsApp/e-mail) to the client.
 */
enum InvoiceDeliveryStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Sent => 'Enviada',
            self::Failed => 'Falha no envio',
        };
    }
}
