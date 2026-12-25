<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['outlets', 'outlet_pricing_versions'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->boolean('tax_includes_service')->default(false);
            });
        }
    }

    public function down(): void
    {
        foreach (['outlets', 'outlet_pricing_versions'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('tax_includes_service');
            });
        }
    }
};
