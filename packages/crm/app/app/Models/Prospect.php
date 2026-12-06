<?php

namespace App\Models;

use App\Enums\CallOutcome;
use App\Enums\StageKey;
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

    public const STATUS_ACTIVE = 'active';

    public const STATUS_BACKLOG = 'backlog';

    public const STATUS_ARCHIVED = 'archived';

    public const BAND_FULL_SERVICE = 'full_service';

    public const BAND_RETAINER = 'retainer';

    public const BAND_ENTRY = 'entry';

    public const BAND_NURTURE = 'nurture';

    public const BAND_UNKNOWN = 'unknown';

    // Outcome of a booked sales call (the cockpit's daily queue).
    public const CALL_OUTCOME_SCHEDULED = 'scheduled';

    public const CALL_OUTCOME_ATTENDED = 'attended';

    public const CALL_OUTCOME_NO_SHOW = 'no_show';

    public const CALL_OUTCOME_RESCHEDULED = 'rescheduled';

    public const CALL_OUTCOME_CANCELLED = 'cancelled';

    // Lifecycle of a lead in the reactivation pool.
    public const REACTIVATION_QUEUED = 'queued';

    public const REACTIVATION_CONTACTED = 'contacted';

    public const REACTIVATION_REACTIVATED = 'reactivated';

    /** R$75.000,00 */
    public const FULL_SERVICE_THRESHOLD_CENTS = 7_500_000;

    /** R$15.000,00 */
    public const RETAINER_THRESHOLD_CENTS = 1_500_000;

    /** R$4.000,00 */
    public const ENTRY_THRESHOLD_CENTS = 400_000;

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
            $prospect->revenue_band = self::bandForCents($prospect->revenue_monthly_cents);
            $prospect->score = self::scoreFor(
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
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeBacklog(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BACKLOG);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ARCHIVED);
    }

    /**
     * Active calls scheduled for today (and the coming days).
     */
    public function scopeDueCalls(Builder $query, int $days = 2): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->whereNotNull('booked_call_at')
            ->whereBetween('booked_call_at', [now()->startOfDay(), now()->addDays($days)->endOfDay()])
            ->orderBy('booked_call_at');
    }

    /**
     * Follow-ups whose next action is due today or overdue.
     */
    public function scopeDueFollowUps(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->whereNotNull('next_action_at')
            ->where('next_action_at', '<=', now()->endOfDay())
            ->orderByDesc('score');
    }

    /**
     * Booked calls whose time has passed with no recorded outcome.
     */
    public function scopeAwaitingOutcome(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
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
        return $query->where('status', self::STATUS_ACTIVE)
            ->whereIn('stage_key', [StageKey::Qualificado->value, StageKey::CallRealizada->value, StageKey::Proposta->value])
            ->where('updated_at', '<', now()->subDays($days))
            ->orderByDesc('score');
    }

    /**
     * The reactivation pool: backlog/archived leads that have gone cold.
     */
    public function scopeCold(Builder $query, int $days = 30): Builder
    {
        return $query->whereIn('status', [self::STATUS_BACKLOG, self::STATUS_ARCHIVED])
            ->where(function (Builder $q) use ($days) {
                $q->whereNull('last_contact_at')
                    ->orWhere('last_contact_at', '<', now()->subDays($days));
            })
            ->orderByDesc('score');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isBacklog(): bool
    {
        return $this->status === self::STATUS_BACKLOG;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function callOutcomeLabel(): ?string
    {
        return $this->call_outcome !== null
            ? CallOutcome::tryFrom($this->call_outcome)?->label()
            : null;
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
        if ($this->stage_key === StageKey::Ganho->value) {
            return true;
        }

        if ($this->relationLoaded('activeContract')) {
            return $this->activeContract !== null;
        }

        if ($this->relationLoaded('contracts')) {
            return $this->contracts->contains(
                fn (ProspectContract $contract): bool => $contract->status === ProspectContract::STATUS_ACTIVE,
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
            && in_array($this->stage_key, [StageKey::Proposta->value, StageKey::Ganho->value], true);
    }

    public function clientPlanLabel(): ?string
    {
        if ($this->relationLoaded('activeContract')) {
            return $this->activeContract?->planLabel();
        }

        if ($this->relationLoaded('contracts')) {
            $contract = $this->contracts->firstWhere('status', ProspectContract::STATUS_ACTIVE);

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
        return $this->call_outcome === self::CALL_OUTCOME_NO_SHOW;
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
        return match ($this->status) {
            self::STATUS_ACTIVE => 'Ativo',
            self::STATUS_BACKLOG => 'Backlog',
            self::STATUS_ARCHIVED => 'Arquivado',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'ok',
            self::STATUS_BACKLOG => 'pending',
            default => 'muted',
        };
    }

    /**
     * Revenue band used to route the offer:
     * full service >= R$75k, retainer >= R$15k, 697 >= R$4k, nurture below.
     */
    public static function bandForCents(?int $revenueCents): string
    {
        if ($revenueCents === null || $revenueCents <= 0) {
            return self::BAND_UNKNOWN;
        }

        return match (true) {
            $revenueCents >= self::FULL_SERVICE_THRESHOLD_CENTS => self::BAND_FULL_SERVICE,
            $revenueCents >= self::RETAINER_THRESHOLD_CENTS => self::BAND_RETAINER,
            $revenueCents >= self::ENTRY_THRESHOLD_CENTS => self::BAND_ENTRY,
            default => self::BAND_NURTURE,
        };
    }

    /**
     * Prioritization score, 0–100. It is a queue order, not a gate: a low score
     * never blocks a human from qualifying the prospect.
     */
    public static function scoreFor(
        ?int $revenueCents,
        ?int $ticketCents,
        ?int $sessionsMonthly,
        ?float $adminHoursDay,
    ): int {
        $score = 0;

        $revenue = (int) ($revenueCents ?? 0);
        $score += match (true) {
            $revenue >= self::FULL_SERVICE_THRESHOLD_CENTS => 40,
            $revenue >= 2_000_000 => 35,   // R$20k
            $revenue >= self::RETAINER_THRESHOLD_CENTS => 30,
            $revenue >= 1_000_000 => 20,   // R$10k
            $revenue >= self::ENTRY_THRESHOLD_CENTS => 10,
            default => 0,
        };

        $ticket = (int) ($ticketCents ?? 0);
        $score += match (true) {
            $ticket >= 300_000 => 25,      // R$3k
            $ticket >= 150_000 => 20,      // R$1.5k
            $ticket >= 100_000 => 15,      // R$1k
            $ticket >= 50_000 => 10,       // R$500
            default => 5,
        };

        $sessions = (int) ($sessionsMonthly ?? 0);
        $score += match (true) {
            $sessions >= 20 => 20,
            $sessions >= 15 => 16,
            $sessions >= 10 => 12,
            $sessions >= 5 => 8,
            default => 4,
        };

        $hours = (float) ($adminHoursDay ?? 0);
        $score += match (true) {
            $hours >= 4 => 15,
            $hours >= 2 => 10,
            $hours >= 1 => 5,
            default => 0,
        };

        return max(0, min(100, $score));
    }

    /**
     * @return array<string, string>
     */
    public static function bandLabels(): array
    {
        return [
            self::BAND_FULL_SERVICE => 'Full service',
            self::BAND_RETAINER => 'Retainer',
            self::BAND_ENTRY => '697',
            self::BAND_NURTURE => 'Nutrição',
            self::BAND_UNKNOWN => 'Sem dado',
        ];
    }

    public function bandLabel(): string
    {
        return self::bandLabels()[$this->revenue_band] ?? 'Sem dado';
    }

    public function revenueLabel(): string
    {
        if ($this->revenue_monthly_cents === null) {
            return '—';
        }

        return 'R$ '.number_format($this->revenue_monthly_cents / 100, 0, ',', '.');
    }

    /**
     * Normalize a Brazilian phone number to E.164 (`+55...`). Returns null for
     * input that cannot be a 10/11-digit number or an already-prefixed one.
     */
    public static function normalizePhone(mixed $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '55') && strlen($digits) > 11) {
            return strlen($digits) <= 13 ? '+'.$digits : null;
        }

        if (strlen($digits) === 10 || strlen($digits) === 11) {
            return '+55'.$digits;
        }

        return null;
    }

    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_e164) ?? '';

        return $digits !== '' ? 'https://wa.me/'.$digits : null;
    }

    public function instagramUrl(): ?string
    {
        return $this->instagram ? 'https://instagram.com/'.$this->instagram : null;
    }

    public function displayPhone(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_e164) ?? '';

        if (str_starts_with($digits, '55') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 11) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7));
        }

        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6));
        }

        return (string) $this->whatsapp_e164;
    }
}
