<?php

namespace App\Http\Controllers\Finance;

use App\Enums\ExpenseStatus;
use App\Http\Controllers\Controller;
use App\Models\BillingExpense;
use App\Models\BillingSetting;
use App\Models\FinanceDistribution;
use App\Models\FinanceMonth;
use App\Models\FinancePartner;
use App\Services\Finance\FinanceLedger;
use App\Services\Finance\MonthlyFinanceReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Throwable;

class MonthlyController extends Controller
{
    public function index(Request $request, MonthlyFinanceReport $report, FinanceLedger $ledger)
    {
        $value = (string) $request->input('month', now()->format('Y-m'));

        try {
            $month = Carbon::createFromFormat('Y-m', $value)->startOfMonth();
        } catch (Throwable) {
            $month = now()->startOfMonth();
        }

        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $expenses = BillingExpense::query()
            ->with('payer')
            ->whereBetween('competence_month', [$start->toDateString(), $end->toDateString()])
            ->where('status', '!=', ExpenseStatus::Cancelled)
            ->orderBy('due_date')
            ->orderBy('description')
            ->get();

        $partners = FinancePartner::query()
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $distributions = FinanceDistribution::query()
            ->with('partner')
            ->whereBetween('competence_month', [$start->toDateString(), $end->toDateString()])
            ->get();

        $reimbursementIds = $distributions
            ->where('kind', FinanceDistribution::KIND_REIMBURSEMENT)
            ->pluck('id')
            ->all();

        $unreimbursed = BillingExpense::query()
            ->where('status', ExpenseStatus::Paid)
            ->whereNotNull('paid_by_partner_id')
            ->where(function ($query) use ($reimbursementIds): void {
                $query->whereNull('reimbursed_at');

                if ($reimbursementIds !== []) {
                    $query->orWhereIn('reimbursed_distribution_id', $reimbursementIds);
                }
            })
            ->orderBy('paid_at')
            ->orderBy('description')
            ->get()
            ->groupBy('paid_by_partner_id');

        $monthRow = FinanceMonth::query()
            ->whereDate('month', $start->toDateString())
            ->first();
        $savedOverride = $monthRow?->saved_cents;

        $summary = $report->summary($month);
        $setting = BillingSetting::current();
        $reserveOverride = $monthRow?->reserve_cents;
        $reserveCents = $reserveOverride
            ?? (int) round(max(0, (int) $summary['profit_cents']) * $setting->companyReserveBps() / 10000);

        return view('finance.month', [
            'month' => $month,
            'summary' => $summary,
            'entries' => $ledger->entriesForMonth($month),
            'expenses' => $expenses,
            'partners' => $partners,
            'distributions' => $distributions,
            'unreimbursed' => $unreimbursed,
            'savedOverride' => $savedOverride,
            'reserveCents' => max(0, $reserveCents),
            'reservePercent' => $setting->companyReservePercent(),
            'reserveOverride' => $reserveOverride !== null,
        ]);
    }
}
