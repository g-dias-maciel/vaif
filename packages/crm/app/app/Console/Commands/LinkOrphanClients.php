<?php

namespace App\Console\Commands;

use App\Models\Artist;
use App\Models\Prospect;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Links orphan clients (prospects with contracts but no Artist) to the Artist
 * with the same name when the match is unique. Dry run by default.
 */
class LinkOrphanClients extends Command
{
    protected $signature = 'crm:link-clients {--apply : Persist the links (default is a dry run)}';

    protected $description = 'Link clients (prospects with contracts) to the Artist with the same name when the match is unique.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $prospects = Prospect::query()
            ->whereNull('artist_id')
            ->whereHas('contracts')
            ->orderBy('name')
            ->get();

        if ($prospects->isEmpty()) {
            $this->info('Nenhum cliente órfão encontrado.');

            return self::SUCCESS;
        }

        $linked = 0;
        $skipped = 0;

        foreach ($prospects as $prospect) {
            $artist = $this->uniqueArtistFor($prospect);

            if ($artist === null) {
                $this->warn("SKIP {$prospect->name} (sem artista único com o mesmo nome)");
                $skipped++;

                continue;
            }

            $this->line(($apply ? 'LINK ' : 'WOULD LINK ')."{$prospect->name} → {$artist->name}");

            if (! $apply) {
                continue;
            }

            DB::transaction(function () use ($prospect, $artist): void {
                $prospect->update([
                    'artist_id' => $artist->id,
                    'stage_key' => 'ganho',
                    'handoff_at' => $prospect->handoff_at ?? now(),
                    'next_action_at' => null,
                    'lost_reason' => null,
                ]);

                $prospect->contracts()->whereNull('artist_id')->update(['artist_id' => $artist->id]);

                $prospect->activities()->create([
                    'user_id' => null,
                    'type' => 'handoff',
                    'title' => 'Handoff concluído (vínculo corrigido)',
                    'body' => 'Cliente vinculado ao artista '.$artist->name,
                    'metadata' => ['artist_id' => $artist->id, 'manual_link' => true],
                    'completed_at' => now(),
                ]);
            });

            $linked++;
        }

        $this->info($apply
            ? "Vinculados: {$linked}; ignorados: {$skipped}."
            : 'Simulação: '.($prospects->count() - $skipped)." vínculo(s) possível(is); {$skipped} ignorado(s). Rode com --apply para aplicar.");

        return self::SUCCESS;
    }

    private function uniqueArtistFor(Prospect $prospect): ?Artist
    {
        $name = mb_strtolower(trim((string) $prospect->name));

        if ($name === '') {
            return null;
        }

        $matches = Artist::query()
            ->whereRaw('lower(name) = ?', [$name])
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('prospects')
                    ->whereColumn('prospects.artist_id', 'artists.id');
            })
            ->limit(2)
            ->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }
}
