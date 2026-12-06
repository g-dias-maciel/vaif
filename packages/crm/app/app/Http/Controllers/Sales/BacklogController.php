<?php

namespace App\Http\Controllers\Sales;

use App\Enums\ReactivationStatus;

use App\Enums\ProspectStatus;

use App\Enums\CallOutcome;
use App\Http\Controllers\Controller;
use App\Models\Prospect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The reactivation pool: backlog and archived leads (including no-shows) that
 * we want to bring back into the pipeline instead of letting them rot.
 */
class BacklogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Prospect::class);

        $query = Prospect::whereIn('status', [ProspectStatus::Backlog->value, ProspectStatus::Archived->value])
            ->with(['owner', 'stage', 'activeContract']);

        if ($band = $request->query('band')) {
            $query->where('revenue_band', $band);
        }

        if ($source = $request->query('source')) {
            $query->where('source', $source);
        }

        if ($outcome = $request->query('outcome')) {
            $query->where('call_outcome', $outcome);
        }

        if ($request->boolean('booked')) {
            $query->whereNotNull('booked_call_at');
        }

        if ($request->boolean('with_revenue')) {
            $query->whereNotNull('revenue_monthly_cents');
        }

        if ($q = trim((string) $request->query('q'))) {
            $needle = '%'.mb_strtolower($q).'%';

            $query->where(function ($where) use ($needle) {
                $where->whereRaw('lower(name) like ?', [$needle])
                    ->orWhereRaw('lower(instagram) like ?', [$needle]);
            });
        }

        $prospects = $query
            ->orderByRaw("case revenue_band
                when 'full_service' then 1
                when 'retainer' then 2
                when 'entry' then 3
                when 'nurture' then 4
                else 5 end")
            ->orderByRaw('booked_call_at is null')
            ->orderByDesc('booked_call_at')
            ->orderByDesc('revenue_monthly_cents')
            ->limit(300)
            ->get();

        $sources = Prospect::whereIn('status', [ProspectStatus::Backlog->value, ProspectStatus::Archived->value])
            ->select('source')
            ->distinct()
            ->orderBy('source')
            ->pluck('source');

        $bands = Prospect::bandLabels();
        $outcomes = [
            CallOutcome::NoShow->value => CallOutcome::NoShow->label(),
            CallOutcome::Cancelled->value => CallOutcome::Cancelled->label(),
            CallOutcome::Rescheduled->value => CallOutcome::Rescheduled->label(),
        ];

        return view('sales.backlog', compact('prospects', 'sources', 'bands', 'outcomes'));
    }

    public function promote(Request $request, Prospect $prospect): RedirectResponse
    {
        Gate::authorize('update', $prospect);

        if (! $prospect->isBacklog() && ! $prospect->isArchived()) {
            return back()->with('error', 'Este prospect não está na reativação.');
        }

        $from = $prospect->status;

        $prospect->update([
            'status' => ProspectStatus::Active,
            'stage_key' => 'novo',
            'reactivation_status' => ReactivationStatus::Reactivated,
            'next_action_at' => now()->addDay(),
            'owner_id' => $prospect->owner_id ?? $request->user()->id,
        ]);

        $prospect->activities()->create([
            'user_id' => $request->user()->id,
            'type' => 'stage_change',
            'title' => 'Reativado para o pipeline',
            'metadata' => [
                'from' => $from,
                'to' => 'novo',
            ],
            'completed_at' => now(),
        ]);

        return back()->with('status', $prospect->name.' foi reativado no pipeline.');
    }
}
