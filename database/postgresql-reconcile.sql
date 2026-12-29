-- Operational snapshot for AC-069. Keep the output in restricted storage.
\set ON_ERROR_STOP on
BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY;

WITH open_tabs AS (
    SELECT orders.public_id, short_code, tables.table_number, payment_status, grand_total
    FROM orders JOIN tables ON tables.id = orders.table_id
    WHERE order_status = 'OPEN' AND payment_flow = 'PAY_LATER_POSTPAID'
        AND payment_status IN ('UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW')
), review_orders AS (
    SELECT orders.id, orders.public_id, short_code, payment_status, grand_total
    FROM orders
    WHERE payment_status = 'NEEDS_REVIEW' OR EXISTS (
        SELECT FROM payments
        WHERE payments.order_id = orders.id AND payments.status = 'NEEDS_REVIEW'
            AND payments.review_resolution IS DISTINCT FROM 'REFUNDED'
    )
), review_payments AS (
    SELECT payments.public_id, review_orders.public_id AS order_public_id,
        payments.method, payments.amount_due, payments.verified_received_amount,
        payments.receipt_disposition, payments.review_resolution
    FROM payments JOIN review_orders ON review_orders.id = payments.order_id
    WHERE payments.status = 'NEEDS_REVIEW'
        AND payments.review_resolution IS DISTINCT FROM 'REFUNDED'
), active_tickets AS (
    SELECT tickets.public_id, orders.public_id AS order_public_id, tables.table_number,
        tickets.ticket_type, tickets.production_status, tickets.delivery_status, tickets.revision,
        tickets.claimed_by_barista_id, tickets.assigned_runner_id, tickets.has_issue,
        COALESCE((
            SELECT jsonb_agg(jsonb_build_array(order_item_id, quantity, item_issue_status) ORDER BY order_item_id)
            FROM ticket_items WHERE production_ticket_id = tickets.id
        ), '[]'::jsonb) AS items
    FROM production_tickets AS tickets
    JOIN orders ON orders.id = tickets.order_id
    JOIN tables ON tables.id = tickets.table_id
    WHERE tickets.production_status <> 'CANCELLED'
        AND tickets.delivery_status NOT IN ('DELIVERED', 'CANCELLED')
)
SELECT jsonb_build_object(
    'open_tabs', (SELECT COALESCE(jsonb_agg(open_tabs ORDER BY public_id), '[]') FROM open_tabs),
    'open_tabs_total_idr', (SELECT COALESCE(sum(grand_total), 0) FROM open_tabs),
    'review_orders', (SELECT COALESCE(jsonb_agg(to_jsonb(review_orders) - 'id' ORDER BY public_id), '[]') FROM review_orders),
    'review_orders_total_idr', (SELECT COALESCE(sum(grand_total), 0) FROM review_orders),
    'review_payments', (SELECT COALESCE(jsonb_agg(review_payments ORDER BY public_id), '[]') FROM review_payments),
    'review_payments_due_idr', (SELECT COALESCE(sum(amount_due), 0) FROM review_payments),
    'active_tickets', (SELECT COALESCE(jsonb_agg(active_tickets ORDER BY public_id), '[]') FROM active_tickets)
);

COMMIT;
