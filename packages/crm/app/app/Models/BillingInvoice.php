<?php

namespace App\Models;

use App\Enums\InvoiceDeliveryStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A PIX (or manual) cobrança. Card clients use BillingPayment directly, with
 * no invoice: Mercado Pago recurring charges are revenue rows.
 */
class BillingInvoice extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'billing_invoices';

    protected $fillable = [
        'id',
        'number',
        'contract_id',
        'prospect_id',
        'period_start',
        'period_end',
        'issue_date',
        'due_date',
        'amount_cents',
        'paid_cents',
        'subtotal_cents',
        'discount_cents',
        'status',
        'payment_method',
        'external_ref',
        'pix_copy_paste',
        'pix_qr_code',
        'notes',
        'approved_at',
        'approved_by',
        'sent_at',
        'delivery_status',
        'delivery_error',
        'reminder_count',
        'last_reminded_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'issue_date' => 'date',
        'due_date' => 'date',
        'amount_cents' => 'integer',
        'paid_cents' => 'integer',
        'subtotal_cents' => 'integer',
        'discount_cents' => 'integer',
        'status' => InvoiceStatus::class,
        'payment_method' => PaymentMethod::class,
        'delivery_status' => InvoiceDeliveryStatus::class,
        'approved_at' => 'datetime',
        'sent_at' => 'datetime',
        'last_reminded_at' => 'datetime',
        'reminder_count' => 'integer',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(ProspectContract::class, 'contract_id');
    }

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class, 'prospect_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillingInvoiceItem::class, 'invoice_id')->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillingPayment::class, 'invoice_id')->orderByDesc('paid_at');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', InvoiceStatus::openValues());
    }

    public function scopeAwaitingApproval(Builder $query): Builder
    {
        return $query->where('status', InvoiceStatus::Draft->value);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereIn('status', [InvoiceStatus::Sent->value, InvoiceStatus::Overdue->value])
            ->whereDate('due_date', '<', now()->toDateString())
            ->whereColumn('paid_cents', '<', 'amount_cents');
    }

    public function balanceCents(): int
    {
        return max(0, $this->amount_cents - $this->paid_cents);
    }

    public function subtotalCents(): int
    {
        return $this->subtotal_cents ?? $this->amount_cents;
    }

    public function discountCents(): int
    {
        return $this->discount_cents ?? 0;
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    public function isPaid(): bool
    {
        return $this->status === InvoiceStatus::Paid || $this->balanceCents() === 0;
    }

    public function isCancelled(): bool
    {
        return $this->status === InvoiceStatus::Cancelled;
    }

    public function isOverdue(): bool
    {
        if ($this->isPaid() || $this->isCancelled() || $this->isDraft()) {
            return false;
        }

        return $this->status === InvoiceStatus::Overdue
            || ($this->due_date !== null && $this->due_date->isPast());
    }

    public function isDelivered(): bool
    {
        return $this->delivery_status === InvoiceDeliveryStatus::Sent;
    }

    public function deliveryLabel(): string
    {
        return match ($this->delivery_status) {
            InvoiceDeliveryStatus::Sent => 'Enviada',
            InvoiceDeliveryStatus::Failed => 'Falha no envio',
            default => $this->isDraft() ? 'Aguardando aprovação' : 'Pendente',
        };
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function statusTone(): string
    {
        return match (true) {
            $this->status === InvoiceStatus::Paid => 'ok',
            $this->isOverdue() => 'danger',
            $this->status === InvoiceStatus::Cancelled => 'muted',
            default => 'pending',
        };
    }

    public function paymentMethodLabel(): string
    {
        return $this->payment_method?->label() ?? 'Outro';
    }

    public function periodLabel(): string
    {
        return $this->period_start->format('d/m/Y').' — '.$this->period_end->format('d/m/Y');
    }
}
