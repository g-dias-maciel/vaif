<?php

namespace Tests\Unit;

use App\Models\Prospect;
use App\Services\Sales\OutreachDrafter;
use Tests\TestCase;

class OutreachDrafterTest extends TestCase
{
    public function test_every_kind_has_three_distinct_variants(): void
    {
        $prospect = new Prospect(['name' => 'Ana Silva']);
        $drafter = new OutreachDrafter;

        foreach (OutreachDrafter::KINDS as $kind) {
            $messages = array_map(
                fn (int $variant): string => $drafter->suggest($prospect, $kind, $variant),
                range(0, 2),
            );

            $this->assertCount(3, array_unique($messages), "Kind {$kind} should rotate through distinct variants.");

            foreach ($messages as $message) {
                $this->assertStringContainsString('Ana', $message);
            }
        }
    }
}
