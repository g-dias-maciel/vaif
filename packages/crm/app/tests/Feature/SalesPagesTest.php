<?php

namespace Tests\Feature;

use App\Enums\CallOutcome;
use App\Enums\ProspectStatus;
use App\Enums\ReactivationStatus;
use App\Models\Campaign;
use App\Models\Prospect;
use App\Models\ProspectActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SalesPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sales = User::create([
            'name' => 'Sales Rep',
            'email' => 'sales@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_SALES,
        ]);
    }

    public function test_dashboard_shows_the_action_queues(): void
    {
        [$active, $backlog, $campaign] = $this->seedPipeline();

        $this->actingAs($this->sales)
            ->get('/sales')
            ->assertOk()
            ->assertSee('Cockpit de vendas')
            ->assertSee('Follow-up')
            ->assertSee('Artista Ativo')
            ->assertDontSee('MRR contratado');
    }

    public function test_staff_can_assign_a_lead_to_a_user(): void
    {
        $staff = User::create([
            'name' => 'Staff',
            'email' => 'staff-assign@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_STAFF,
        ]);
        $rep = User::create([
            'name' => 'Rep',
            'email' => 'rep-assign@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_SALES,
        ]);

        $lead = Prospect::create([
            'name' => 'Lead Atribuível',
            'whatsapp_e164' => '+5511999990700',
            'status' => ProspectStatus::Active,
            'stage_key' => 'novo',
        ]);

        $this->actingAs($staff)
            ->post(route('sales.prospects.assign', $lead), ['owner_id' => $rep->id])
            ->assertRedirect();

        $this->assertSame($rep->id, $lead->fresh()->owner_id);
        $this->assertDatabaseHas('prospect_activities', [
            'prospect_id' => $lead->id,
            'title' => 'Atribuído a Rep',
        ]);
    }

    public function test_sales_cannot_reassign_leads(): void
    {
        [$active, $backlog] = $this->seedPipeline();

        $this->actingAs($this->sales)
            ->post(route('sales.prospects.assign', $active), ['owner_id' => $this->sales->id])
            ->assertForbidden();
    }

    public function test_pipeline_kanban_renders_open_stage_columns(): void
    {
        $this->seedPipeline();

        $this->actingAs($this->sales)
            ->get('/sales/pipeline')
            ->assertOk()
            ->assertSee('kanban')
            ->assertSee('Novo')
            ->assertSee('Qualificado')
            ->assertSee('Call agendada')
            ->assertSee('Call realizada')
            ->assertSee('Proposta')
            ->assertSee('Nutrição')
            ->assertSee('Adquirido');
    }

    public function test_pipeline_list_view_renders_the_table(): void
    {
        $this->seedPipeline();

        $this->actingAs($this->sales)
            ->get('/sales/pipeline?view=list')
            ->assertOk()
            ->assertSee('Produto indicado')
            ->assertSee('Atualizado');
    }

    public function test_dragging_a_lead_updates_its_stage(): void
    {
        [$active, $backlog] = $this->seedPipeline();

        $this->actingAs($this->sales)
            ->postJson(route('sales.prospects.stage', $active), ['stage_key' => 'qualificado'])
            ->assertOk()
            ->assertJson(['ok' => true, 'stage_key' => 'qualificado']);

        $this->assertSame('qualificado', $active->fresh()->stage_key?->value);
    }

    public function test_kanban_shows_won_clients_in_the_acquired_column(): void
    {
        $this->seedPipeline();

        $client = Prospect::create([
            'name' => 'Cliente Ganho Kanban',
            'whatsapp_e164' => '+5511999990600',
            'status' => ProspectStatus::Active,
            'stage_key' => 'ganho',
        ]);

        $this->actingAs($this->sales)
            ->get('/sales/pipeline')
            ->assertOk()
            ->assertSee('Adquirido')
            ->assertSee('Cliente Ganho Kanban');
    }

    public function test_pipeline_lists_active_prospects_only(): void
    {
        [$active, $backlog] = $this->seedPipeline();

        $this->actingAs($this->sales)
            ->get('/sales/pipeline')
            ->assertOk()
            ->assertSee('Artista Ativo')
            ->assertDontSee('Artista Backlog');
    }

    public function test_backlog_lists_backlog_prospects_only(): void
    {
        [$active, $backlog] = $this->seedPipeline();

        $this->actingAs($this->sales)
            ->get('/sales/backlog')
            ->assertOk()
            ->assertSee('Artista Backlog')
            ->assertDontSee('Artista Ativo');
    }

    public function test_promote_moves_a_backlog_prospect_into_the_pipeline(): void
    {
        [$active, $backlog] = $this->seedPipeline();

        $this->actingAs($this->sales)
            ->post(route('sales.backlog.promote', $backlog))
            ->assertRedirect();

        $backlog->refresh();

        $this->assertTrue($backlog->isActive());
        $this->assertSame('novo', $backlog->stage_key?->value);
        $this->assertSame($this->sales->id, $backlog->owner_id);
        $this->assertNotNull($backlog->next_action_at);

        $this->assertDatabaseHas('prospect_activities', [
            'prospect_id' => $backlog->id,
            'type' => 'stage_change',
            'title' => 'Reativado para o pipeline',
        ]);
    }

    public function test_campaign_page_lists_campaigns_and_cpl(): void
    {
        [$active, $backlog, $campaign] = $this->seedPipeline();

        $this->actingAs($this->sales)
            ->get('/sales/campaigns')
            ->assertOk()
            ->assertSee('Coorte Fundadora')
            ->assertSee('R$ 3.000')
            ->assertSee('R$ 1.500');
    }

    public function test_cockpit_lists_todays_booked_calls(): void
    {
        $prospect = Prospect::create([
            'name' => 'Artista Call Hoje',
            'whatsapp_e164' => '+5511999990100',
            'status' => ProspectStatus::Active,
            'stage_key' => 'call_agendada',
            'booked_call_at' => now()->setTime(14, 0),
            'next_action_at' => now()->addHour(),
        ]);

        $this->actingAs($this->sales)
            ->get('/sales')
            ->assertOk()
            ->assertSee('Hoje e amanhã')
            ->assertSee('Artista Call Hoje');
    }

    public function test_marking_no_show_moves_the_lead_to_reactivation(): void
    {
        $prospect = $this->prospectWithPastCall();

        $this->actingAs($this->sales)
            ->post(route('sales.prospects.outcome', $prospect), ['outcome' => 'no_show'])
            ->assertRedirect();

        $prospect->refresh();

        $this->assertTrue($prospect->isBacklog());
        $this->assertSame(CallOutcome::NoShow, $prospect->call_outcome);
        $this->assertSame(ReactivationStatus::Queued, $prospect->reactivation_status);
        $this->assertNotNull($prospect->call_outcome_at);
    }

    public function test_marking_attended_advances_the_stage(): void
    {
        $prospect = $this->prospectWithPastCall();

        $this->actingAs($this->sales)
            ->post(route('sales.prospects.outcome', $prospect), ['outcome' => 'attended'])
            ->assertRedirect();

        $prospect->refresh();

        $this->assertSame(CallOutcome::Attended, $prospect->call_outcome);
        $this->assertSame('call_realizada', $prospect->stage_key?->value);
        $this->assertNotNull($prospect->last_contact_at);
    }

    public function test_draft_page_offers_rotation_and_gated_send(): void
    {
        $prospect = $this->prospectWithPastCall();

        $this->actingAs($this->sales)
            ->get(route('sales.prospects.draft', ['prospect' => $prospect, 'kind' => 'no_show']))
            ->assertOk()
            ->assertSee('Sugestão de mensagem')
            ->assertSee($prospect->name)
            ->assertSee('Gerar outra')
            ->assertSee('Enviar pelo WhatsApp')
            ->assertSee('Revise a mensagem antes de enviar')
            ->assertSee('O envio direto fica bloqueado');

        $prospect->update(['chat_started_at' => now()]);

        $this->actingAs($this->sales)
            ->get(route('sales.prospects.draft', ['prospect' => $prospect, 'kind' => 'no_show']))
            ->assertOk()
            ->assertSee('o envio direto está liberado');
    }

    public function test_send_draft_is_blocked_without_chat_history(): void
    {
        Http::fake();

        $prospect = $this->prospectWithPastCall();

        $this->actingAs($this->sales)
            ->post(route('sales.prospects.draft.send', $prospect), [
                'kind' => 'no_show',
                'message' => 'Oi, tudo bem?',
            ])
            ->assertRedirect(route('sales.prospects.draft', ['prospect' => $prospect, 'kind' => 'no_show']))
            ->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('prospect_activities', [
            'prospect_id' => $prospect->id,
            'title' => 'Mensagem enviada pelo WhatsApp',
        ]);
    }

    public function test_send_draft_is_blocked_when_waha_has_no_conversation(): void
    {
        config(['transport.waha_url' => 'https://waha.test']);
        Http::fake([
            'waha.test/api/default/chats/*/messages*' => Http::response([], 200),
        ]);

        $prospect = $this->prospectWithPastCall();
        $prospect->update(['chat_started_at' => now()]);

        $this->actingAs($this->sales)
            ->post(route('sales.prospects.draft.send', $prospect), [
                'kind' => 'no_show',
                'message' => 'Oi, tudo bem?',
            ])
            ->assertSessionHas('error');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/api/sendText'));
    }

    public function test_send_draft_sends_through_waha_when_chat_exists(): void
    {
        config(['transport.waha_url' => 'https://waha.test']);
        Http::fake([
            'waha.test/api/default/chats/*/messages*' => Http::response([['id' => 'm1']], 200),
            'waha.test/api/sendText' => Http::response(['id' => 'm2'], 200),
        ]);

        $prospect = $this->prospectWithPastCall();
        $prospect->update(['chat_started_at' => now()]);

        $this->actingAs($this->sales)
            ->post(route('sales.prospects.draft.send', $prospect), [
                'kind' => 'no_show',
                'message' => 'Oi, tudo bem?',
            ])
            ->assertSessionHas('status');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/sendText')
            && $request['session'] === 'default'
            && $request['chatId'] === '5511999990300@c.us'
            && $request['text'] === 'Oi, tudo bem?');

        $this->assertDatabaseHas('prospect_activities', [
            'prospect_id' => $prospect->id,
            'type' => ProspectActivity::TYPE_WHATSAPP,
            'title' => 'Mensagem enviada pelo WhatsApp',
            'body' => 'Oi, tudo bem?',
        ]);
        $this->assertNotNull($prospect->fresh()->last_contact_at);
    }

    public function test_backlog_reactivates_an_archived_lead(): void
    {
        $archived = Prospect::create([
            'name' => 'Artista Arquivado',
            'whatsapp_e164' => '+5511999990200',
            'status' => ProspectStatus::Archived,
            'source' => 'notion_finance',
        ]);

        $this->actingAs($this->sales)
            ->post(route('sales.backlog.promote', $archived))
            ->assertRedirect();

        $archived->refresh();

        $this->assertTrue($archived->isActive());
        $this->assertSame(ReactivationStatus::Reactivated, $archived->reactivation_status);
    }

    public function test_a_client_shows_its_plan_badge_instead_of_the_lead_band(): void
    {
        $client = Prospect::create([
            'name' => 'Artista Cliente',
            'whatsapp_e164' => '+5511999990400',
            'status' => ProspectStatus::Active,
            'stage_key' => 'ganho',
        ]);

        $client->contracts()->create([
            'plan' => 'semestral',
            'monthly_value_cents' => 180_000,
            'total_value_cents' => 1_080_000,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($this->sales)
            ->get('/sales/pipeline?view=list')
            ->assertOk()
            ->assertSee('Artista Cliente')
            ->assertSee('Cliente · Semestral');
    }

    public function test_staff_can_delete_a_lead(): void
    {
        $staff = User::create([
            'name' => 'Staff',
            'email' => 'staff-delete@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_STAFF,
        ]);

        $lead = Prospect::create([
            'name' => 'Lead Descartável',
            'whatsapp_e164' => '+5511999990500',
            'status' => ProspectStatus::Active,
            'stage_key' => 'novo',
        ]);

        $this->actingAs($staff)
            ->delete(route('sales.prospects.destroy', $lead))
            ->assertRedirect(route('sales.pipeline'));

        $this->assertDatabaseMissing('prospects', ['id' => $lead->id]);
    }

    public function test_a_client_cannot_be_deleted_as_a_lead(): void
    {
        $staff = User::create([
            'name' => 'Staff',
            'email' => 'staff-delete-2@vaif.test',
            'password' => 'password-123',
            'role' => User::ROLE_STAFF,
        ]);

        $client = Prospect::create([
            'name' => 'Cliente Protegido',
            'whatsapp_e164' => '+5511999990501',
            'status' => ProspectStatus::Active,
            'stage_key' => 'ganho',
        ]);
        $client->contracts()->create([
            'plan' => 'semestral',
            'monthly_value_cents' => 180_000,
            'total_value_cents' => 1_080_000,
            'start_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($staff)
            ->delete(route('sales.prospects.destroy', $client))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('prospects', ['id' => $client->id]);
    }

    private function prospectWithPastCall(): Prospect
    {
        return Prospect::create([
            'name' => 'Artista Sem Resultado',
            'whatsapp_e164' => '+5511999990300',
            'status' => ProspectStatus::Active,
            'stage_key' => 'call_agendada',
            'booked_call_at' => now()->subDay(),
            'next_action_at' => now()->addHour(),
        ]);
    }

    /**
     * @return array{0: Prospect, 1: Prospect, 2: Campaign}
     */
    private function seedPipeline(): array
    {
        $campaign = Campaign::create([
            'name' => 'Coorte Fundadora',
            'channel' => Campaign::CHANNEL_META,
            'status' => Campaign::STATUS_ACTIVE,
            'spend_cents' => 300_000,
        ]);

        $active = Prospect::create([
            'name' => 'Artista Ativo',
            'whatsapp_e164' => '+5511999990001',
            'instagram' => 'artistaativo',
            'source' => 'calculadora',
            'status' => ProspectStatus::Active,
            'stage_key' => 'novo',
            'revenue_monthly_cents' => 1_000_000,
            'ticket_cents' => 150_000,
            'sessions_monthly' => 10,
            'admin_hours_day' => 2,
            'campaign_id' => $campaign->id,
            'next_action_at' => now()->subHour(),
        ]);

        $backlog = Prospect::create([
            'name' => 'Artista Backlog',
            'whatsapp_e164' => '+5511999990002',
            'instagram' => 'artistabacklog',
            'source' => 'calculadora',
            'status' => ProspectStatus::Backlog,
            'revenue_monthly_cents' => 2_000_000,
            'ticket_cents' => 200_000,
            'sessions_monthly' => 12,
            'admin_hours_day' => 3,
            'campaign_id' => $campaign->id,
            'booked_call_at' => now()->subDays(10),
        ]);

        return [$active, $backlog, $campaign];
    }
}
