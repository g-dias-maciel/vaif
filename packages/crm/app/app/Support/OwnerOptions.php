<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The staff/sales users a lead can be assigned to. Resolved once per request
 * (scoped binding) so partials never re-query it per row.
 */
final class OwnerOptions
{
    /** @var Collection<int, User>|null */
    private ?Collection $owners = null;

    /**
     * @return Collection<int, User>
     */
    public function all(): Collection
    {
        return $this->owners ??= User::query()
            ->whereIn('role', [User::ROLE_SALES, User::ROLE_STAFF])
            ->orderBy('name')
            ->get();
    }
}
