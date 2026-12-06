<?php

namespace App\Models;

use App\Domain\Sales\LeadQualification;
use App\Enums\CallOutcome;
use App\Enums\ContractStatus;
use App\Enums\ProspectStatus;
use App\Enums\RevenueBand;
use App\Enums\StageKey;
use App\Support\BrazilianPhone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An Artist prospect in VAIF's own sales pipeline.
 *
 * A prospect is an Artist VAIF is signing as a client — it is never a
 * tattoo-customer Lead. The Artist-facing CRM never reads this model.
 */
class Prospect extends Model
{
    use HasUuids;

    // Lifecycle of a lead in the reactivation pool.
    public const REACTIVATION_QUEUED = 'queued';

    public const REACTIVATION_CONTACTED = 'contacted';

    public const REACTIVATION_REACTIVATED = 'reactivated';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'prospects';

    protected $fillable = [
        'id',
        'name',
        'whatsapp_e164',
        'whatsapp_raw',
        'instagram',
        'email',
        'studio',
        'style',
        'city',
        'billing_address',
        'tax_id',
        'source',
        'status',
        'stage_key',
        'revenue_monthly_cents',
        'ticket_cents',
        'sessions_monthly',
        'admin_hours_day',
        'hidden_loss_cents',
        'potential_revenue_cents',
        'revenue_band',
        'score',
        'owner_id',
        'campaign_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'booked_call_at',
        'call_outcome',
        'call_outcome_at',
        'reminded_at',
        'chat_started_at',
        'reactivation_status',
        'last_outreach_at',
        'last_contact_at',
        'next_action_at',
        'next_action_note',
        'lost_reason',
        'notes',
        'artist_id',
        'handoff_at',
        'legacy_id',
        'legacy_notion_id',
        'legacy_status',
        'import_flags',
        'raw_payload',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $prospect): void {
            $prospect->revenue_band = LeadQualification::bandForCents($prospect->revenue_monthly_cents);
            $prospect->score = LeadQualification::scoreFor(
                $prospect->revenue_monthly_cents,
                $prospect->ticket_cents,
                $prospect->sessions_monthly,
                $prospect->admin_hours_day !== null ? (float) $prospect->admin_hours_day : null,
            );
        });
    }

    protected $casts = [
        'revenue_monthly_cents' => 'integer',
        'ticket_cents' => 'integer',
        'sessions_monthly' => 'integer',
        'admin_hours_day' => 'decimal:2',
        'hidden_loss_cents' => 'integer',
        'potential_revenue_cents' => 'integer',
        'score' => 'integer',
        'stage_key' => StageKey::class,
        'call_outcome' => CallOutcome::class,
        'status' => ProspectStatus::class,
        'revenue_band' => RevenueBand::class,
        'booked_call_at' => 'datetime',
        'call_outcome_at' => 'datetime',
        'reminded_at' => 'datetime',
        'chat_started_at' => 'datetime',
        'last_outreach_at' => 'datetime',
        'last_contact_at' => 'datetime',
        'next_action_at' => 'datetime',
        'handoff_at' => 'datetime',
        'import_flags' => 'array',
        'raw_payload' => 'array',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class, 'artist_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProspectStage::class, 'stage_key', 'key');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ProspectActivity::class, 'prospect_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(ProspectContract::class, 'prospect_id');
    }

    public function activeContract(): HasOne
    {
        // Do not use latestOfMany() here: it adds MAX(id), and Postgres has no
        // MAX(uuid) aggregate. The ordered hasOne picks the first row per
        // prospect when eager loaded.
        return $this->hasOne(ProspectContract::class, 'prospect_id')
            ->where('status', ProspectContract::STATUS_ACTIVE)
            ->orderByDesc('start_date')
            ->orderByDesc('created_at');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class, 'prospect_id')->orderByDesc('period_start');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillingPayment::class, 'prospect_id')->orderByDesc('paid_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProspectStatus::Active->value);
    }

    public function scopeBacklog(Builder $query): Builder
    {
        return $query->where('status', ProspectStatus::Backlog->value);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', ProspectStatus::Archived->value);
    }

    /**
     * Active calls scheduled for today (and the coming days).
     */
    public function scopeDueCalls(Builder $query, int $days = 2): Builder
    {
        return $query->where('status', ProspectStatus::Active->value)
            ->whereNotNull('booked_call_at')
            ->whereBetween('booked_call_at', [now()->startOfDay(), now()->addDays($days)->endOfDay()])
            ->orderBy('booked_call_at');
    }

    /**
     * Follow-ups whose next action is due today or overdue.
     */
    public function scopeDueFollowUps(Builder $query): Builder
    {
        return $query->where('status', ProspectStatus::Active->value)
            ->whereNotNull('next_action_at')
            ->where('next_action_at', '<=', now()->endOfDay())
            ->orderByDesc('score');
    }

    /**
     * Booked calls whose time has passed with no recorded outcome.
     */
    public function scopeAwaitingOutcome(Builder $query): Builder
    {
        return $query->where('status', ProspectStatus::Active->value)
            ->whereNotNull('booked_call_at')
            ->where('booked_call_at', '<', now())
            ->whereNull('call_outcome')
            ->orderBy('booked_call_at');
    }

    /**
     * Active deals sitting in a late stage without movement.
     */
    public function scopeStuck(Builder $query, int $days = 7): Builder
    {
        return $query->where('status', ProspectStatus::Active->value)
            ->whereIn('stage_key', [StageKey::Qualificado->value, StageKey::CallRealizada->value, StageKey::Proposta->value])
            ->where('updated_at', '<', now()->subDays($days))
            ->orderByDesc('score');
    }

    /**
     * The reactivation pool: backlog/archived leads that have gone cold.
     */
    public function scopeCold(Builder $query, int $days = 30): Builder
    {
        return $query->whereIn('status', [ProspectStatus::Backlog->value, ProspectStatus::Archived->value])
            ->where(function (Builder $q) use ($days) {
                $q->whereNull('last_contact_at')
                    ->orWhere('last_contact_at', '<', now()->subDays($days));
            })
            ->orderByDesc('score');
    }

    public function isActive(): bool
    {
        return $this->status === ProspectStatus::Active;
    }

    public function isBacklog(): bool
    {
        return $this->status === ProspectStatus::Backlog;
    }

    public function isArchived(): bool
    {
        return $this->status === ProspectStatus::Archived;
    }

    public function callOutcomeLabel(): ?string
    {
        return $this->call_outcome?->label();
    }

    public function firstName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = trim((string) ($parts[0] ?? ''));

        return $first !== '' ? $first : 'tudo bem';
    }

    /**
     * Whether we already have a WhatsApp thread with this prospect. The
     * outreach safety gate: never auto-send to a number with no conversation.
     */
    public function hasChatStarted(): bool
    {
        return $this->chat_started_at !== null;
    }

    /**
     * A prospect that already became a client (won or holding an active
     * contract). The revenue band is a *lead* qualification; for clients the
     * relevant badge is the plan they bought.
     */
    public function isClient(): bool
    {
        if ($this->stage_key === StageKey::Ganho) {
            return true;
        }

        if ($this->relationLoaded('activeContract')) {
            return $this->activeContract !== null;
        }

        if ($this->relationLoaded('contracts')) {
            return $this->contracts->contains(
                fn (ProspectContract $contract): bool => $contract->status === ContractStatus::Active,
            );
        }

        return $this->activeContract()->exists();
    }

    /**
     * Whether the lead can be converted into a client right now.
     */
    public function canHandoff(): bool
    {
        return $this->artist_id === null
            && $this->handoff_at === null
            && in_array($this->stage_key, [StageKey::Proposta, StageKey::Ganho], true);
    }

    public function clientPlanLabel(): ?string
    {
        if ($this->relationLoaded('activeContract')) {
            return $this->activeContract?->planLabel();
        }

        if ($this->relationLoaded('contracts')) {
            $contract = $this->contracts->firstWhere('status', ContractStatus::Active);

            return $contract?->planLabel();
        }

        return $this->activeContract()->first()?->planLabel();
    }

    public function clientBadgeLabel(): string
    {
        $plan = $this->clientPlanLabel();

        return $plan !== null ? 'Cliente · '.$plan : 'Cliente';
    }

    public function isNoShow(): bool
    {
        return $this->call_outcome === CallOutcome::NoShow;
    }

    /**
     * A booked call whose time has passed without a recorded outcome.
     */
    public function needsOutcome(): bool
    {
        return $this->booked_call_at !== null
            && $this->booked_call_at->isPast()
            && $this->call_outcome === null;
    }

    public function isCold(int $days = 30): bool
    {
        $reference = $this->last_contact_at ?? $this->updated_at;

        return $reference !== null && $reference->lt(now()->subDays($days));
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function statusTone(): string
    {
        return $this->status?->tone() ?? 'muted';
    }

    /**
     * @return array<string, string>
     */
    public static function bandLabels(): array
    {
        return RevenueBand::options();
    }

    public function bandLabel(): string
    {
        return $this->revenue_band?->label() ?? 'Sem dado';
    }

    public function revenueLabel(): string
    {
        if ($this->revenue_monthly_cents === null) {
            return '—';
        }

        return 'R$ '.number_format($this->revenue_monthly_cents / 100, 0, ',', '.');
    }

    public function whatsappUrl(): ?string
    {
        return BrazilianPhone::whatsappUrl($this->whatsapp_e164);
    }

    public function instagramUrl(): ?string
    {
        return $this->instagram ? 'https://instagram.com/'.$this->instagram : null;
    }

    public function displayPhone(): string
    {
        return BrazilianPhone::display($this->whatsapp_e164);
    }
}
