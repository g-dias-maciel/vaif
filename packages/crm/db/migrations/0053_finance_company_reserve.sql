-- =============================================================================
-- Company reserve before partner distribution.
--
--   * billing_settings.company_reserve_bps — default % of the month's profit
--     to keep in the company (basis points, 0..10000).
--   * finance_months.reserve_cents — per-month override of that reserve.
--
-- The distribution screen computes distributable = profit − reserve and splits
-- it by finance_partners.share_bps.
-- =============================================================================

alter table public.billing_settings
  add column if not exists company_reserve_bps integer not null default 0
  check (company_reserve_bps between 0 and 10000);

alter table public.finance_months
  add column if not exists reserve_cents bigint
  check (reserve_cents is null or reserve_cents >= 0);
