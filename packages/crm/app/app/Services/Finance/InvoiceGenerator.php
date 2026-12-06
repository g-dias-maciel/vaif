<?php

namespace App\Services\Finance;

use App\Enums\InvoiceDeliveryStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\ContractStatus;
use App\Models\BillingInvoice;
use App\Models\BillingSetting;
use App\Models\ProspectContract;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Generates the next PIX invoice for a contract and advances its billing date.
 *
 * Invoices are created as drafts for approval. The generator fires a few days
 * before the next period starts (billing_settings.invoice_lead_days), so the
 * client receives the next invoice before the current period ends.
 *
 * Idempotent by (contract_id, period_start): running twice returns the existing
 * invoice instead of duplicating it.
 */
class InvoiceGenerator
{
    public function __construct(private readonly InvoiceNumberGenerator $numbers) {}

    public function generateForContract(ProspectContract $contract, ?Carbon $asOf = null, bool $ignoreLead = false): ?BillingInvoice
    {
        $asOf = ($asOf ?? now())->copy()->startOfDay();

        if ($contract->status !== ContractStatus::Active || $contract->isCard()) {
            return null;
        }

        $next = $contract->next_invoice_at;

        if ($next === null) {
            return null;
        }

        $periodStart = $contract->periodStartFor($next)->startOfDay();

        if ($contract->end_date !== null && $periodStart->gte($contract->end_date->copy()->startOfDay())) {
            return null;
        }

        $leadDays = $ignoreLead ? 0 : BillingSetting::current()->invoiceLeadDays();

        if (! $ignoreLead && $periodStart->copy()->subDays($leadDays)->gt($asOf)) {
            return null;
        }

        $amount = $contract->isMembersArea()
            ? $contract->total_value_cents
            : $contract->monthly_value_cents;

        if ($amount <= 0) {
            return null;
        }

        $periodEnd = $contract->isMembersArea()
            ? $periodStart->copy()
            : $contract->nextPeriodStart($periodStart);

        // Match by month, not exact day: legacy invoices used the 1st of the
        // month while new periods are anchored to the contract start day.
        $existing = BillingInvoice::query()
            ->where('contract_id', $contract->id)
            ->whereBetween('period_start', [
                $periodStart->copy()->startOfMonth()->toDateString(),
                $periodStart->copy()->endOfMonth()->toDateString(),
            ])
            ->first();

        if ($existing !== null) {
            $this->advance($contract, $periodStart);

            return $existing;
        }

        return DB::transaction(function () use ($contract, $periodStart, $periodEnd, $amount, $asOf): BillingInvoice {
            $invoice = BillingInvoice::create([
                'number' => $this->numbers->next($asOf),
                'contract_id' => $contract->id,
                'prospect_id' => $contract->prospect_id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'issue_date' => $asOf->toDateString(),
                'due_date' => $this->dueDate($contract, $periodStart)->toDateString(),
                'amount_cents' => $amount,
                'paid_cents' => 0,
                'subtotal_cents' => $amount,
                'discount_cents' => 0,
                'status' => InvoiceStatus::Draft,
                'payment_method' => PaymentMethod::Pix,
                'delivery_status' => InvoiceDeliveryStatus::Pending,
                'notes' => $contract->isMembersArea()
                    ? 'Plano 697 — área de membros.'
                    : null,
            ]);

            $invoice->items()->create([
                'description' => $this->description($contract, $periodStart, $periodEnd),
                'quantity' => 1,
                'unit_amount_cents' => $amount,
                'total_cents' => $amount,
                'sort_order' => 0,
            ]);

            $this->advance($contract, $periodStart);

            return $invoice;
        });
    }

    /**
     * Generate every invoice that is due, capped to avoid an accidental loop.
     *
     * @return array<int, BillingInvoice>
     */
    public function generateDue(ProspectContract $contract, ?Carbon $asOf = null, int $limit = 24): array
    {
        $asOf = ($asOf ?? now())->copy()->startOfDay();
        $created = [];

        for ($i = 0; $i < $limit; $i++) {
            $invoice = $this->generateForContract($contract, $asOf);

            if ($invoice === null) {
                break;
            }

            $created[] = $invoice;
        }

        return $created;
    }

    private function advance(ProspectContract $contract, Carbon $periodStart): void
    {
        if ($contract->isMembersArea()) {
            $contract->next_invoice_at = null;
            $contract->invoice_status = 'pending';
            $contract->save();

            return;
        }

        $next = $contract->nextPeriodStart($periodStart);

        if ($contract->end_date !== null && $next->gte($contract->end_date->copy()->startOfDay())) {
            $next = null;
        }

        $contract->next_invoice_at = $next;
        $contract->invoice_status = 'pending';
        $contract->save();
    }

    private function dueDate(ProspectContract $contract, Carbon $periodStart): Carbon
    {
        $day = $contract->billing_day ?: null;

        if ($day === null) {
            return $periodStart->copy();
        }

        $due = $periodStart->copy()->day(min($day, $periodStart->daysInMonth));

        return $due->lt($periodStart) ? $periodStart->copy() : $due;
    }

    private function description(ProspectContract $contract, Carbon $start, Carbon $end): string
    {
        if ($contract->isMembersArea()) {
            return 'Área de membros — acesso';
        }

        return sprintf(
            'Plano %s — %s a %s',
            $contract->planLabel(),
            $start->format('d/m/Y'),
            $end->format('d/m/Y'),
        );
    }
}
