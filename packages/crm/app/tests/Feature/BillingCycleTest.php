<?php

namespace Tests\Feature;

use App\Enums\ContractPlan;
use App\Enums\ContractStatus;

use App\Enums\ProspectStatus;

use App\Models\BillingInvoice;
use App\Models\BillingSetting;
use App\Models\Prospect;
use App\Models\ProspectContract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingCycleTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Prospect $prospect;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::create([
            'name' => 'Finance Staff',
            'email' => 'finance-cycle@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_STAFF,
        ]);

        $this->prospect = Prospect::create([
            'name' => 'Cliente Ciclo',
            'whatsapp_e164' => '+5511988887777',
            'source' => 'notion',
            'status' => ProspectStatus::Active,
            'stage_key' => 'ganho',
            'handoff_at' => now(),
        ]);

        BillingSetting::current()->update(['invoice_lead_days' => 3]);
    }

    public function test_invoice_period_is_anchored_to_the_contract_start_day(): void
    {
        $contract = $this->prospect->contracts()->create([
            'plan' => ContractPlan::Monthly2k,
            'monthly_value_cents' => 200_000,
            'total_value_cents' => 200_000,
            'start_date' => '2026-12-02',
            'status' => ContractStatus::Active,
            'billing_day' => 10,
            'billing_mode' => 'pix',
            'payment_method' => 'pix',
            'next_invoice_at' => '2026-12-02',
        ]);

        $this->artisan('finance:generate-invoices', [
            '--date' => '2026-11-29',
            '--no-mail' => true,
        ])->assertSuccessful();

        $first = BillingInvoice::query()->where('contract_id', $contract->id)->firstOrFail();

        $this->assertSame('2026-12-02', $first->period_start->toDateString());
        $this->assertSame('2027-01-02', $first->period_end->toDateString());
        $this->assertSame('2026-12-10', $first->due_date->toDateString());
        $this->assertSame(200_000, $first->amount_cents);
        $this->assertSame('2027-01-02', $contract->fresh()->next_invoice_at->toDateString());

        $this->artisan('finance:generate-invoices', [
            '--date' => '2026-12-30',
            '--no-mail' => true,
        ])->assertSuccessful();

        $second = BillingInvoice::query()
            ->where('contract_id', $contract->id)
            ->whereDate('period_start', '2027-01-02')
            ->firstOrFail();

        $this->assertSame('2027-01-02', $second->period_start->toDateString());
        $this->assertSame('2027-02-02', $second->period_end->toDateString());
        $this->assertSame('2027-01-10', $second->due_date->toDateString());
        $this->assertSame('2027-02-02', $contract->fresh()->next_invoice_at->toDateString());
        $this->assertSame(2, BillingInvoice::query()->where('contract_id', $contract->id)->count());
        $this->assertSame('Mensal 2K', $contract->planLabel());
    }

    public function test_contract_form_accepts_monthly_2k_and_aligns_next_billing_date(): void
    {
        $this->actingAs($this->staff)
            ->post(route('finance.contracts.store', $this->prospect), [
                'plan' => 'monthly_2k',
                'monthly_value' => 2000,
                'start_date' => '2026-12-02',
                'billing_day' => 10,
                'billing_mode' => 'pix',
                'payment_method' => 'pix',
                'status' => 'active',
                'next_invoice_at' => '2026-12-20',
            ])
            ->assertRedirect(route('finance.clients'));

        $contract = $this->prospect->contracts()->firstOrFail();

        $this->assertSame(ContractPlan::Monthly2k, $contract->plan);
        $this->assertSame(200_000, $contract->monthly_value_cents);
        $this->assertSame('Mensal 2K', $contract->planLabel());
        $this->assertSame('2026-12-02', $contract->next_invoice_at->toDateString());

        $this->actingAs($this->staff)
            ->get(route('finance.contracts.create', $this->prospect))
            ->assertOk()
            ->assertSee('Mensal 2K');
    }

    public function test_card_next_charge_is_aligned_to_the_contract_start_day(): void
    {
        $contract = $this->prospect->contracts()->create([
            'plan' => ContractPlan::Mensal,
            'monthly_value_cents' => 142_530,
            'total_value_cents' => 142_530,
            'start_date' => '2026-08-04',
            'status' => ContractStatus::Active,
            'billing_day' => 13,
            'billing_mode' => 'card',
            'payment_method' => 'credit_card',
            'next_charge_at' => '2026-12-13',
        ]);

        $this->actingAs($this->staff)
            ->put(route('finance.contracts.update', $contract), [
                'plan' => 'mensal',
                'monthly_value' => 1425.30,
                'start_date' => '2026-08-04',
                'billing_day' => 13,
                'billing_mode' => 'card',
                'payment_method' => 'credit_card',
                'status' => 'active',
                'next_charge_at' => '2026-12-13',
            ])
            ->assertRedirect(route('finance.clients'));

        $this->assertSame('2026-12-04', $contract->fresh()->next_charge_at->toDateString());
    }
}
