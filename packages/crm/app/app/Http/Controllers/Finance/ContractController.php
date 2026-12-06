<?php

namespace App\Http\Controllers\Finance;

use App\Enums\ContractPlan;
use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\Prospect;
use App\Models\ProspectActivity;
use App\Models\ProspectContract;
use App\Services\Finance\InvoiceGenerator;
use App\Support\FinanceNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Staff links an active client to a commercial contract. Imported Notion
 * clients arrive without contracts on purpose; this is the manual step.
 */
class ContractController extends Controller
{
    public function create(Prospect $prospect)
    {
        $prospect->load(['artist', 'contracts']);

        $derived = $prospect->raw_payload['derived'] ?? [];
        $suggestedMonthly = isset($derived['value_cents']) && $derived['value_cents'] > 0
            ? (int) $derived['value_cents']
            : null;
        $suggestedStart = $derived['start_date'] ?? now()->toDateString();

        return view('finance.contracts.form', [
            'prospect' => $prospect,
            'contract' => new ProspectContract([
                'prospect_id' => $prospect->id,
                'plan' => ContractPlan::Semestral,
                'monthly_value_cents' => $suggestedMonthly,
                'billing_mode' => 'pix',
                'payment_method' => 'pix',
                'status' => ContractStatus::Active,
                'start_date' => $suggestedStart,
                'billing_day' => 10,
            ]),
            'today' => now()->toDateString(),
        ]);
    }

    public function store(Request $request, Prospect $prospect): RedirectResponse
    {
        $data = $this->validated($request, $prospect);

        $this->guardAgainstDuplicateActive($prospect, null, $data['status']);
        $this->ensureArtistLinked($prospect, $data['status']);

        $contract = $prospect->contracts()->create($this->attributes($data, $prospect));

        $this->updateBillingData($prospect, $data);
        $this->log($request, $prospect, $contract, true);

        return redirect()
            ->to(FinanceNavigation::backUrl($request->input('return_to'), route('finance.clients')))
            ->with('status', $this->contractFlash('Contrato criado para '.$prospect->name.'.', $prospect, $data['status']));
    }

    public function edit(ProspectContract $contract)
    {
        $contract->load(['prospect.artist', 'invoices', 'payments']);

        return view('finance.contracts.form', [
            'prospect' => $contract->prospect,
            'contract' => $contract,
            'today' => now()->toDateString(),
        ]);
    }

    public function update(Request $request, ProspectContract $contract): RedirectResponse
    {
        $prospect = $contract->prospect;
        $data = $this->validated($request, $prospect);

        $this->guardAgainstDuplicateActive($prospect, $contract->id, $data['status']);
        $this->ensureArtistLinked($prospect, $data['status']);

        $oldPlan = $contract->plan?->value;
        $contract->update($this->attributes($data, $prospect, $contract));

        $this->updateBillingData($prospect, $data);
        $this->log($request, $prospect, $contract, false, $oldPlan);

        return redirect()
            ->to(FinanceNavigation::backUrl($request->input('return_to'), route('finance.clients')))
            ->with('status', $this->contractFlash('Contrato atualizado.', $prospect, $data['status']));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Prospect $prospect): array
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in(array_keys(ContractPlan::options()))],
            'monthly_value' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'total_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'billing_day' => ['nullable', 'integer', 'between:1,31'],
            'billing_mode' => ['required', Rule::in(['pix', 'card'])],
            'payment_method' => ['nullable', Rule::in(array_keys(PaymentMethod::options()))],
            'status' => ['required', Rule::in([
                ContractStatus::Draft->value,
                ContractStatus::Active->value,
                ContractStatus::Ended->value,
                ContractStatus::Churned->value,
            ])],
            'signed_at' => ['nullable', 'date'],
            'next_invoice_at' => ['nullable', 'date'],
            'next_charge_at' => ['nullable', 'date'],
            'mercado_pago_preapproval_id' => ['nullable', 'string', 'max:255'],
            'mercado_pago_customer_id' => ['nullable', 'string', 'max:255'],
            'notion_page_id' => ['nullable', 'string', 'max:255'],
            'billing_address' => ['nullable', 'string', 'max:2000'],
            'tax_id' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (! in_array($data['plan'], [ContractPlan::MembersArea->value, ContractPlan::FullService->value], true)
            && (float) ($data['monthly_value'] ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'monthly_value' => 'Informe o valor mensal do contrato.',
            ]);
        }

        if ($data['plan'] === ContractPlan::FullService->value
            && (float) ($data['total_value'] ?? 0) <= 0
            && (float) ($data['monthly_value'] ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'total_value' => 'Informe o valor do full service.',
            ]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, Prospect $prospect, ?ProspectContract $current = null): array
    {
        $plan = ContractPlan::tryFrom((string) $data['plan']) ?? ContractPlan::Semestral;
        $months = match ($plan) {
            ContractPlan::Semestral, ContractPlan::FullService => 6,
            ContractPlan::TwelveMonths => 12,
            default => 1,
        };

        $monthly = (int) round(((float) ($data['monthly_value'] ?? 0)) * 100);
        $total = filled($data['total_value'] ?? null)
            ? (int) round(((float) $data['total_value']) * 100)
            : $monthly * $months;

        if ($plan === ContractPlan::MembersArea) {
            $monthly = 0;
            $total = $total > 0 ? $total : 69_700;
        } elseif ($plan === ContractPlan::FullService && $total <= 0) {
            $total = 1_500_000;
        }

        $billingMode = (string) $data['billing_mode'];
        $status = (string) $data['status'];
        $start = \Carbon\Carbon::parse($data['start_date'])->startOfDay();

        $nextInvoice = ProspectContract::alignBillingDate($data['next_invoice_at'] ?? null, $start);
        $nextCharge = ProspectContract::alignBillingDate($data['next_charge_at'] ?? null, $start);

        if ($status !== ContractStatus::Active->value) {
            $nextInvoice = null;
            $nextCharge = null;
        } elseif ($billingMode === 'card') {
            $nextInvoice = null;
            $nextCharge = $nextCharge ?: ($start->copy()->startOfDay()->gte(now()->startOfDay())
                ? $start->copy()
                : null);
        } elseif ($plan === ContractPlan::MembersArea) {
            // One-off 697: no recurring invoice unless staff sets a date.
            $nextInvoice = $nextInvoice ?: null;
            $nextCharge = null;
        } else {
            // Do not create months of retroactive invoices for an existing
            // client: if the start date is in the past, wait for staff to set
            // the next open billing date. Any date is aligned to the contract
            // start day.
            $nextInvoice = $nextInvoice ?: ($start->copy()->startOfDay()->gte(now()->startOfDay())
                ? $start->copy()
                : null);
            $nextCharge = null;
        }

        return [
            'artist_id' => $plan === ContractPlan::MembersArea ? null : $prospect->artist_id,
            'plan' => $plan->value,
            'monthly_value_cents' => $monthly,
            'total_value_cents' => $total,
            'start_date' => $start->toDateString(),
            'end_date' => $data['end_date'] ?? null,
            'status' => $status,
            'signed_at' => $data['signed_at'] ?? ($status === ContractStatus::Active->value ? now() : null),
            'billing_day' => $data['billing_day'] ?? null,
            'next_invoice_at' => $nextInvoice?->toDateString(),
            'next_charge_at' => $nextCharge?->toDateString(),
            'billing_mode' => $billingMode,
            'payment_method' => $data['payment_method'] ?? ($billingMode === 'card' ? 'credit_card' : 'pix'),
            'mercado_pago_preapproval_id' => $data['mercado_pago_preapproval_id'] ?? $current?->mercado_pago_preapproval_id,
            'mercado_pago_customer_id' => $data['mercado_pago_customer_id'] ?? $current?->mercado_pago_customer_id,
            'notion_page_id' => $data['notion_page_id'] ?? $current?->notion_page_id,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * Finish an active contract: mark it ended/churned, clear the next billing
     * dates and record it on the client timeline. The client then shows in the
     * "Antigos clientes" view (contract-driven; the lead record is untouched).
     */
    public function finish(Request $request, ProspectContract $contract): RedirectResponse
    {
        $data = $request->validate([
            'outcome' => ['nullable', 'in:ended,churned'],
        ]);

        $status = ContractStatus::tryFrom((string) ($data['outcome'] ?? '')) ?? ContractStatus::Ended;

        $contract->update([
            'status' => $status,
            'end_date' => $contract->end_date ?? now()->toDateString(),
            'next_invoice_at' => null,
            'next_charge_at' => null,
        ]);

        $prospect = $contract->prospect;

        $prospect->activities()->create([
            'user_id' => $request->user()?->id,
            'type' => ProspectActivity::TYPE_CONTRACT,
            'title' => $status === ContractStatus::Churned ? 'Contrato encerrado (churn)' : 'Contrato encerrado',
            'body' => $contract->planLabel().' — encerrado em '.now()->format('d/m/Y'),
            'metadata' => ['contract_id' => $contract->id, 'status' => $status],
            'completed_at' => now(),
        ]);

        return redirect()
            ->to(FinanceNavigation::backUrl($request->input('return_to'), route('finance.clients')))
            ->with('status', 'Contrato encerrado. Cliente movido para antigos clientes.');
    }

    public function generateInvoice(
        Request $request,
        ProspectContract $contract,
        InvoiceGenerator $generator,
    ): RedirectResponse {
        $invoice = $generator->generateForContract($contract, now(), ignoreLead: true);

        if ($invoice === null) {
            return back()->withErrors([
                'invoice' => 'Nada a gerar: contrato sem próxima cobrança, valor zero ou cobrança já existente.',
            ]);
        }

        return redirect()
            ->to(FinanceNavigation::withReturnTo(
                route('finance.invoices.show', $invoice),
                $request->input('return_to'),
            ))
            ->with('status', 'Cobrança '.$invoice->number.' gerada para aprovação.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateBillingData(Prospect $prospect, array $data): void
    {
        $prospect->update([
            'billing_address' => $data['billing_address'] ?? $prospect->billing_address,
            'tax_id' => $data['tax_id'] ?? $prospect->tax_id,
        ]);
    }

    /**
     * When an active contract is created/edited for a prospect that is not
     * linked to an Artist yet, link it to the single unlinked Artist with the
     * same name. Keeps leads, clients and contracts connected when staff
     * creates the Artist first and the contract later (bypassing the handoff).
     */
    private function ensureArtistLinked(Prospect $prospect, string $status): void
    {
        if ($prospect->artist_id !== null || $status !== ContractStatus::Active->value) {
            return;
        }

        $name = mb_strtolower(trim((string) $prospect->name));

        if ($name === '') {
            return;
        }

        $matches = Artist::query()
            ->whereRaw('lower(name) = ?', [$name])
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('prospects')
                    ->whereColumn('prospects.artist_id', 'artists.id');
            })
            ->limit(2)
            ->get();

        if ($matches->count() !== 1) {
            return;
        }

        $artist = $matches->first();

        DB::transaction(function () use ($prospect, $artist): void {
            $prospect->update([
                'artist_id' => $artist->id,
                'stage_key' => 'ganho',
                'handoff_at' => $prospect->handoff_at ?? now(),
                'next_action_at' => null,
                'lost_reason' => null,
            ]);

            $prospect->contracts()->whereNull('artist_id')->update(['artist_id' => $artist->id]);
        });
    }

    private function contractFlash(string $message, Prospect $prospect, string $status): string
    {
        if ($status === ContractStatus::Active->value && $prospect->artist_id === null) {
            return $message.' Atenção: o cliente não está vinculado a um artista — ajuste em Artistas para conectar o CRM ao contrato.';
        }

        return $message;
    }

    private function guardAgainstDuplicateActive(Prospect $prospect, ?string $ignoreId, string $status): void
    {
        if ($status !== ContractStatus::Active->value) {
            return;
        }

        $exists = $prospect->contracts()
            ->where('status', ContractStatus::Active->value)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'status' => 'Este cliente já tem um contrato ativo. Encerre o anterior antes de criar outro.',
            ]);
        }
    }

    private function log(
        Request $request,
        Prospect $prospect,
        ProspectContract $contract,
        bool $created,
        ?string $oldPlan = null,
    ): void {
        $prospect->activities()->create([
            'user_id' => $request->user()?->id,
            'type' => ProspectActivity::TYPE_CONTRACT,
            'title' => $created ? 'Contrato criado' : 'Contrato atualizado',
            'body' => sprintf(
                '%s — R$ %s/mês · %s',
                $contract->planLabel(),
                number_format($contract->monthly_value_cents / 100, 2, ',', '.'),
                $contract->billingModeLabel(),
            ),
            'metadata' => array_filter([
                'contract_id' => $contract->id,
                'plan' => $contract->plan?->value,
                'old_plan' => $oldPlan,
                'billing_mode' => $contract->billing_mode,
                'status' => $contract->status?->value,
            ]),
            'completed_at' => now(),
        ]);
    }
}
