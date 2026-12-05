-- =============================================================================
-- Billing cycle anchored to the contract start day + the monthly 2K plan.
--
-- A contract started on Dec 2 bills Dec 2 → Jan 2, then Jan 2 → Feb 2, etc.
-- Existing next billing dates are aligned to the start day; draft invoices get
-- the new period end. Sent/paid invoices are left untouched.
--
-- Mirrors app/database/migrations/2026_12_05_000001_billing_cycle_and_2k_plan.php
-- for the SQLite test schema.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. Allow the monthly_2k plan
-- -----------------------------------------------------------------------------
alter table public.prospect_contracts
  drop constraint if exists prospect_contracts_plan_check;

alter table public.prospect_contracts
  add constraint prospect_contracts_plan_check
  check (plan in ('mensal','monthly_2k','semestral','twelve_months','full_service','members_area'));

-- -----------------------------------------------------------------------------
-- 2. Align next billing dates to the contract start day (same month)
-- -----------------------------------------------------------------------------
update public.prospect_contracts c
set next_invoice_at = (
  date_trunc('month', c.next_invoice_at)::date
  + (
    least(
      extract(day from c.start_date)::int,
      extract(day from (date_trunc('month', c.next_invoice_at) + interval '1 month - 1 day'))::int
    ) - 1
  )
)
where c.next_invoice_at is not null
  and c.start_date is not null;

update public.prospect_contracts c
set next_charge_at = (
  date_trunc('month', c.next_charge_at)::date
  + (
    least(
      extract(day from c.start_date)::int,
      extract(day from (date_trunc('month', c.next_charge_at) + interval '1 month - 1 day'))::int
    ) - 1
  )
)
where c.next_charge_at is not null
  and c.start_date is not null;

-- -----------------------------------------------------------------------------
-- 3. Draft contract invoices: period ends on the renewal date
-- -----------------------------------------------------------------------------
update public.billing_invoices i
set period_end = (i.period_start + interval '1 month')::date
from public.prospect_contracts c
where c.id = i.contract_id
  and i.status = 'draft'
  and c.plan <> 'members_area';

-- -----------------------------------------------------------------------------
-- 4. Contracts with an invoice history but no next billing date: set the next
--    renewal to the start-day anchor after the latest non-cancelled invoice.
-- -----------------------------------------------------------------------------
update public.prospect_contracts c
set next_invoice_at = (
  (date_trunc('month', last.period_start) + interval '1 month')::date
  + (
    least(
      extract(day from c.start_date)::int,
      extract(day from ((date_trunc('month', last.period_start) + interval '1 month') + interval '1 month - 1 day'))::int
    ) - 1
  )
)
from (
  select contract_id, max(period_start) as period_start
  from public.billing_invoices
  where contract_id is not null
    and status <> 'cancelled'
  group by contract_id
) last
where last.contract_id = c.id
  and c.status = 'active'
  and c.billing_mode = 'pix'
  and c.plan <> 'members_area'
  and c.next_invoice_at is null
  and c.start_date is not null;

-- -----------------------------------------------------------------------------
-- 5. Update the invoice WhatsApp text to show the exact period
-- -----------------------------------------------------------------------------
update public.billing_settings
set invoice_whatsapp_message = $msg$Olá, {primeiro_nome}! Tudo bem?
Segue a fatura referente ao seu plano no período de {periodo_inicio} a {periodo_fim}.

🔗 Acesse ou baixe o seu PDF com segurança aqui:
{link}

O vencimento está programado para {vencimento}.

Valor: {valor}

Qualquer dúvida sobre os itens, estou à disposição!

{notas}$msg$
where invoice_whatsapp_message like '%período com início%';
