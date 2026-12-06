<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\BillingInvoice;
use App\Models\Prospect;
use App\Models\ProspectContract;
use App\Services\Finance\InvoiceNotifier;
use App\Support\FinanceNavigation;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Staff-only financial profile for one client: contract, lifetime totals,
 * invoice/payment history and the last 12 months.
 */
class ClientController extends Controller
{
    public function show(Request $request, Prospect $prospect)
    {
        $prospect->load([
            'artist',
            'contracts' => fn ($query) => $query->with('artist')->orderByDesc('start_date'),
        ]);

        $contracts = $prospect->contracts;
        $activeContract = $contracts->firstWhere('status', ProspectContract::STATUS_ACTIVE);
        $currentContract = $activeContract ?? $contracts->first();

        $invoices = $prospect->invoices()->get();
        $payments = $prospect->payments()->with('invoice')->get();

        $activeInvoices = $invoices->where('status', '!=', BillingInvoice::STATUS_CANCELLED);
        $openInvoices = $invoices->filter(fn (BillingInvoice $invoice) => in_array($invoice->status, [
            BillingInvoice::STATUS_DRAFT,
            BillingInvoice::STATUS_SENT,
            BillingInvoice::STATUS_OVERDUE,
        ], true));
        $overdueInvoices = $invoices->filter(fn (BillingInvoice $invoice) => $invoice->isOverdue());

        $paymentsTotal = (int) $payments->sum('amount_cents');
        $invoicedTotal = (int) $activeInvoices->sum('amount_cents');
        $openBalance = (int) $openInvoices->sum(fn (BillingInvoice $invoice) => $invoice->balanceCents());
        $overdueTotal = (int) $overdueInvoices->sum(fn (BillingInvoice $invoice) => $invoice->balanceCents());

        $paymentCount = $payments->count();
        $invoiceCount = $activeInvoices->count();
        $averageTicket = $paymentCount > 0 ? intdiv($paymentsTotal, $paymentCount) : 0;

        $mrr = (int) ($activeContract?->monthly_value_cents ?? 0);

        $tenureDates = collect([
            $contracts->min('start_date'),
            $activeInvoices->min('period_start'),
            $payments->min('paid_at'),
        ])
            ->filter()
            ->map(fn ($date) => Carbon::parse((string) $date))
            ->sort()
            ->values();

        $tenureStart = $tenureDates->first();
        $tenureMonths = $tenureStart !== null
            ? max(0, (int) $tenureStart->diffInMonths(now()))
            : null;

        $months = collect(range(0, 11))->map(function (int $offset) use ($invoices, $payments): array {
            $month = now()->startOfMonth()->subMonths($offset);
            $key = $month->format('Y-m');

            $monthInvoices = $invoices->filter(
                fn (BillingInvoice $invoice) => $invoice->status !== BillingInvoice::STATUS_CANCELLED
                    && $invoice->period_start?->format('Y-m') === $key
            );

            $invoiced = (int) $monthInvoices->sum('amount_cents');
            $received = (int) $payments
                ->filter(fn ($payment) => $payment->paid_at?->format('Y-m') === $key)
                ->sum('amount_cents');
            $balance = (int) $monthInvoices
                ->filter(fn (BillingInvoice $invoice) => in_array($invoice->status, [
                    BillingInvoice::STATUS_DRAFT,
                    BillingInvoice::STATUS_SENT,
                    BillingInvoice::STATUS_OVERDUE,
                ], true))
                ->sum(fn (BillingInvoice $invoice) => $invoice->balanceCents());

            return [
                'month' => $month,
                'label' => $month->format('m/Y'),
                'invoiced' => $invoiced,
                'received' => $received,
                'balance' => $balance,
            ];
        });

        return view('finance.clients.show', [
            'prospect' => $prospect,
            'contracts' => $contracts,
            'activeContract' => $activeContract,
            'currentContract' => $currentContract,
            'invoices' => $invoices,
            'payments' => $payments,
            'paymentsTotal' => $paymentsTotal,
            'invoicedTotal' => $invoicedTotal,
            'paidTotal' => (int) $activeInvoices->sum('paid_cents'),
            'openBalance' => $openBalance,
            'openCount' => $openInvoices->count(),
            'overdueTotal' => $overdueTotal,
            'overdueCount' => $overdueInvoices->count(),
            'oldestOverdue' => $overdueInvoices->sortBy('due_date')->first(),
            'overdueInvoices' => $overdueInvoices,
            'paymentCount' => $paymentCount,
            'invoiceCount' => $invoiceCount,
            'averageTicket' => $averageTicket,
            'mrr' => $mrr,
            'tenureStart' => $tenureStart,
            'tenureMonths' => $tenureMonths,
            'tenureLabel' => $this->tenureLabel($tenureMonths),
            'months' => $months,
        ]);
    }

    /**
     * Delete a client that never had any financial history. Invoices and
     * payments are protected: a client with either cannot be deleted (that is
     * accounting history), so the action is refused with an explanation.
     */
    public function destroy(Request $request, Prospect $prospect): RedirectResponse
    {
        $hasFinancialHistory = $prospect->invoices()->exists() || $prospect->payments()->exists();

        if ($hasFinancialHistory) {
            return redirect()
                ->to(FinanceNavigation::backUrl($request->input('return_to'), route('finance.clients.show', $prospect)))
                ->with('error', 'Não é possível excluir: o cliente tem histórico financeiro (faturas ou pagamentos). Cancele as cobranças ou arquive o cliente.');
        }

        $name = $prospect->name;

        DB::transaction(function () use ($prospect): void {
            // Contracts, payments and activities cascade; team events are unlinked.
            $prospect->delete();
        });

        return redirect()
            ->to(FinanceNavigation::backUrl($request->input('return_to'), route('finance.clients')))
            ->with('status', 'Cliente '.$name.' excluído.');
    }

    public function remind(Request $request, Prospect $prospect, InvoiceNotifier $notifier): RedirectResponse
    {
        $invoices = $prospect->invoices()->overdue()->get();

        if ($invoices->isEmpty()) {
            return redirect()
                ->to(FinanceNavigation::backUrl($request->input('return_to'), route('finance.clients.show', $prospect)))
                ->with('status', 'Nenhuma cobrança atrasada para este cliente.');
        }

        $sent = 0;
        $failed = 0;

        foreach ($invoices as $invoice) {
            $notifier->sendReminder($invoice) ? $sent++ : $failed++;
        }

        return redirect()
            ->to(FinanceNavigation::backUrl($request->input('return_to'), route('finance.clients.show', $prospect)))
            ->with(
                $failed > 0 ? 'error' : 'status',
                $sent.' cobrança(s) de atraso enviada(s).'.($failed > 0 ? ' '.$failed.' falharam.' : ''),
            );
    }

    private function tenureLabel(?int $months): string
    {
        if ($months === null) {
            return '—';
        }

        if ($months < 1) {
            return 'menos de 1 mês';
        }

        if ($months < 12) {
            return $months.' '.($months === 1 ? 'mês' : 'meses');
        }

        $years = intdiv($months, 12);
        $rest = $months % 12;

        $label = $years.' '.($years === 1 ? 'ano' : 'anos');

        if ($rest > 0) {
            $label .= ' e '.$rest.' '.($rest === 1 ? 'mês' : 'meses');
        }

        return $label;
    }
}
