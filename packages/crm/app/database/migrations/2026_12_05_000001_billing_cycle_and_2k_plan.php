<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mirror of `packages/crm/db/migrations/0048_billing_cycle_and_2k_plan.sql`
 * for the SQLite test schema. SQLite does not enforce the plan check and the
 * test database is rebuilt from scratch, so only the message update is needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('billing_settings')) {
            return;
        }

        $message = "Olá, {primeiro_nome}! Tudo bem?\n"
            ."Segue a fatura referente ao seu plano no período de {periodo_inicio} a {periodo_fim}.\n\n"
            ."🔗 Acesse ou baixe o seu PDF com segurança aqui:\n{link}\n\n"
            ."O vencimento está programado para {vencimento}.\n\n"
            ."Valor: {valor}\n\n"
            ."Qualquer dúvida sobre os itens, estou à disposição!\n\n{notas}";

        DB::table('billing_settings')
            ->where('invoice_whatsapp_message', 'like', '%período com início%')
            ->update(['invoice_whatsapp_message' => $message]);
    }

    public function down(): void
    {
        // Data-only migration; nothing to reverse.
    }
};
