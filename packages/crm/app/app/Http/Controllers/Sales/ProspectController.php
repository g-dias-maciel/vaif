<?php

namespace App\Http\Controllers\Sales;

use App\Enums\CallOutcome;
use App\Enums\ProspectStatus;
use App\Enums\ReactivationStatus;
use App\Enums\StageKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\HandoffRequest;
use App\Http\Requests\Sales\StoreActivityRequest;
use App\Http\Requests\Sales\StoreProspectRequest;
use App\Http\Requests\Sales\UpdateProspectRequest;
use App\Http\Requests\Sales\UpdateStageRequest;
use App\Models\Campaign;
use App\Models\Prospect;
use App\Models\ProspectActivity;
use App\Models\ProspectStage;
use App\Models\User;
use App\Services\Sales\ProspectHandoffService;
use App\Services\Sales\OutreachDrafter;
use App\Services\Sales\StageTransitioner;
use App\Services\WahaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProspectController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Prospect::class);

        $view = $request->query('view') === 'list' ? 'list' : 'kanban';
        $status = (string) $request->query('status', ProspectStatus::Active->value);
        $validStatuses = [ProspectStatus::Active->value, ProspectStatus::Backlog->value, ProspectStatus::Archived->value];

        if (! in_array($status, $validStatuses, true)) {
            $status = ProspectStatus::Active->value;
        }

        $query = Prospect::query()
            ->with(['stage', 'owner', 'campaign', 'activeContract'])
            ->where('status', $status);

        if ($stage = $request->query('stage')) {
            $query->where('stage_key', $stage);
        }

        if ($band = $request->query('band')) {
            $query->where('revenue_band', $band);
        }

        if ($owner = $request->query('owner')) {
            $query->where('owner_id', $owner);
        }

        if ($q = trim((string) $request->query('q'))) {
            $needle = '%'.mb_strtolower($q).'%';
            $digits = (string) preg_replace('/\D+/', '', $q);

            $query->where(function ($where) use ($needle, $digits) {
                $where->whereRaw('lower(name) like ?', [$needle])
                    ->orWhereRaw('lower(instagram) like ?', [$needle]);

                if ($digits !== '') {
                    $where->orWhere('whatsapp_e164', 'like', '%'.$digits.'%');
                }
            });
        }

        $prospects = $query->orderByDesc('updated_at')->limit(400)->get();
        $stages = ProspectStage::orderBy('sort_order')->get();
        $owners = User::whereIn('role', [User::ROLE_SALES, User::ROLE_STAFF])->orderBy('name')->get();
        $bands = Prospect::bandLabels();

        // Kanban columns: open stages, with the won stage ("Adquirido")
        // rendered last so signed leads stay visible before Finance.
        $columns = $stages
            ->filter(fn (ProspectStage $stage) => $stage->is_open || $stage->is_won)
            ->sortBy(fn (ProspectStage $stage) => ($stage->is_won ? 1 : 0) * 1000 + $stage->sort_order)
            ->values();
        $grouped = $prospects->groupBy(fn (Prospect $p) => $p->stage_key?->value);

        return view('sales.pipeline', compact(
            'prospects',
            'stages',
            'owners',
            'bands',
            'status',
            'view',
            'columns',
            'grouped',
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Prospect::class);

        return view('sales.prospects.form', [
            'prospect' => new Prospect,
            'owners' => $this->ownersFor($request),
            'campaigns' => Campaign::orderBy('name')->get(),
            'stages' => ProspectStage::orderBy('sort_order')->get(),
        ]);
    }

    public function store(StoreProspectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Prospect::class);

        $data = $request->validated();
        $requestedOwner = $data['owner_id'] ?? null;

        if ($request->user()->isSales()
            && $requestedOwner !== null
            && (int) $requestedOwner !== (int) $request->user()->id) {
            return back()
                ->withErrors(['owner_id' => 'Você só pode atribuir prospects a si mesmo.'])
                ->withInput();
        }

        $prospect = new Prospect;
        $this->fillFromData($prospect, $data, $requestedOwner ?? $request->user()->id);
        $prospect->status = ProspectStatus::Active;
        $prospect->stage_key = 'novo';
        $prospect->source = $data['source'] ?? 'manual';

        if ($prospect->next_action_at === null) {
            $prospect->next_action_at = now()->addDay();
        }

        $prospect->save();

        $prospect->activities()->create([
            'user_id' => $request->user()->id,
            'type' => ProspectActivity::TYPE_NOTE,
            'title' => 'Prospect criado manualmente',
            'completed_at' => now(),
        ]);

        return redirect()
            ->route('sales.prospects.show', $prospect)
            ->with('status', 'Prospect criado.');
    }

    public function show(Prospect $prospect): View
    {
        Gate::authorize('view', $prospect);

        $prospect->load([
            'stage',
            'owner',
            'campaign',
            'contracts',
            'activities' => fn ($query) => $query->with('user')->orderByDesc('created_at'),
        ]);

        $stages = ProspectStage::orderBy('sort_order')->get();

        return view('sales.prospects.show', compact('prospect', 'stages'));
    }

    public function edit(Request $request, Prospect $prospect): View
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        return view('sales.prospects.form', [
            'prospect' => $prospect,
            'owners' => $this->ownersFor($request),
            'campaigns' => Campaign::orderBy('name')->get(),
            'stages' => ProspectStage::orderBy('sort_order')->get(),
        ]);
    }

    public function update(UpdateProspectRequest $request, Prospect $prospect): RedirectResponse
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        $data = $request->validated();

        if ($request->user()->isSales()) {
            $requestedOwner = $data['owner_id'] ?? null;

            if ($requestedOwner !== null && (int) $requestedOwner !== (int) $request->user()->id) {
                return back()
                    ->withErrors(['owner_id' => 'Você só pode atribuir prospects a si mesmo.'])
                    ->withInput();
            }
        }

        $ownerId = array_key_exists('owner_id', $data) && $data['owner_id'] !== null
            ? (int) $data['owner_id']
            : ($request->user()->isStaff() ? null : ($prospect->owner_id ?? $request->user()->id));

        $this->fillFromData($prospect, $data, $ownerId);

        if (! empty($data['source'])) {
            $prospect->source = $data['source'];
        }

        $prospect->save();

        return redirect()
            ->route('sales.prospects.show', $prospect)
            ->with('status', 'Prospect atualizado.');
    }

    public function updateStage(UpdateStageRequest $request, Prospect $prospect, StageTransitioner $transitioner): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        $data = $request->validated();
        $to = StageKey::from($data['stage_key']);

        $moved = $transitioner->move(
            $prospect,
            $to,
            $data['lost_reason'] ?? null,
            $data['note'] ?? null,
            $request->user(),
        );

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'stage_key' => $to->value, 'unchanged' => ! $moved]);
        }

        if (! $moved) {
            return back()->with('status', 'O prospect já está neste estágio.');
        }

        $label = ProspectStage::whereKey($to->value)->value('label_pt') ?? $to->value;

        return back()->with('status', 'Estágio atualizado para '.$label.'.');
    }

    public function updateNextAction(Request $request, Prospect $prospect): RedirectResponse
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        $data = $request->validate([
            'next_action_at' => ['nullable', 'date'],
            'next_action_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $prospect->update($data);

        $prospect->activities()->create([
            'user_id' => $request->user()->id,
            'type' => ProspectActivity::TYPE_NOTE,
            'title' => 'Próxima ação atualizada',
            'body' => $data['next_action_note'] ?? null,
            'completed_at' => now(),
        ]);

        return back()->with('status', 'Próxima ação atualizada.');
    }

    public function storeActivity(StoreActivityRequest $request, Prospect $prospect): RedirectResponse
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        $data = $request->validated();
        $isTask = $data['type'] === ProspectActivity::TYPE_TASK;

        $prospect->activities()->create([
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'completed_at' => $isTask ? null : now(),
        ]);

        if (in_array($data['type'], [ProspectActivity::TYPE_CALL, ProspectActivity::TYPE_WHATSAPP], true)) {
            $prospect->update(['last_contact_at' => now()]);
        }

        return back()->with('status', 'Atividade registrada.');
    }

    /**
     * Record what happened to a booked call (attended / no-show / etc.).
     */
    public function recordOutcome(Request $request, Prospect $prospect): RedirectResponse
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        $data = $request->validate([
            'outcome' => ['required', 'in:attended,no_show,rescheduled,cancelled'],
        ]);

        $outcome = CallOutcome::from($data['outcome']);
        $attributes = [
            'call_outcome' => $outcome->value,
            'call_outcome_at' => now(),
        ];

        $title = match ($outcome) {
            CallOutcome::Attended => 'Call realizada',
            CallOutcome::NoShow => 'Não compareceu — enviado para reativação',
            CallOutcome::Rescheduled => 'Call reagendada',
            default => 'Call cancelada',
        };

        if ($outcome === CallOutcome::Attended) {
            $attributes['stage_key'] = 'call_realizada';
            $attributes['last_contact_at'] = now();
            $attributes['next_action_at'] = now()->addDay();
        } elseif ($outcome === CallOutcome::NoShow) {
            $attributes['status'] = ProspectStatus::Backlog;
            $attributes['reactivation_status'] = ReactivationStatus::Queued;
            $attributes['next_action_at'] = now()->addDays(2);
        } elseif ($outcome === CallOutcome::Rescheduled) {
            $attributes['next_action_at'] = now()->addDays(2);
        } else {
            $attributes['next_action_at'] = now()->addDays(3);
        }

        $prospect->update($attributes);

        $prospect->activities()->create([
            'user_id' => $request->user()->id,
            'type' => ProspectActivity::TYPE_STAGE_CHANGE,
            'title' => $title,
            'metadata' => ['outcome' => $outcome->value],
            'completed_at' => now(),
        ]);

        return back()->with('status', 'Resultado registrado: '.($prospect->fresh()->callOutcomeLabel() ?? 'ok').'.');
    }

    /**
     * Check WAHA's default (sales) session for an existing conversation, so we
     * only ever message numbers we already talked to. Never auto-sends.
     */
    public function checkChat(Request $request, Prospect $prospect, WahaService $waha): RedirectResponse
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        $session = (string) config('crm.sales_whatsapp_session', 'default');
        $result = $waha->sessionHasConversation($session, (string) $prospect->whatsapp_e164);

        if ($result === true) {
            if ($prospect->chat_started_at === null) {
                $prospect->update(['chat_started_at' => now()]);
            }

            return back()->with('status', 'Conversa encontrada no WhatsApp — contato liberado.');
        }

        if ($result === false) {
            return back()->with('status', 'Nenhuma conversa encontrada. Abra o contato manualmente para não arriscar bloqueio.');
        }

        return back()->with('status', 'Não consegui verificar agora. Marque manualmente se já conversou com este lead.');
    }

    /**
     * Suggest-only outreach draft. Staff can rotate the suggestion, edit it
     * and — only when the number already has a WhatsApp thread — send it
     * through WAHA from here.
     */
    public function draft(Request $request, Prospect $prospect, OutreachDrafter $drafter): View
    {
        Gate::authorize('view', $prospect);

        $kind = (string) $request->query('kind', OutreachDrafter::REACTIVATION);

        if (! in_array($kind, OutreachDrafter::KINDS, true)) {
            $kind = OutreachDrafter::REACTIVATION;
        }

        $variant = max(0, (int) $request->query('variant', 0));

        return view('sales.draft', [
            'prospect' => $prospect,
            'kind' => $kind,
            'variant' => $variant,
            'message' => $drafter->suggest($prospect, $kind, $variant),
            'chatStarted' => $prospect->hasChatStarted(),
        ]);
    }

    /**
     * Send a reviewed suggestion through the sales WAHA session. Refuses
     * unless WAHA confirms a conversation already exists with the number:
     * cold outbound is the main ban risk.
     */
    public function sendDraft(Request $request, Prospect $prospect, WahaService $waha): RedirectResponse
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'kind' => ['nullable', 'string', 'in:'.implode(',', OutreachDrafter::KINDS)],
            'variant' => ['nullable', 'integer', 'min:0'],
        ]);

        $kind = $data['kind'] ?? OutreachDrafter::REACTIVATION;
        $variant = (int) ($data['variant'] ?? 0);
        $params = ['prospect' => $prospect, 'kind' => $kind];

        if ($variant > 0) {
            $params['variant'] = $variant;
        }

        $back = redirect()->route('sales.prospects.draft', $params);

        if (! $prospect->hasChatStarted()) {
            return $back->with('error', 'Este número ainda não tem conversa no WhatsApp. Use "Ver conversa" antes de enviar, para não arriscar bloqueio.');
        }

        $session = (string) config('crm.sales_whatsapp_session', 'default');
        $digits = preg_replace('/\D+/', '', (string) $prospect->whatsapp_e164) ?? '';

        if ($session === '' || $digits === '') {
            return $back->with('error', 'Número de WhatsApp inválido para este lead.');
        }

        if ($waha->sessionHasConversation($session, $digits) !== true) {
            return $back->with('error', 'Nenhuma conversa encontrada no WhatsApp. Abra o contato manualmente para não arriscar bloqueio.');
        }

        if (! $waha->sendTextToSession($session, $digits.'@c.us', $data['message'])) {
            return $back->with('error', 'Não foi possível enviar pelo WhatsApp agora. Tente novamente.');
        }

        $prospect->forceFill([
            'chat_started_at' => $prospect->chat_started_at ?? now(),
            'last_contact_at' => now(),
        ])->save();

        $prospect->activities()->create([
            'user_id' => $request->user()->id,
            'type' => ProspectActivity::TYPE_WHATSAPP,
            'title' => 'Mensagem enviada pelo WhatsApp',
            'body' => $data['message'],
            'metadata' => [
                'session' => $session,
                'chat_id' => $digits.'@c.us',
                'source' => 'suggested',
            ],
            'completed_at' => now(),
        ]);

        return $back->with('status', 'Mensagem enviada pelo WhatsApp.');
    }

    /**
     * Delete a lead (not a client). Staff only. Clients and anything with
     * financial history are protected.
     */
    public function destroy(Request $request, Prospect $prospect): RedirectResponse
    {
        Gate::authorize('delete', $prospect);

        if ($prospect->isClient() || $prospect->contracts()->exists() || $prospect->invoices()->exists() || $prospect->payments()->exists()) {
            return back()->with('error', 'Só é possível excluir leads. Clientes e registros financeiros são preservados.');
        }

        $name = $prospect->name;
        $prospect->delete();

        return redirect()
            ->route('sales.pipeline')
            ->with('status', 'Lead '.$name.' excluído.');
    }

    public function assign(Request $request, Prospect $prospect): RedirectResponse
    {
        Gate::authorize('reassign', Prospect::class);

        $data = $request->validate([
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $ownerId = $data['owner_id'] ?? null;
        $ownerName = null;

        if ($ownerId !== null) {
            $owner = User::whereKey($ownerId)
                ->whereIn('role', [User::ROLE_SALES, User::ROLE_STAFF])
                ->first();

            if (! $owner) {
                return back()->with('error', 'Responsável inválido.');
            }

            $ownerName = $owner->name;
        }

        $prospect->update(['owner_id' => $ownerId]);

        $prospect->activities()->create([
            'user_id' => $request->user()->id,
            'type' => ProspectActivity::TYPE_NOTE,
            'title' => $ownerName ? 'Atribuído a '.$ownerName : 'Responsável removido',
            'completed_at' => now(),
        ]);

        return back()->with('status', $ownerName ? 'Atribuído a '.$ownerName.'.' : 'Responsável removido.');
    }

    public function handoff(
        HandoffRequest $request,
        Prospect $prospect,
        ProspectHandoffService $service,
    ): RedirectResponse {
        Gate::authorize('handoff', $prospect);
        $this->ensureCanWork($request, $prospect);

        $result = $service->handoff($prospect, $request->validated(), $request->user());

        $message = 'Handoff concluído.';

        if (! $result['invite_sent']) {
            $message .= ' O convite do artista não pôde ser enviado; reenvie em Artistas.';
        }

        return redirect()
            ->route('sales.prospects.show', $prospect)
            ->with('status', $message);
    }

    public function completeActivity(Request $request, Prospect $prospect, ProspectActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $prospect);
        $this->ensureCanWork($request, $prospect);

        abort_unless($activity->prospect_id === $prospect->id, 404);

        $activity->update(['completed_at' => now()]);

        return back()->with('status', 'Tarefa concluída.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillFromData(Prospect $prospect, array $data, ?int $ownerId): void
    {
        $prospect->fill([
            'name' => $data['name'],
            'whatsapp_e164' => $data['whatsapp_e164'],
            'whatsapp_raw' => $data['whatsapp'],
            'instagram' => $data['instagram'] ?? null,
            'email' => $data['email'] ?? null,
            'studio' => $data['studio'] ?? null,
            'style' => $data['style'] ?? null,
            'city' => $data['city'] ?? null,
            'revenue_monthly_cents' => $this->toCents($data['revenue_monthly'] ?? null),
            'ticket_cents' => $this->toCents($data['ticket'] ?? null),
            'sessions_monthly' => $data['sessions_monthly'] ?? null,
            'admin_hours_day' => $data['admin_hours_day'] ?? null,
            'campaign_id' => $data['campaign_id'] ?? null,
            'owner_id' => $ownerId,
            'next_action_at' => $data['next_action_at'] ?? null,
            'next_action_note' => $data['next_action_note'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    private function ensureCanWork(Request $request, Prospect $prospect): void
    {
        if ($request->user()->isSales()
            && $prospect->owner_id !== null
            && (int) $prospect->owner_id !== (int) $request->user()->id) {
            abort(403, 'Este prospect pertence a outro vendedor.');
        }
    }

    private function toCents(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) round(((float) $value) * 100);
    }

    /**
     * @return Collection<int, User>
     */
    private function ownersFor(Request $request): Collection
    {
        if ($request->user()->isStaff()) {
            return User::whereIn('role', [User::ROLE_SALES, User::ROLE_STAFF])
                ->orderBy('name')
                ->get();
        }

        return User::whereKey($request->user()->id)->get();
    }
}
