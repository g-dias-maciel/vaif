-- =============================================================================
-- Align currently sent contract invoices with the start-day billing cycle.
--
-- Amounts and due dates are unchanged. Historical imported invoices (no
-- contract_id) are untouched. Staff can use "Reenviar fatura" if they want the
-- client's PDF to show the corrected period.
-- =============================================================================

update public.billing_invoices i
set period_start = (
  date_trunc('month', i.period_start)::date
  + (
    least(
      extract(day from c.start_date)::int,
      extract(day from (date_trunc('month', i.period_start) + interval '1 month - 1 day'))::int
    ) - 1
  )
),
period_end = (
  (date_trunc('month', i.period_start) + interval '1 month')::date
  + (
    least(
      extract(day from c.start_date)::int,
      extract(day from ((date_trunc('month', i.period_start) + interval '1 month') + interval '1 month - 1 day'))::int
    ) - 1
  )
)
from public.prospect_contracts c
where c.id = i.contract_id
  and i.status = 'sent'
  and c.plan <> 'members_area';

update public.billing_invoice_items it
set description = regexp_replace(
  it.description,
  '\d{2}/\d{2}/\d{4} a \d{2}/\d{2}/\d{4}$',
  to_char(i.period_start, 'DD/MM/YYYY') || ' a ' || to_char(i.period_end, 'DD/MM/YYYY')
)
from public.billing_invoices i
where i.id = it.invoice_id
  and i.contract_id is not null
  and i.status = 'sent'
  and it.description like 'Plano %';
