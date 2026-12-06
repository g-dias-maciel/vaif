<?php

namespace App\Queries\Finance;

use App\Enums\ContractStatus;
use App\Enums\ProspectStatus;
use App\Models\Prospect;
use App\Models\ProspectContract;
use Illuminate\Database\Eloquent\Builder;

/**
 * Single source for the two client lists finance shows: active clients
 * (an active contract, or a lead with no contract yet) and former clients
 * (an ended/churned contract and no active one).
 */
final class ClientQuery
{
    public function active(): Builder
    {
        return Prospect::query()
            ->where('status', ProspectStatus::Active->value)
            ->where(function (Builder $inner): void {
                $inner->whereHas('contracts', fn (Builder $query) => $this->whereActive($query))
                    ->orWhereDoesntHave('contracts');
            });
    }

    public function former(): Builder
    {
        return Prospect::query()
            ->whereHas('contracts', fn (Builder $query) => $query->whereIn('status', [
                ContractStatus::Ended->value,
                ContractStatus::Churned->value,
            ]))
            ->whereDoesntHave('contracts', fn (Builder $query) => $this->whereActive($query));
    }

    /**
     * Active leads with no contract at all.
     */
    public function activeWithoutAnyContract(): Builder
    {
        return Prospect::query()
            ->where('status', ProspectStatus::Active->value)
            ->whereDoesntHave('contracts');
    }

    /**
     * Active leads without an active contract (they may have a former one).
     */
    public function activeWithoutActiveContract(): Builder
    {
        return Prospect::query()
            ->where('status', ProspectStatus::Active->value)
            ->whereDoesntHave('contracts', fn (Builder $query) => $this->whereActive($query));
    }

    public function mrrCents(): int
    {
        return (int) ProspectContract::query()
            ->where('status', ContractStatus::Active->value)
            ->sum('monthly_value_cents');
    }

    private function whereActive(Builder $query): void
    {
        $query->where('status', ContractStatus::Active->value);
    }
}
