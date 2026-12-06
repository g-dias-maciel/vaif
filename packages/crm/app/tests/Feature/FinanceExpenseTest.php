<?php

namespace Tests\Feature;

use App\Enums\ContractPlan;
use App\Enums\ContractStatus;

use App\Enums\ProspectStatus;

use App\Enums\ExpenseCategory;
use App\Enums\ExpenseRecurrence;
use App\Enums\ExpenseStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentSource;
use App\Models\BillingExpense;
use App\Models\BillingInvoice;
use App\Models\BillingPayment;
use App\Models\Prospect;
use App\Models\ProspectContract;
use App\Models\User;
use App\Services\Finance\MonthlyFinanceReport;
use App\Services\Finance\RecurringExpenseGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $sales;

    private Prospect $prospect;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = User::create([
            'name' => 'Staff Finance',
            'email' => 'staff-expense@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_STAFF,
        ]);

        $this->sales = User::create([
            'name' => 'Sales Rep',
            'email' => 'sales-expense@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_SALES,
        ]);

        $this->prospect = Prospect::create([
            'name' => 'Cliente Despesas',
            'whatsapp_e164' => '+5511977776666',
            'source' => 'notion',
            'status' => ProspectStatus::Active,
            'stage_key' => 'ganho',
            'handoff_at' => now(),
        ]);
    }

    public function test_staff_can_create_an_expense_and_mark_it_paid(): void
    {
        $this->actingAs($this->staff)
            ->post(route('finance.expenses.store'), [
                'description' => 'Meta Ads',
                'vendor' => 'Meta',
                'category' => 'ads',
                'amount' => 2500,
                'competence_month' => now()->format('Y-m'),
                'due_date' => now()->addDays(5)->toDateString(),
                'status' => 'pending',
                'payment_method' => 'credit_card',
                'recurrence' => 'one_off',
                'notes' => 'Campanha de novembro',
            ])
            ->assertRedirect(route('finance.expenses.index', ['month' => now()->format('Y-m')]));

        $expense = BillingExpense::firstOrFail();

        $this->assertSame('Meta Ads', $expense->description);
        $this->assertSame(250_000, $expense->amount_cents);
        $this->assertSame(now()->startOfMonth()->toDateString(), $expense->competence_month->toDateString());
        $this->assertSame(ExpenseStatus::Pending, $expense->status);
        $this->assertSame($this->staff->id, $expense->created_by);

        $this->actingAs($this->staff)
            ->get(route('finance.expenses.index', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Meta Ads');

        $this->actingAs($this->staff)
            ->post(route('finance.expenses.paid', $expense))
            ->assertRedirect();

        $expense->refresh();

        $this->assertSame(ExpenseStatus::Paid, $expense->status);
        $this->assertSame(now()->toDateString(), $expense->paid_at->toDateString());
    }

    public function test_monthly_report_combines_invoices_payments_contracts_and_expenses(): void
    {
        $contract = $this->prospect->contracts()->create([
            'plan' => ContractPlan::Semestral,
            'monthly_value_cents' => 180_000,
            'total_value_cents' => 1_080_000,
            'start_date' => now()->startOfMonth()->toDateString(),
            'status' => ContractStatus::Active,
            'billing_mode' => 'pix',
            'payment_method' => 'pix',
        ]);

        $invoice = BillingInvoice::create([
            'number' => 'VAIF-2026-7001',
            'contract_id' => $contract->id,
            'prospect_id' => $this->prospect->id,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'amount_cents' => 100_000,
            'paid_cents' => 100_000,
            'status' => InvoiceStatus::Paid,
            'payment_method' => 'pix',
        ]);

        BillingPayment::create([
            'invoice_id' => $invoice->id,
            'contract_id' => $contract->id,
            'prospect_id' => $this->prospect->id,
            'amount_cents' => 100_000,
            'method' => PaymentMethod::Pix,
            'paid_at' => now()->toDateString(),
            'source' => PaymentSource::Manual,
        ]);

        BillingExpense::create([
            'description' => 'Salário',
            'category' => ExpenseCategory::Payroll,
            'amount_cents' => 20_000,
            'competence_month' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->toDateString(),
            'paid_at' => now()->toDateString(),
            'status' => ExpenseStatus::Paid,
        ]);

        BillingExpense::create([
            'description' => 'Ferramenta',
            'category' => ExpenseCategory::Software,
            'amount_cents' => 40_000,
            'competence_month' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => ExpenseStatus::Pending,
        ]);

        $summary = app(MonthlyFinanceReport::class)->summary(now());

        $this->assertSame(100_000, $summary['invoiced_cents']);
        $this->assertSame(100_000, $summary['received_cents']);
        $this->assertSame(60_000, $summary['expenses_cents']);
        $this->assertSame(20_000, $summary['expenses_paid_cents']);
        $this->assertSame(40_000, $summary['payables_cents']);
        $this->assertSame(0, $summary['overdue_payables_cents']);
        $this->assertSame(80_000, $summary['profit_cents']);
        $this->assertSame(80_000, $summary['saved_cents']);
        $this->assertSame(0, $summary['distributed_profit_cents']);
        $this->assertSame(400.0, $summary['roi_percent']);
        $this->assertSame(180_000, $summary['mrr_cents']);
        $this->assertSame(1, $summary['contracts_count']);

        $this->actingAs($this->staff)
            ->get(route('finance.months', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Lucro líquido')
            ->assertSee('Guardado')
            ->assertSee('Entradas')
            ->assertSee('Saídas')
            ->assertSee('Distribuição')
            ->assertSee('VAIF-2026-7001')
            ->assertSee('Salário')
            ->assertSee('Ferramenta');
    }

    public function test_recurring_expenses_are_cloned_once_per_month(): void
    {
        $expense = BillingExpense::create([
            'description' => 'Aluguel',
            'category' => ExpenseCategory::Office,
            'amount_cents' => 300_000,
            'competence_month' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->startOfMonth()->day(5)->toDateString(),
            'status' => ExpenseStatus::Pending,
            'recurrence' => ExpenseRecurrence::Monthly,
            'recurrence_key' => 'recurring-rent',
        ]);

        $through = now()->startOfMonth()->addMonthNoOverflow()->toDateString();

        $created = app(RecurringExpenseGenerator::class)
            ->generateThrough(\Carbon\Carbon::parse($through));

        $this->assertSame(1, $created);
        $this->assertSame(2, BillingExpense::where('recurrence_key', 'recurring-rent')->count());

        $next = BillingExpense::where('recurrence_key', 'recurring-rent')
            ->whereDate('competence_month', '!=', $expense->competence_month->toDateString())
            ->firstOrFail();

        $this->assertSame(now()->startOfMonth()->addMonthNoOverflow()->toDateString(), $next->competence_month->toDateString());
        $this->assertSame(ExpenseStatus::Pending, $next->status);
        $this->assertSame(300_000, $next->amount_cents);
        $this->assertSame(5, $next->due_date->day);

        $this->assertSame(0, app(RecurringExpenseGenerator::class)
            ->generateThrough(\Carbon\Carbon::parse($through)));
        $this->assertSame(2, BillingExpense::where('recurrence_key', 'recurring-rent')->count());
    }

    public function test_staff_can_copy_expenses_to_another_month(): void
    {
        $source = now()->startOfMonth();
        $target = $source->copy()->addMonthNoOverflow();

        $criativos = BillingExpense::create([
            'description' => 'Criativos',
            'category' => ExpenseCategory::Ads,
            'amount_cents' => 10_000,
            'competence_month' => $source->toDateString(),
            'due_date' => $source->copy()->day(5)->toDateString(),
            'paid_at' => $source->copy()->day(5)->toDateString(),
            'status' => ExpenseStatus::Paid,
            'payment_method' => PaymentMethod::Pix,
            'recurrence' => ExpenseRecurrence::OneOff,
        ]);

        BillingExpense::create([
            'description' => 'Canva',
            'category' => ExpenseCategory::Software,
            'amount_cents' => 5_000,
            'competence_month' => $source->toDateString(),
            'due_date' => $source->copy()->day(10)->toDateString(),
            'status' => ExpenseStatus::Pending,
            'recurrence' => ExpenseRecurrence::OneOff,
        ]);

        BillingExpense::create([
            'description' => 'Cancelada',
            'category' => ExpenseCategory::Other,
            'amount_cents' => 99_900,
            'competence_month' => $source->toDateString(),
            'due_date' => $source->copy()->day(15)->toDateString(),
            'status' => ExpenseStatus::Cancelled,
            'recurrence' => ExpenseRecurrence::OneOff,
        ]);

        $this->actingAs($this->staff)
            ->get(route('finance.expenses.copy', [
                'source' => $source->format('Y-m'),
                'target' => $target->format('Y-m'),
            ]))
            ->assertOk()
            ->assertSee('Copiar')
            ->assertSee('Criativos')
            ->assertDontSee('Cancelada');

        $this->actingAs($this->staff)
            ->post(route('finance.expenses.copy.store'), [
                'source' => $source->format('Y-m'),
                'target' => $target->format('Y-m'),
                'mark_monthly' => '1',
            ])
            ->assertRedirect(route('finance.expenses.index', ['month' => $target->format('Y-m')]));

        $copied = BillingExpense::whereDate('competence_month', $target->toDateString())->get();

        $this->assertCount(2, $copied);
        $this->assertSame(0, $copied->where('description', 'Cancelada')->count());

        $rent = $copied->firstWhere('description', 'Criativos');
        $this->assertNotNull($rent);
        $this->assertSame($criativos->id, $rent->copied_from_id);
        $this->assertSame(ExpenseStatus::Pending, $rent->status);
        $this->assertNull($rent->paid_at);
        $this->assertSame(ExpenseRecurrence::Monthly, $rent->recurrence);
        $this->assertNotNull($rent->recurrence_key);
        $this->assertSame($target->copy()->day(5)->toDateString(), $rent->due_date->toDateString());
        $this->assertStringContainsString('Copiado de', $rent->notes);

        $this->actingAs($this->staff)
            ->post(route('finance.expenses.copy.store'), [
                'source' => $source->format('Y-m'),
                'target' => $target->format('Y-m'),
                'mark_monthly' => '1',
            ])
            ->assertRedirect(route('finance.expenses.index', ['month' => $target->format('Y-m')]));

        $this->assertSame(2, BillingExpense::whereDate('competence_month', $target->toDateString())->count());
    }

    public function test_copy_rejects_the_same_month(): void
    {
        $month = now()->format('Y-m');

        $this->actingAs($this->staff)
            ->post(route('finance.expenses.copy.store'), [
                'source' => $month,
                'target' => $month,
            ])
            ->assertSessionHasErrors('target');
    }

    public function test_expenses_and_monthly_view_are_staff_only(): void
    {
        $this->actingAs($this->staff)->get(route('finance.expenses.index'))->assertOk();
        $this->actingAs($this->staff)->get(route('finance.months'))->assertOk();

        $this->actingAs($this->sales)->get(route('finance.expenses.index'))->assertForbidden();
        $this->actingAs($this->sales)->get(route('finance.months'))->assertForbidden();
    }

    public function test_expense_month_must_be_valid(): void
    {
        $this->actingAs($this->staff)
            ->post(route('finance.expenses.store'), [
                'description' => 'Inválida',
                'category' => 'other',
                'amount' => 100,
                'competence_month' => '2026-13',
                'due_date' => now()->toDateString(),
                'status' => 'pending',
                'recurrence' => 'one_off',
            ])
            ->assertSessionHasErrors('competence_month');

        $this->assertSame(0, BillingExpense::count());
    }
}
