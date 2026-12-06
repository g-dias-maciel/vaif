<?php

namespace Tests\Feature;

use App\Enums\ProspectStatus;

use App\Enums\StageKey;
use App\Models\Prospect;
use App\Services\Sales\StageTransitioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The stage side effects live in StageTransitioner, so they can be tested
 * directly instead of only through the HTTP controller.
 */
class StageTransitionerTest extends TestCase
{
    use RefreshDatabase;

    public function test_moving_to_nutricao_sets_a_30_day_next_action(): void
    {
        $prospect = $this->prospect();

        $this->assertTrue(app(StageTransitioner::class)->move($prospect, StageKey::Nutricao));

        $prospect->refresh();
        $this->assertSame('nutricao', $prospect->stage_key?->value);
        $this->assertTrue($prospect->next_action_at->isSameDay(now()->addDays(30)));
    }

    public function test_moving_to_call_agendada_sets_booked_call_when_missing(): void
    {
        $prospect = $this->prospect();

        app(StageTransitioner::class)->move($prospect, StageKey::CallAgendada);

        $prospect->refresh();
        $this->assertSame('call_agendada', $prospect->stage_key?->value);
        $this->assertNotNull($prospect->booked_call_at);
    }

    public function test_moving_to_the_same_stage_is_a_noop(): void
    {
        $prospect = $this->prospect();

        $this->assertFalse(app(StageTransitioner::class)->move($prospect, StageKey::Novo));
        $this->assertSame(0, $prospect->activities()->count());
    }

    public function test_lost_requires_and_stores_the_reason(): void
    {
        $prospect = $this->prospect();

        app(StageTransitioner::class)->move($prospect, StageKey::Perdido, 'sem fit');

        $prospect->refresh();
        $this->assertSame('perdido', $prospect->stage_key?->value);
        $this->assertSame('sem fit', $prospect->lost_reason);
        $this->assertNull($prospect->next_action_at);
    }

    private function prospect(): Prospect
    {
        return Prospect::create([
            'name' => 'Artista Teste',
            'whatsapp_e164' => '+5511999990000',
            'status' => ProspectStatus::Active,
            'stage_key' => StageKey::Novo->value,
        ]);
    }
}
