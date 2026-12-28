<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('production_tickets', function (Blueprint $table): void {
            $table->timestampTz('queued_at', 3)->change();
            $table->timestampTz('first_seen_at', 3)->nullable();
            $table->boolean('display_duplicate')->default(false);
        });
        Schema::create('pilot_queue_observations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->enum('period', ['BASELINE', 'PILOT']);
            $table->timestampTz('observed_at');
            $table->unsignedInteger('wait_seconds');
            $table->string('comparison_window', 80);
            $table->string('request_key', 64);
            $table->unique(['outlet_id', 'request_key']);
            $table->index(['outlet_id', 'comparison_window', 'observed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pilot_queue_observations');
        Schema::table('production_tickets', function (Blueprint $table): void {
            $table->dropColumn(['first_seen_at', 'display_duplicate']);
            $table->timestampTz('queued_at')->change();
        });
    }
};
