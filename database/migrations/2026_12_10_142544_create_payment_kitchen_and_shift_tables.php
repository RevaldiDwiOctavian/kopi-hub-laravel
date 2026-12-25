<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_drawer_shifts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->string('drawer_code')->default('MAIN');
            $table->foreignId('opened_by_user_id');
            $table->foreignId('closed_by_user_id')->nullable();
            $table->enum('status', ['OPEN', 'CLOSED'])->default('OPEN');
            $table->bigInteger('opening_balance');
            $table->bigInteger('expected_cash_balance')->nullable();
            $table->bigInteger('actual_cash_counted')->nullable();
            $table->bigInteger('variance_amount')->nullable();
            $table->text('variance_reason')->nullable();
            $table->jsonb('handover_snapshot')->nullable();
            $table->timestampTz('opened_at');
            $table->timestampTz('closed_at')->nullable();
            $table->unique(['id', 'outlet_id'], 'cash_shifts_id_outlet_unique');
            $table->foreign(['opened_by_user_id', 'outlet_id'], 'cash_shifts_opener_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->foreign(['closed_by_user_id', 'outlet_id'], 'cash_shifts_closer_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('order_id');
            $table->foreignId('cash_shift_id')->nullable();
            $table->foreignId('confirmed_by_user_id')->nullable();
            $table->enum('method', ['QRIS_GATEWAY', 'CASH', 'EDC_DEBIT', 'EDC_CREDIT', 'STATIC_QRIS_POS']);
            $table->enum('status', ['PENDING', 'IN_PROGRESS', 'CONFIRMED', 'NEEDS_REVIEW', 'FAILED', 'EXPIRED', 'CANCELLED'])->default('PENDING');
            $table->bigInteger('amount_due');
            $table->bigInteger('amount_tendered')->nullable();
            $table->bigInteger('change_amount')->default(0);
            $table->string('gateway_provider')->nullable();
            $table->string('gateway_reference_id')->nullable();
            $table->string('external_proof_ref')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->string('pos_session_reference')->nullable();
            $table->string('merchant_attempt_ref')->nullable();
            $table->text('qris_payload')->nullable();
            $table->timestampTz('qris_expires_at')->nullable();
            $table->timestampTz('review_resolved_at')->nullable();
            $table->timestampTz('provider_paid_at')->nullable();
            $table->timestampTz('confirmed_at')->nullable();
            $table->enum('review_resolution', ['CONFIRMED_PAID', 'RELEASED_UNPAID', 'REFUND_REQUIRED', 'REFUNDED'])->nullable();
            $table->foreignId('review_resolved_by')->nullable();
            $table->timestampTz('initiated_at');
            $table->foreignId('started_by_user_id')->nullable();
            $table->bigInteger('verified_received_amount')->nullable();
            $table->char('currency', 3)->default('IDR');
            $table->enum('receipt_disposition', ['ORDER_SETTLEMENT', 'RECONCILIATION_ONLY'])->nullable();
            $table->unique(['id', 'order_id'], 'payments_id_order_unique');
            $table->foreign(['order_id', 'outlet_id'], 'payments_order_outlet_fk')->references(['id', 'outlet_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['cash_shift_id', 'outlet_id'], 'payments_shift_outlet_fk')->references(['id', 'outlet_id'])->on('cash_drawer_shifts')->restrictOnDelete();
            $table->foreign(['confirmed_by_user_id', 'outlet_id'], 'payments_confirmer_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->foreign(['review_resolved_by', 'outlet_id'], 'payments_reviewer_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->foreign(['started_by_user_id', 'outlet_id'], 'payments_starter_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
        });

        Schema::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('order_id');
            $table->foreignId('payment_id');
            $table->foreignId('approval_request_id')->unique();
            $table->foreignId('cash_shift_id')->nullable();
            $table->enum('refund_method', ['CASH', 'NON_CASH']);
            $table->bigInteger('amount');
            $table->text('reason');
            $table->enum('status', ['WAITING_WITHDRAWAL', 'APPROVED_PENDING_DISBURSEMENT', 'DISBURSEMENT_IN_PROGRESS', 'DISBURSEMENT_NEEDS_REVIEW', 'COMPLETED', 'VOIDED']);
            $table->string('proof_reference')->nullable();
            $table->foreignId('disbursed_by_user_id')->nullable();
            $table->string('disbursement_reference')->nullable()->unique();
            $table->timestampTz('disbursement_started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign(['order_id', 'outlet_id'], 'refunds_order_outlet_fk')->references(['id', 'outlet_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['payment_id', 'order_id'], 'refunds_payment_order_fk')->references(['id', 'order_id'])->on('payments')->restrictOnDelete();
            $table->foreign(['approval_request_id', 'order_id'], 'refunds_approval_order_fk')->references(['id', 'order_id'])->on('approval_requests')->restrictOnDelete();
            $table->foreign(['cash_shift_id', 'outlet_id'], 'refunds_shift_outlet_fk')->references(['id', 'outlet_id'])->on('cash_drawer_shifts')->restrictOnDelete();
            $table->foreign(['disbursed_by_user_id', 'outlet_id'], 'refunds_disburser_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
        });

        Schema::create('receipts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('order_id')->unique();
            $table->foreignId('payment_id')->unique();
            $table->string('receipt_number');
            $table->jsonb('receipt_snapshot');
            $table->timestampTz('issued_at');
            $table->timestampTz('last_printed_at')->nullable();
            $table->integer('print_count')->default(0);
            $table->foreign(['order_id', 'outlet_id'], 'receipts_order_outlet_fk')->references(['id', 'outlet_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['payment_id', 'order_id'], 'receipts_payment_order_fk')->references(['id', 'order_id'])->on('payments')->restrictOnDelete();
            $table->unique(['outlet_id', 'receipt_number']);
        });

        Schema::create('payment_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider');
            $table->string('external_event_id');
            $table->string('gateway_reference_id');
            $table->jsonb('payload');
            $table->boolean('signature_valid');
            $table->enum('processing_status', ['RECEIVED', 'PROCESSED', 'IGNORED', 'FAILED'])->default('RECEIVED');
            $table->timestampTz('processed_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['provider', 'external_event_id'], 'webhooks_provider_event_unique');
        });

        Schema::create('production_tickets', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('order_id');
            $table->foreignId('table_id');
            $table->foreignId('parent_ticket_id')->nullable();
            $table->foreignId('approval_request_id')->nullable();
            $table->enum('ticket_type', ['PRIMARY', 'REMAKE']);
            $table->enum('production_status', ['QUEUED', 'BREWING', 'READY', 'CANCELLED'])->default('QUEUED');
            $table->enum('delivery_status', ['NOT_READY', 'WAITING_PICKUP', 'DELIVERING', 'DELIVERED', 'CANCELLED'])->default('NOT_READY');
            $table->foreignId('claimed_by_barista_id')->nullable();
            $table->foreignId('assigned_runner_id')->nullable();
            $table->boolean('has_issue')->default(false);
            $table->text('issue_note')->nullable();
            $table->integer('revision')->default(1);
            $table->foreignId('pending_cancellation_approval_id')->nullable();
            $table->timestampTz('queued_at');
            $table->timestampTz('brewing_started_at')->nullable();
            $table->timestampTz('ready_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->unique(['id', 'order_id'], 'tickets_id_order_unique');
            $table->foreign(['order_id', 'outlet_id'], 'tickets_order_outlet_fk')->references(['id', 'outlet_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['table_id', 'outlet_id'], 'tickets_table_outlet_fk')->references(['id', 'outlet_id'])->on('tables')->restrictOnDelete();
            $table->foreign(['parent_ticket_id', 'order_id'], 'tickets_parent_order_fk')->references(['id', 'order_id'])->on('production_tickets')->restrictOnDelete();
            $table->foreign(['approval_request_id', 'order_id'], 'tickets_remake_order_fk')->references(['id', 'order_id'])->on('approval_requests')->restrictOnDelete();
            $table->foreign(['pending_cancellation_approval_id', 'order_id'], 'tickets_cancel_order_fk')->references(['id', 'order_id'])->on('approval_requests')->restrictOnDelete();
            $table->foreign(['claimed_by_barista_id', 'outlet_id'], 'tickets_barista_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->foreign(['assigned_runner_id', 'outlet_id'], 'tickets_runner_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->index(['outlet_id', 'production_status', 'queued_at'], 'tickets_fifo_index');
        });

        Schema::create('ticket_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('production_ticket_id')->constrained('production_tickets')->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->restrictOnDelete();
            $table->integer('quantity');
            $table->enum('item_issue_status', ['OK', 'PROBLEM', 'CANCELLED'])->default('OK');
            $table->text('issue_reason')->nullable();
            $table->unique(['production_ticket_id', 'order_item_id'], 'ticket_items_ticket_item_unique');
        });

        Schema::create('ticket_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('production_ticket_id')->constrained('production_tickets')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('event_type', ['CREATED', 'CLAIMED', 'READY', 'ISSUE_FLAGGED', 'RUNNER_CLAIMED', 'RUNNER_HANDOFF', 'RETURNED_TO_READY', 'DELIVERED', 'TABLE_MOVED', 'STOP_REQUESTED', 'ITEMS_WITHDRAWN', 'DELIVERY_CONFIRMED_DURING_STOP', 'CANCELLED']);
            $table->text('reason')->nullable();
            $table->jsonb('metadata');
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('cash_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('cash_shift_id');
            $table->enum('movement_type', ['CASH_IN', 'CASH_OUT', 'POST_CLOSE_ADJUSTMENT']);
            $table->bigInteger('amount');
            $table->text('reason');
            $table->foreignId('actor_user_id');
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign(['cash_shift_id', 'outlet_id'], 'cash_movements_shift_outlet_fk')->references(['id', 'outlet_id'])->on('cash_drawer_shifts')->restrictOnDelete();
            $table->foreign(['actor_user_id', 'outlet_id'], 'cash_movements_actor_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
        });

        Schema::create('bad_debt_write_offs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignId('order_id')->unique();
            $table->foreignId('approval_request_id')->unique();
            $table->foreignId('requested_by_user_id');
            $table->foreignId('approved_by_user_id');
            $table->bigInteger('amount');
            $table->text('reason');
            $table->timestampTz('approved_at');
            $table->foreign(['order_id', 'outlet_id'], 'losses_order_outlet_fk')->references(['id', 'outlet_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['approval_request_id', 'order_id'], 'losses_approval_order_fk')->references(['id', 'order_id'])->on('approval_requests')->restrictOnDelete();
            $table->foreign(['requested_by_user_id', 'outlet_id'], 'losses_requester_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
            $table->foreign(['approved_by_user_id', 'outlet_id'], 'losses_approver_outlet_fk')->references(['id', 'outlet_id'])->on('users')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_cash_shift_required CHECK (method <> 'CASH' OR status NOT IN ('IN_PROGRESS', 'NEEDS_REVIEW', 'CONFIRMED') OR cash_shift_id IS NOT NULL)");

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_amounts_valid CHECK (currency = 'IDR' AND amount_due >= 0 AND amount_tendered >= 0 AND change_amount >= 0 AND verified_received_amount >= 0)");

        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_gateway_ref_valid CHECK (gateway_reference_id IS NULL OR gateway_provider IS NOT NULL)');

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_qris_attempt_valid CHECK (method <> 'QRIS_GATEWAY' OR (merchant_attempt_ref IS NOT NULL AND gateway_provider IS NOT NULL))");

        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_reconciliation_not_settled CHECK (status <> 'CONFIRMED' OR receipt_disposition IS DISTINCT FROM 'RECONCILIATION_ONLY')");

        DB::statement("ALTER TABLE refunds ADD CONSTRAINT refunds_cash_shift_required CHECK (refund_method <> 'CASH' OR status NOT IN ('DISBURSEMENT_IN_PROGRESS', 'DISBURSEMENT_NEEDS_REVIEW', 'COMPLETED') OR cash_shift_id IS NOT NULL)");

        DB::statement('ALTER TABLE refunds ADD CONSTRAINT refunds_amount_positive CHECK (amount > 0)');

        DB::statement('ALTER TABLE cash_drawer_shifts ADD CONSTRAINT cash_shifts_amounts_valid CHECK (opening_balance >= 0 AND actual_cash_counted >= 0)');

        DB::statement("ALTER TABLE cash_movements ADD CONSTRAINT cash_movements_amount_valid CHECK (amount <> 0 AND (movement_type = 'POST_CLOSE_ADJUSTMENT' OR amount > 0))");

        DB::statement('ALTER TABLE bad_debt_write_offs ADD CONSTRAINT losses_amount_and_approval_valid CHECK (amount >= 0 AND approved_by_user_id <> requested_by_user_id)');

        DB::statement("ALTER TABLE production_tickets ADD CONSTRAINT tickets_parent_valid CHECK ((ticket_type = 'PRIMARY' AND parent_ticket_id IS NULL) OR (ticket_type = 'REMAKE' AND parent_ticket_id IS NOT NULL AND parent_ticket_id <> id AND approval_request_id IS NOT NULL))");

        DB::statement('ALTER TABLE ticket_items ADD CONSTRAINT ticket_items_quantity_positive CHECK (quantity > 0)');

        DB::statement("CREATE UNIQUE INDEX cash_shifts_open_drawer_unique ON cash_drawer_shifts (outlet_id, drawer_code) WHERE status = 'OPEN'");

        DB::statement("CREATE UNIQUE INDEX payments_confirmed_order_unique ON payments (order_id) WHERE status = 'CONFIRMED'");

        DB::statement('CREATE UNIQUE INDEX payments_gateway_ref_unique ON payments (gateway_provider, gateway_reference_id) WHERE gateway_reference_id IS NOT NULL');

        DB::statement('CREATE UNIQUE INDEX payments_merchant_attempt_unique ON payments (gateway_provider, merchant_attempt_ref) WHERE merchant_attempt_ref IS NOT NULL');

        DB::statement("CREATE UNIQUE INDEX payments_active_qris_unique ON payments (order_id) WHERE method = 'QRIS_GATEWAY' AND status IN ('PENDING', 'IN_PROGRESS', 'NEEDS_REVIEW') AND receipt_disposition IS DISTINCT FROM 'RECONCILIATION_ONLY'");

        DB::statement("CREATE UNIQUE INDEX tickets_primary_order_unique ON production_tickets (order_id) WHERE ticket_type = 'PRIMARY'");

        DB::statement('CREATE UNIQUE INDEX tickets_remake_approval_unique ON production_tickets (approval_request_id) WHERE approval_request_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('bad_debt_write_offs');
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('ticket_events');
        Schema::dropIfExists('ticket_items');
        Schema::dropIfExists('production_tickets');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('cash_drawer_shifts');
    }
};
