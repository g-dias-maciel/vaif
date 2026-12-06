<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentSource;
use App\Enums\ProspectStatus;
use App\Models\BillingPayment;
use App\Models\BillingSetting;
use App\Models\FinanceDistribution;
use App\Models\FinanceMonth;
use App\Models\FinancePartner;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceDistributionBudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Prospect $prospect;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::create([
            'name' => 'Finance Staff',
            'email' => 'finance-budget@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_STAFF,
        ]);

        $this->prospect = Prospect::create([
            'name' => 'Cliente Distribuição',
            'whatsapp_e164' => '+5511999990999',
            'source' => 'notion',
            'status' => ProspectStatus::Active,
            'stage_key' => 'ganho',
            'handoff_at' => now(),
        ]);
    }

    public function test_auto_distribution_splits_profit_after_the_company_reserve(): void
    {
        $daniel = FinancePartner::create(['name' => 'Daniel', 'share_bps' => 6000, 'active' => true]);
        $gabriel = FinancePartner::create(['name' => 'Gabriel', 'share_bps' => 4000, 'active' => true]);

        $this->receive(100_000);

        $this->actingAs($this->staff)
            ->post(route('finance.months.distribution'), [
                'month' => now()->format('Y-m'),
                'action' => 'auto',
                'reserve' => 100,
            ])
            ->assertRedirect(route('finance.months', ['month' => now()->format('Y-m')]));

        $this->assertDatabaseHas('finance_distributions', [
            'partner_id' => $daniel->id,
            'kind' => FinanceDistribution::KIND_PROFIT,
            'amount_cents' => 54_000,
        ]);
        $this->assertDatabaseHas('finance_distributions', [
            'partner_id' => $gabriel->id,
            'kind' => FinanceDistribution::KIND_PROFIT,
            'amount_cents' => 36_000,
        ]);
        $this->assertSame(10_000, FinanceMonth::reserveFor(now()->startOfMonth()));
    }

    public function test_auto_distribution_defaults_to_the_settings_percentage(): void
    {
        BillingSetting::current()->update(['company_reserve_bps' => 1000]);

        $daniel = FinancePartner::create(['name' => 'Daniel', 'share_bps' => 5000, 'active' => true]);
        $gabriel = FinancePartner::create(['name' => 'Gabriel', 'share_bps' => 5000, 'active' => true]);

        $this->receive(100_000);

        $this->actingAs($this->staff)
            ->post(route('finance.months.distribution'), [
                'month' => now()->format('Y-m'),
                'action' => 'auto',
            ])
            ->assertRedirect(route('finance.months', ['month' => now()->format('Y-m')]));

        $this->assertDatabaseHas('finance_distributions', [
            'partner_id' => $daniel->id,
            'kind' => FinanceDistribution::KIND_PROFIT,
            'amount_cents' => 45_000,
        ]);
        $this->assertDatabaseHas('finance_distributions', [
            'partner_id' => $gabriel->id,
            'kind' => FinanceDistribution::KIND_PROFIT,
            'amount_cents' => 45_000,
        ]);
        $this->assertSame(10_000, FinanceMonth::reserveFor(now()->startOfMonth()));
    }

    public function test_reserve_cannot_exceed_the_month_profit(): void
    {
        FinancePartner::create(['name' => 'Daniel', 'share_bps' => 5000, 'active' => true]);
        FinancePartner::create(['name' => 'Gabriel', 'share_bps' => 5000, 'active' => true]);

        $this->receive(10_000);

        $this->actingAs($this->staff)
            ->post(route('finance.months.distribution'), [
                'month' => now()->format('Y-m'),
                'action' => 'auto',
                'reserve' => 200,
            ])
            ->assertSessionHasErrors('reserve');

        $this->assertDatabaseMissing('finance_distributions', [
            'kind' => FinanceDistribution::KIND_PROFIT,
        ]);
    }

    public function test_settings_store_the_company_reserve_percentage(): void
    {
        $this->actingAs($this->staff)
            ->put(route('finance.settings.update'), [
                'invoice_prefix' => 'INV',
                'invoice_lead_days' => 3,
                'company_reserve_percent' => 12.5,
            ])
            ->assertRedirect(route('finance.settings'));

        $this->assertSame(1250, BillingSetting::current()->company_reserve_bps);
    }

    public function test_month_page_shows_the_reserve_budget(): void
    {
        FinancePartner::create(['name' => 'Daniel', 'share_bps' => 5000, 'active' => true]);
        FinancePartner::create(['name' => 'Gabriel', 'share_bps' => 5000, 'active' => true]);

        $this->receive(100_000);

        $this->actingAs($this->staff)
            ->get(route('finance.months', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Guardar na empresa')
            ->assertSee('Reserva da empresa')
            ->assertSee('Distribuir pela participação')
            ->assertSee('data-confirm="Distribuir o lucro restante', false)
            ->assertSee('id="confirm-lightbox"', false)
            ->assertSee('vaifConfirm', false)
            ->assertDontSee('return confirm(', false);
    }

    private function receive(int $cents): void
    {
        BillingPayment::create([
            'prospect_id' => $this->prospect->id,
            'amount_cents' => $cents,
            'method' => PaymentMethod::Pix,
            'paid_at' => now()->toDateString(),
            'source' => PaymentSource::Manual,
        ]);
    }
}
