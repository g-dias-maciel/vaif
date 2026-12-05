-- =============================================================================
-- Align draft contract invoice item descriptions with the new renewal-date
-- period end (0048 changed the period columns; the item text still carries the
-- old "start a end" string on drafts created before the change).
-- =============================================================================

update public.billing_invoice_items it
set description = replace(
  it.description,
  to_char(i.period_start + interval '1 month - 1 day', 'DD/MM/YYYY'),
  to_char(i.period_end, 'DD/MM/YYYY')
)
from public.billing_invoices i
where i.id = it.invoice_id
  and i.status = 'draft'
  and i.contract_id is not null
  and it.description like 'Plano %';
