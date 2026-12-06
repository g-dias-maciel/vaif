<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money received. `invoice_id` is null for card charges (Mercado Pago
 * recurring) and for any revenue that has no cobrança.
 */
class BillingPayment extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'billing_payments';

    protected $fillable = [
        'id',
        'invoice_id',
        'contract_id',
        'prospect_id',
        'amount_cents',
        'method',
        'paid_at',
        'reference',
        'external_ref',
        'source',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'paid_at' => 'date',
        'method' => PaymentMethod::class,
        'source' => PaymentSource::class,
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(BillingInvoice::class, 'invoice_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(ProspectContract::class, 'contract_id');
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class, 'prospect_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeCard(Builder $query): Builder
    {
        return $query->where('method', PaymentMethod::CreditCard->value);
    }

    public function scopeReceivedBetween(Builder $query, $from, $to): Builder
    {
        return $query->whereBetween('paid_at', [$from, $to]);
    }

    public function methodLabel(): string
    {
        return $this->method?->label() ?? 'Outro';
    }

    public function sourceLabel(): string
    {
        return $this->source?->label() ?? 'Manual';
    }
}
