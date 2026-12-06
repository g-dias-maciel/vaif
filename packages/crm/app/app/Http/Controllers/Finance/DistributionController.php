<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\BillingSetting;
use App\Models\FinanceMonth;
use App\Models\FinancePartner;
use App\Services\Finance\DistributionRecorder;
use App\Services\Finance\MonthlyFinanceReport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Throwable;

class DistributionController extends Controller
{
    public function store(
        Request $request,
        DistributionRecorder $recorder,
        MonthlyFinanceReport $report,
    ): RedirectResponse {
        $data = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'action' => ['nullable', Rule::in(['manual', 'auto'])],
            'reserve' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'distributions' => ['nullable', 'array'],
            'distributions.*.profit' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'distributions.*.expense_ids' => ['nullable', 'array'],
            'distributions.*.expense_ids.*' => ['uuid', 'exists:billing_expenses,id'],
            'distributions.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $month = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();
        } catch (Throwable) {
            return back()->withErrors(['month' => 'Mês inválido.']);
        }

        $profit = max(0, (int) $report->summary($month)['profit_cents']);
        $reserve = array_key_exists('reserve', $data)
            ? (int) round(((float) $data['reserve']) * 100)
            : (FinanceMonth::reserveFor($month)
                ?? (int) round($profit * BillingSetting::current()->companyReserveBps() / 10000));

        if ($reserve > $profit) {
            return back()->withErrors([
                'reserve' => 'A reserva não pode ser maior que o lucro do mês ('
                    .'R$ '.number_format($profit / 100, 2, ',', '.').').',
            ]);
        }

        $posted = (array) ($data['distributions'] ?? []);
        $expensesByPartner = [];
        $notesByPartner = [];

        foreach ($posted as $partnerId => $row) {
            $expensesByPartner[$partnerId] = array_values(array_filter(
                (array) ($row['expense_ids'] ?? []),
                fn ($id) => is_string($id) && $id !== '',
            ));
            $notesByPartner[$partnerId] = $row['notes'] ?? null;
        }

        if (($data['action'] ?? 'manual') === 'auto') {
            $partners = FinancePartner::query()->where('active', true)->get();

            if ($partners->isEmpty() || $partners->sum('share_bps') <= 0) {
                return back()->withErrors([
                    'distributions' => 'Cadastre a participação dos sócios ativos antes de distribuir.',
                ]);
            }

            if ($partners->sum('share_bps') > 10000) {
                return back()->withErrors([
                    'distributions' => 'A soma das participações dos sócios passa de 100%.',
                ]);
            }

            $allocations = $this->allocate(max(0, $profit - $reserve), $partners);

            $rows = [];

            foreach ($partners as $partner) {
                $rows[$partner->id] = [
                    'profit_cents' => $allocations[$partner->id] ?? 0,
                    'expense_ids' => $expensesByPartner[$partner->id] ?? [],
                    'notes' => $notesByPartner[$partner->id] ?? null,
                ];
            }
        } else {
            $rows = [];

            foreach ($posted as $partnerId => $row) {
                $rows[$partnerId] = [
                    'profit_cents' => (int) round(((float) ($row['profit'] ?? 0)) * 100),
                    'expense_ids' => $expensesByPartner[$partnerId] ?? [],
                    'notes' => $notesByPartner[$partnerId] ?? null,
                ];
            }
        }

        FinanceMonth::updateOrCreate(
            ['month' => $month->toDateString()],
            ['reserve_cents' => $reserve],
        );

        $recorder->saveMonth($month, $rows, $request->user());

        $message = 'Distribuição de '.$month->format('m/Y').' salva.';

        if ($reserve > 0) {
            $message .= ' Reserva da empresa: R$ '.number_format($reserve / 100, 2, ',', '.').'.';
        }

        return redirect()
            ->route('finance.months', ['month' => $month->format('Y-m')])
            ->with('status', $message);
    }

    /**
     * Split `$amountCents` by each partner's share of the active total, giving
     * rounding cents to the largest remainders so the split is exact.
     *
     * @param  Collection<int, FinancePartner>  $partners
     * @return array<string, int>
     */
    private function allocate(int $amountCents, Collection $partners): array
    {
        $amountCents = max(0, $amountCents);
        $totalBps = (int) $partners->sum('share_bps');

        if ($totalBps <= 0 || $amountCents === 0) {
            return $partners->mapWithKeys(fn (FinancePartner $partner): array => [$partner->id => 0])->all();
        }

        // Shares below 100% leave the remainder in the company.
        $allocatable = intdiv($amountCents * min($totalBps, 10000), 10000);
        $rows = [];
        $allocated = 0;

        foreach ($partners as $partner) {
            $numerator = max(0, (int) $partner->share_bps) * $allocatable;
            $base = intdiv($numerator, $totalBps);

            $rows[$partner->id] = [
                'cents' => $base,
                'remainder' => $numerator % $totalBps,
            ];

            $allocated += $base;
        }

        $left = $allocatable - $allocated;
        uasort($rows, fn (array $a, array $b): int => $b['remainder'] <=> $a['remainder']);

        foreach ($rows as &$row) {
            if ($left <= 0) {
                break;
            }

            $row['cents']++;
            $left--;
        }
        unset($row);

        return array_map(fn (array $row): int => $row['cents'], $rows);
    }
}
