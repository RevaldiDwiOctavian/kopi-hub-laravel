<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('table_id');
            $table->char('session_token_hash', 64)->unique();
            $table->integer('qr_version_at_scan');
            $table->enum('status', ['ACTIVE', 'ENDED'])->default('ACTIVE');
            $table->timestampTz('last_active_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('ended_at')->nullable();
            $table->foreignId('ended_by_user_id')->nullable();
            $table->enum('end_reason', ['TTL_EXPIRED', 'QR_ROTATED', 'STAFF_CLEARED_TABLE'])->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign(['table_id', 'outlet_id'], 'guest_sessions_table_outlet_fk')->references(['id', 'outlet_id'])->on('tables')->restrictOnDelete();
            $table->foreign(['ended_by_user_id', 'outlet_id'], 'guest_sessions_ender_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->unique(['id', 'outlet_id'], 'guest_sessions_id_outlet_unique');
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('table_id');
            $table->foreignId('guest_session_id')->nullable();
            $table->foreignId('created_by_user_id')->nullable();
            $table->string('short_code', 10);
            $table->string('receipt_sequence_no')->nullable();
            $table->enum('payment_flow', ['QRIS_PREPAID', 'PAY_AT_OUTLET_PREPAID', 'PAY_LATER_POSTPAID']);
            $table->enum('order_status', ['OPEN', 'COMPLETED', 'CANCELLED', 'EXPIRED', 'WRITTEN_OFF'])->default('OPEN');
            $table->enum('payment_status', ['UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW', 'PAID', 'REFUND_PENDING', 'REFUNDED', 'WRITTEN_OFF'])->default('UNPAID');
            $table->bigInteger('subtotal');
            $table->bigInteger('service_charge');
            $table->bigInteger('tax_amount');
            $table->bigInteger('rounding_adjustment');
            $table->bigInteger('grand_total');
            $table->integer('pricing_config_version');
            $table->jsonb('pricing_snapshot');
            $table->timestampTz('payment_expires_at')->nullable();
            $table->string('replacement_reason')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->foreignId('replaced_from_order_id')->nullable();
            $table->timestampTz('placed_at');
            $table->timestampTz('closed_at')->nullable();
            $table->unique(['id', 'outlet_id'], 'orders_id_outlet_unique');
            $table->foreign(['table_id', 'outlet_id'], 'orders_table_outlet_fk')->references(['id', 'outlet_id'])->on('tables')->restrictOnDelete();
            $table->foreign(['guest_session_id', 'outlet_id'], 'orders_guest_session_outlet_fk')->references(['id', 'outlet_id'])->on('guest_sessions')->restrictOnDelete();
            $table->foreign(['created_by_user_id', 'outlet_id'], 'orders_creator_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->foreign(['replaced_from_order_id', 'outlet_id'], 'orders_replaced_outlet_fk')->references(['id', 'outlet_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['outlet_id', 'pricing_config_version'], 'orders_pricing_version_fk')->references(['outlet_id', 'version'])->on('outlet_pricing_versions')->restrictOnDelete();
            $table->index(['outlet_id', 'order_status', 'payment_expires_at'], 'orders_expiry_index');
            $table->index(['outlet_id', 'payment_status', 'placed_at'], 'orders_pos_payment_index');
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_name_snapshot');
            $table->bigInteger('unit_base_price');
            $table->bigInteger('modifiers_total_per_unit');
            $table->bigInteger('line_total');
            $table->integer('quantity');
            $table->text('notes')->nullable();
            $table->jsonb('modifiers_snapshot');
            $table->enum('item_status', ['ACTIVE', 'CANCELLED'])->default('ACTIVE');
            $table->timestampsTz();
        });

        Schema::create('approval_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->enum('request_type', ['TICKET_CORRECTION', 'CANCELLATION', 'REFUND', 'REMAKE', 'BAD_DEBT_WRITE_OFF']);
            $table->foreignId('order_id');
            $table->foreignId('requested_by');
            $table->text('reason');
            $table->jsonb('payload');
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
            $table->foreignId('decided_by')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['id', 'order_id'], 'approvals_id_order_unique');
            $table->foreign(['order_id', 'outlet_id'], 'approvals_order_outlet_fk')->references(['id', 'outlet_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['requested_by', 'outlet_id'], 'approvals_requester_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->foreign(['decided_by', 'outlet_id'], 'approvals_decider_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
        });

        Schema::create('order_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('changed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approval_request_id')->nullable();
            $table->boolean('customer_confirmed')->default(false);
            $table->jsonb('before_snapshot');
            $table->jsonb('after_snapshot');
            $table->bigInteger('price_delta');
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign(['approval_request_id', 'order_id'], 'revisions_approval_order_fk')->references(['id', 'order_id'])->on('approval_requests')->restrictOnDelete();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable();
            $table->enum('actor_type', ['STAFF', 'GUEST', 'SYSTEM']);
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->text('reason')->nullable();
            $table->jsonb('metadata');
            $table->uuid('correlation_id');
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign(['actor_user_id', 'outlet_id'], 'audit_actor_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_totals_valid CHECK (subtotal >= 0 AND service_charge >= 0 AND tax_amount >= 0 AND grand_total >= 0 AND grand_total = subtotal + service_charge + tax_amount + rounding_adjustment)');

        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_replacement_source_valid CHECK (replaced_from_order_id <> id AND (replacement_reason IS NULL OR replaced_from_order_id IS NOT NULL))');

        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_amount_valid CHECK (quantity > 0 AND unit_base_price >= 0 AND line_total >= 0 AND line_total = (unit_base_price + modifiers_total_per_unit) * quantity)');

        DB::statement('ALTER TABLE approval_requests ADD CONSTRAINT approval_requests_no_self_decision CHECK (decided_by IS NULL OR decided_by <> requested_by)');

        DB::statement("ALTER TABLE approval_requests ADD CONSTRAINT approval_requests_decision_valid CHECK ((status = 'PENDING' AND decided_by IS NULL AND decided_at IS NULL) OR (status <> 'PENDING' AND decided_by IS NOT NULL AND decided_at IS NOT NULL))");

        DB::statement("CREATE UNIQUE INDEX orders_active_short_code_unique ON orders (outlet_id, short_code) WHERE order_status = 'OPEN'");

        DB::statement('CREATE UNIQUE INDEX orders_idempotency_unique ON orders (outlet_id, idempotency_key) WHERE idempotency_key IS NOT NULL');

        DB::statement("CREATE UNIQUE INDEX orders_paid_replacement_unique ON orders (replaced_from_order_id) WHERE replacement_reason = 'PAID_PRICE_INCREASE'");
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('order_revisions');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('guest_sessions');
    }
};
