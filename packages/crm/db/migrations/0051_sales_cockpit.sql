-- =============================================================================
-- Sales cockpit: call outcomes, reminder tracking, the WhatsApp conversation
-- gate and the reactivation queue.
--
-- Mirrors app/database/migrations/2026_12_06_000001_add_sales_cockpit_data.php
-- for the SQLite test schema. Additive and idempotent.
-- =============================================================================

alter table public.prospects
  add column if not exists call_outcome        varchar(32),
  add column if not exists call_outcome_at     timestamp,
  add column if not exists reminded_at         timestamp,
  add column if not exists chat_started_at     timestamp,
  add column if not exists reactivation_status varchar(32),
  add column if not exists last_outreach_at    timestamp;

-- The cockpit queues filter on these; a plain btree is enough at this scale.
create index if not exists prospects_call_outcome_idx
  on public.prospects (call_outcome)
  where call_outcome is not null;

create index if not exists prospects_reactivation_status_idx
  on public.prospects (reactivation_status)
  where reactivation_status is not null;
