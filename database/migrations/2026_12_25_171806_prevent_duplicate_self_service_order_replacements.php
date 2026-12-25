<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE UNIQUE INDEX orders_self_service_replacement_unique ON orders (replaced_from_order_id)
            WHERE replacement_reason IN ('EXPIRED_REORDER', 'CANCELLED_CORRECTION')");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX orders_self_service_replacement_unique');
    }
};
