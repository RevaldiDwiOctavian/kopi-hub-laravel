<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE UNIQUE INDEX payments_active_pos_order_unique ON payments (order_id)
            WHERE method IN ('CASH', 'EDC_DEBIT', 'EDC_CREDIT', 'STATIC_QRIS_POS')
              AND status IN ('IN_PROGRESS', 'NEEDS_REVIEW') AND receipt_disposition IS DISTINCT FROM 'RECONCILIATION_ONLY'");
        DB::statement("CREATE UNIQUE INDEX payments_pos_request_unique ON payments (order_id, idempotency_key)
            WHERE method IN ('CASH', 'EDC_DEBIT', 'EDC_CREDIT', 'STATIC_QRIS_POS') AND idempotency_key IS NOT NULL");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX payments_pos_request_unique');
        DB::statement('DROP INDEX payments_active_pos_order_unique');
    }
};
