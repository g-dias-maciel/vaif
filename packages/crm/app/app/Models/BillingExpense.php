<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Enums\ExpenseRecurrence;
use App\Enums\ExpenseStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A cost (saída) assigned to a competence month. `pending` + past due date is
 * shown as overdue; paying it flips the status to `paid`.
 */
class BillingExpense extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'billing_expenses';

    protected $fillable = [
        'id',
        'description',
        'vendor',
        'category',
        'amount_cents',
        'competence_month',
        'due_date',
        'paid_at',
        'status',
        'payment_method',
        'recurrence',
        'recurrence_key',
        'notes',
        'created_by',
        'notion_page_id',
        'copied_from_id',
        'paid_by_partner_id',
        'reimbursed_at',
        'reimbursed_distribution_id',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'competence_month' => 'date',
        'due_date' => 'date',
        'paid_at' => 'date',
        'reimbursed_at' => 'date',
        'status' => ExpenseStatus::class,
        'category' => ExpenseCategory::class,
        'recurrence' => ExpenseRecurrence::class,
        'payment_method' => PaymentMethod::class,
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(FinancePartner::class, 'paid_by_partner_id');
    }

    public function reimbursementDistribution(): BelongsTo
    {
        return $this->belongsTo(FinanceDistribution::class, 'reimbursed_distribution_id');
    }

    public function scopeUnreimbursedForPartner(Builder $query, string $partnerId): Builder
    {
        return $query->where('paid_by_partner_id', $partnerId)
            ->where('status', ExpenseStatus::Paid->value)
            ->whereNull('reimbursed_at');
    }

    public function payerLabel(): string
    {
        return $this->payer?->name ?? 'VAIF (empresa)';
    }

    public function scopeForMonth(Builder $query, Carbon $month): Builder
    {
        return $query->whereBetween('competence_month', [
            $month->copy()->startOfMonth()->toDateString(),
            $month->copy()->endOfMonth()->toDateString(),
        ]);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ExpenseStatus::Pending->value);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', ExpenseStatus::Pending->value)
            ->whereDate('due_date', '<', now()->toDateString());
    }

    public function isPaid(): bool
    {
        return $this->status === ExpenseStatus::Paid;
    }

    public function isCancelled(): bool
    {
        return $this->status === ExpenseStatus::Cancelled;
    }

    public function isOverdue(): bool
    {
        return $this->status === ExpenseStatus::Pending
            && $this->due_date !== null
            && $this->due_date->isPast();
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function statusTone(): string
    {
        return match (true) {
            $this->status === ExpenseStatus::Paid => 'ok',
            $this->isOverdue() => 'danger',
            $this->status === ExpenseStatus::Cancelled => 'muted',
            default => 'pending',
        };
    }

    public function categoryLabel(): string
    {
        return $this->category?->label() ?? 'Outros';
    }

    public function paymentMethodLabel(): string
    {
        return $this->payment_method?->label() ?? '—';
    }

    public function recurrenceLabel(): string
    {
        return $this->recurrence?->label() ?? 'Avulsa';
    }

    public function monthLabel(): string
    {
        return $this->competence_month?->format('m/Y') ?? '—';
    }

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return ExpenseCategory::options();
    }

    /**
     * @return array<string, string>
     */
    public static function methodOptions(): array
    {
        return PaymentMethod::options();
    }
}
