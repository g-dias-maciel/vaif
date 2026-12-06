<?php

namespace App\Http\Controllers\Sales;

use App\Enums\CallOutcome;
use App\Http\Controllers\Controller;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Sales cockpit: an action queue for the day, not a vanity dashboard.
 *
 * The funnel books meetings automatically (calculadora), so the manager's job
 * is to work the queue: confirm today's calls, recover no-shows, chase
 * follow-ups, unstick late deals and reactivate cold leads.
 */
class SalesDashboardController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Prospect::class);

        $callsToday = Prospect::dueCalls(2)->count();
        $noShows = Prospect::where('call_outcome', CallOutcome::NoShow->value)->count();
        $proposals = Prospect::active()->where('stage_key', 'proposta')->count();
        $owners = User::whereIn('role', [User::ROLE_SALES, User::ROLE_STAFF])->orderBy('name')->get();

        $today = Prospect::dueCalls(2)->with(['stage', 'owner', 'activeContract'])->limit(40)->get();
        $awaiting = Prospect::awaitingOutcome()->with(['stage', 'owner', 'activeContract'])->limit(40)->get();
        $followUps = Prospect::dueFollowUps()->with(['stage', 'owner', 'activeContract'])->limit(40)->get();
        $stuck = Prospect::stuck()->with(['stage', 'owner', 'activeContract'])->limit(40)->get();
        $reactivation = Prospect::cold()->with(['owner', 'activeContract'])->limit(40)->get();

        $queues = [
            [
                'key' => 'today',
                'title' => 'Hoje e amanhã',
                'hint' => 'Calls marcadas. Confirme, remarque ou registre o comparecimento.',
                'items' => $today,
                'action' => 'call',
            ],
            [
                'key' => 'awaiting',
                'title' => 'Sem resultado',
                'hint' => 'O horário já passou e ninguém registrou o que aconteceu.',
                'items' => $awaiting,
                'action' => 'call',
            ],
            [
                'key' => 'followups',
                'title' => 'Follow-up',
                'hint' => 'Próxima ação vencida. Segunda tentativa e retomada.',
                'items' => $followUps,
                'action' => 'follow',
            ],
            [
                'key' => 'stuck',
                'title' => 'Emperrados',
                'hint' => 'Parados em fase avançada sem movimento. Precisam de um impulso.',
                'items' => $stuck,
                'action' => 'follow',
            ],
            [
                'key' => 'reactivation',
                'title' => 'Reativação',
                'hint' => 'Backlog e leads frios para reativar.',
                'items' => $reactivation,
                'action' => 'reactivate',
            ],
        ];

        return view('sales.dashboard', compact(
            'callsToday',
            'noShows',
            'proposals',
            'owners',
            'queues',
        ));
    }
}
