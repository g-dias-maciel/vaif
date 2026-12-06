-- Rename the won stage label to "Adquirido". The key stays `ganho`, so the
-- handoff, Notion imports and `Prospect::isClient()` are unaffected.
--
-- Mirrors app/database/migrations/2026_12_06_000002_rename_ganho_to_adquirido.php.

update public.prospect_stages
set label_pt = 'Adquirido'
where key = 'ganho';
