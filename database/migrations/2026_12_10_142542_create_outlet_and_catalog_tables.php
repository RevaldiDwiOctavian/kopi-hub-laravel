<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('KopiHub’s core schema requires PostgreSQL.');
        }

        Schema::create('outlets', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name');
            $table->string('timezone')->default('Asia/Jakarta');
            $table->boolean('is_service_open')->default(false);
            $table->text('service_paused_reason')->nullable();
            $table->foreignId('service_status_changed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('service_status_changed_at')->nullable();
            $table->integer('tax_rate_bps')->default(0);
            $table->integer('service_charge_bps')->default(0);
            $table->enum('rounding_mode', ['NONE', 'NEAREST_100', 'DOWN_100', 'UP_100'])->default('NONE');
            $table->integer('pricing_config_version')->default(1);
            $table->integer('pay_at_outlet_default_minutes')->default(15);
            $table->integer('pay_at_outlet_active_minutes')->nullable();
            $table->timestampTz('pay_at_outlet_extended_until')->nullable();
            $table->boolean('pay_later_enabled')->default(false);
            $table->bigInteger('pay_later_max_amount')->nullable();
            $table->integer('pay_later_max_active_per_session')->default(3);
            $table->timestampsTz();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('public_id')->nullable()->unique();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->restrictOnDelete();
            $table->enum('role', ['MANAGER', 'CASHIER', 'BARISTA'])->nullable();
            $table->boolean('can_deliver')->default(false);
            $table->boolean('is_active')->default(false);
            $table->integer('token_version')->default(0);
            $table->unique(['id', 'outlet_id'], 'users_id_outlet_unique');
        });

        DB::table('users')->select('id')->orderBy('id')->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update(['public_id' => (string) Str::ulid()]);
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('public_id')->nullable(false)->change();
        });

        Schema::create('outlet_pricing_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->integer('version');
            $table->integer('tax_rate_bps');
            $table->integer('service_charge_bps');
            $table->enum('rounding_mode', ['NONE', 'NEAREST_100', 'DOWN_100', 'UP_100'])->default('NONE');
            $table->timestampTz('effective_from');
            $table->foreignId('created_by');
            $table->foreign(['created_by', 'outlet_id'], 'pricing_creator_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->unique(['outlet_id', 'version']);
        });

        Schema::create('tables', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->string('table_number');
            $table->string('qr_token')->unique();
            $table->integer('qr_version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->unique(['outlet_id', 'table_number']);
            $table->unique(['id', 'outlet_id'], 'tables_id_outlet_unique');
            $table->timestampsTz();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->string('name');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unique(['id', 'outlet_id'], 'categories_id_outlet_unique');
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('category_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->bigInteger('base_price');
            $table->boolean('is_available')->default(true);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable();
            $table->timestampTz('updated_at')->nullable();
            $table->foreign(['category_id', 'outlet_id'], 'products_category_outlet_fk')->references(['id', 'outlet_id'])->on('categories')->restrictOnDelete();
            $table->foreign(['updated_by', 'outlet_id'], 'products_editor_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->unique(['id', 'outlet_id'], 'products_id_outlet_unique');
        });

        Schema::create('modifier_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->string('name');
            $table->boolean('is_required')->default(false);
            $table->integer('min_select')->default(0);
            $table->integer('max_select')->default(1);
            $table->integer('sort_order')->default(0);
            $table->unique(['id', 'outlet_id'], 'modifier_groups_id_outlet_unique');
        });

        Schema::create('modifier_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('modifier_group_id');
            $table->string('name');
            $table->bigInteger('price_delta')->default(0);
            $table->boolean('is_available')->default(true);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->foreign(['modifier_group_id', 'outlet_id'], 'modifier_options_group_outlet_fk')->references(['id', 'outlet_id'])->on('modifier_groups')->restrictOnDelete();
        });

        Schema::create('product_modifier_groups', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('modifier_group_id')->constrained('modifier_groups')->restrictOnDelete();
            $table->integer('sort_order')->default(0);
            $table->primary(['product_id', 'modifier_group_id']);
        });

        DB::statement('ALTER TABLE outlets ADD CONSTRAINT outlets_rates_valid CHECK (tax_rate_bps BETWEEN 0 AND 10000 AND service_charge_bps BETWEEN 0 AND 10000)');

        DB::statement('ALTER TABLE outlet_pricing_versions ADD CONSTRAINT pricing_version_rates_valid CHECK (version > 0 AND tax_rate_bps BETWEEN 0 AND 10000 AND service_charge_bps BETWEEN 0 AND 10000)');

        DB::statement('ALTER TABLE outlets ADD CONSTRAINT outlets_payment_limits_valid CHECK (pay_at_outlet_default_minutes > 0 AND pay_at_outlet_active_minutes > 0 AND pay_later_max_active_per_session > 0 AND pay_later_max_amount >= 0)');

        DB::statement('ALTER TABLE users ADD CONSTRAINT users_active_identity_valid CHECK (NOT is_active OR (outlet_id IS NOT NULL AND role IS NOT NULL))');

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_base_price_nonnegative CHECK (base_price >= 0)');

        DB::statement('ALTER TABLE modifier_groups ADD CONSTRAINT modifier_groups_selection_valid CHECK (min_select >= 0 AND max_select >= min_select AND (NOT is_required OR min_select > 0))');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_modifier_groups');
        Schema::dropIfExists('modifier_options');
        Schema::dropIfExists('modifier_groups');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('tables');
        Schema::dropIfExists('outlet_pricing_versions');
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_active_identity_valid');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['outlet_id']);
            $table->dropUnique('users_id_outlet_unique');
            $table->dropUnique(['public_id']);
            $table->dropColumn(['public_id', 'outlet_id', 'role', 'can_deliver', 'is_active', 'token_version']);
        });
        Schema::dropIfExists('outlets');
    }
};
