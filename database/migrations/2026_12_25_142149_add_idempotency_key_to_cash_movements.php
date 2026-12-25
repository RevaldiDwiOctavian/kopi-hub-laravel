<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_movements', function (Blueprint $table): void {
            $table->char('idempotency_key', 64)->nullable();
            $table->unique(['cash_shift_id', 'idempotency_key'], 'cash_movements_shift_request_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cash_movements', function (Blueprint $table): void {
            $table->dropUnique('cash_movements_shift_request_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
