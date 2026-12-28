# KopiHub — Database Design (Phase 2B)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Target RDBMS:** PostgreSQL
- **Cakupan:** MVP Pilot — 1 Outlet Coffee Shop, Dine-In Only
- **Keputusan Arsitektur Terkait:** [ADR-002 — Pemisahan Lifecycle Order, Payment, dan Kitchen dengan Partial Unique Indexes](adr/ADR-002-decoupled-order-payment-kitchen-lifecycles.md)

---

## 1. Konvensi Data & Target Database

1. **RDBMS Target — PostgreSQL:** Dipilih karena dukungan native terhadap **Partial Unique Indexes**, tipe **`JSONB`** untuk snapshot opsi/harga dan metadata audit, serta penguncian baris transaksi (`SELECT ... FOR UPDATE`).
2. **Dual Identifier:** Setiap tabel operasional memiliki `id` (`BIGINT` auto-increment untuk performa join/index) serta `public_id` (`ULID/UUID` unik) untuk URL/API agar ID internal tidak terekspos secara sekuensial.
3. **Representasi Uang (`BIGINT`):** Seluruh nominal Rupiah disimpan sebagai bilangan bulat **`BIGINT`** (tanpa *floating-point*) agar kalkulasi harga, pembulatan (`R-047`), refund, dan rekap shift presisi penuh.
4. **Waktu & Zona Waktu (`TIMESTAMPTZ`):** Semua kolom waktu disimpan dalam UTC (`TIMESTAMPTZ`) dan memisahkan waktu buat pesanan (`orders.placed_at`), waktu dana terkonfirmasi (`payments.confirmed_at`), dan shift tindakan kasir (`cash_shift_id`) sesuai `R-042`.
5. **Kesiapan Multi-Outlet (`outlet_id`):** Seluruh tabel domain utama menyertakan `outlet_id` agar ekspansi ke `BL-052` (Setelah MVP) tidak membutuhkan migrasi ulang skema inti.
6. **Batasan Scope MVP (`K-01`, `K-04`):** Skema MVP **tidak** membuat tabel inventory/BOM (`ingredients`, `product_recipes`, `inventory_logs`) maupun `bills` multi-ronde/split-bill.

---

## 2. Entity Relationship Diagram (Core MVP)

```mermaid
erDiagram
    OUTLETS ||--o{ TABLES : has
    OUTLETS ||--o{ USERS : employs
    OUTLETS ||--o{ CATEGORIES : organizes
    OUTLETS ||--o{ MODIFIER_GROUPS : defines
    OUTLETS ||--o{ ORDERS : receives
    OUTLETS ||--o{ CASH_DRAWER_SHIFTS : operates

    TABLES ||--o{ GUEST_SESSIONS : hosts
    GUEST_SESSIONS ||--o{ ORDERS : places
    TABLES ||--o{ ORDERS : assigned_to

    CATEGORIES ||--o{ PRODUCTS : contains
    PRODUCTS ||--o{ PRODUCT_MODIFIER_GROUPS : uses
    MODIFIER_GROUPS ||--o{ PRODUCT_MODIFIER_GROUPS : attached_to
    MODIFIER_GROUPS ||--o{ MODIFIER_OPTIONS : has

    ORDERS ||--o{ ORDER_ITEMS : contains
    PRODUCTS ||--o{ ORDER_ITEMS : ordered_as
    ORDERS ||--o{ PAYMENTS : paid_by
    ORDERS ||--o{ REFUNDS : refunded_via
    ORDERS ||--o| BAD_DEBT_WRITE_OFFS : closed_as_loss
    ORDERS ||--o| RECEIPTS : generates
    ORDERS ||--o{ PRODUCTION_TICKETS : triggers

    PRODUCTION_TICKETS ||--o{ TICKET_ITEMS : includes
    ORDER_ITEMS ||--o{ TICKET_ITEMS : fulfills
    PRODUCTION_TICKETS ||--o{ TICKET_EVENTS : logs

    USERS ||--o{ CASH_DRAWER_SHIFTS : opens_closes
    CASH_DRAWER_SHIFTS ||--o{ PAYMENTS : collects
    CASH_DRAWER_SHIFTS ||--o{ REFUNDS : disburses_cash
    CASH_DRAWER_SHIFTS ||--o{ CASH_MOVEMENTS : records

    USERS ||--o{ APPROVAL_REQUESTS : requests_or_decides
    APPROVAL_REQUESTS ||--o| PRODUCTION_TICKETS : authorizes_remake
    APPROVAL_REQUESTS ||--o| REFUNDS : authorizes_refund
    APPROVAL_REQUESTS ||--o| BAD_DEBT_WRITE_OFFS : authorizes_loss
    USERS ||--o{ AUDIT_LOGS : performs
```

---

## 3. Definisi Entitas & Struktur Tabel per Domain

### 3.1 Domain `Outlet`
- **`outlets`**:
  - `id` (PK), `public_id` (unique), `name`, `timezone`
  - `is_service_open` (bool), `service_paused_reason` (nullable text), `service_status_changed_by` (FK `users`), `service_status_changed_at` (`TIMESTAMPTZ`) — kontrol buka/jeda layanan (`R-026`, `R-046`)
  - `tax_rate_bps` (int), `service_charge_bps` (int), `tax_includes_service` (bool, default subtotal), `rounding_mode` (`NONE | NEAREST_100 | DOWN_100 | UP_100`), `pricing_config_version` (int). Dasar pajak dan tarif disimpan pada `outlet_pricing_versions` dan snapshot order (`R-047`).
  - `pay_at_outlet_default_minutes` (int, default `15`), `pay_at_outlet_active_minutes` (nullable int), `pay_at_outlet_extended_until` (nullable `TIMESTAMPTZ`) — perpanjangan & pemulihan otomatis durasi bayar di outlet (`D-007`–`D-011`)
  - `pay_later_enabled` (bool), `pay_later_max_amount` (nullable `BIGINT` — batas nominal per pesanan yang dapat diinput/diubah manajer), `pay_later_max_active_per_session` (int, default `3` — batas pesanan Bayar belakangan aktif per sesi meja, dapat disesuaikan manajer) — pengaman Bayar belakangan (`BLG-01`, `OQ-P1-02`)
  - `created_at`, `updated_at`
- **`outlet_pricing_versions`**:
  - `id` (PK), `outlet_id` (FK), `version` (int), `tax_rate_bps`, `service_charge_bps`, `rounding_mode`, `effective_from` (`TIMESTAMPTZ`), `created_by` (FK `users`)
- **`tables`**:
  - `id` (PK), `outlet_id` (FK), `table_number` (varchar), `qr_token` (varchar unique acak non-sekuensial), `qr_version` (int), `is_active` (bool), `created_at`, `updated_at`

### 3.2 Domain `Identity`
- **`users`**:
  - `id` (PK), `public_id` (unique), `outlet_id` (FK), `name`, `email` / `username` (unique), `password`, `role` (`MANAGER | CASHIER | BARISTA`), `can_deliver` (bool — kewenangan pengantar per akun `R-045`, `R-046`), `is_active` (bool), `token_version` (int — pencabutan sesi perangkat `R-051`), `created_at`, `updated_at`
  - Migrasi M1 mempertahankan email starter dan mengisi ULID pengguna yang sudah ada. Pengguna tanpa outlet atau peran tetap nonaktif. Constraint menolak aktivasi sebelum outlet dan peran terisi.
- **`approval_requests`** (*Remote Approval* — `OQ-P1-04` Opsi 1):
  - `id` (PK), `public_id` (unique), `outlet_id` (FK), `request_type` (`TICKET_CORRECTION | CANCELLATION | REFUND | REMAKE | BAD_DEBT_WRITE_OFF`), `order_id` (FK), `requested_by` (FK `users`), `reason` (text NOT NULL), `payload` (`JSONB`), `status` (`PENDING | APPROVED | REJECTED`), `decided_by` (nullable FK `users`), `decision_note` (nullable text), `decided_at` (nullable `TIMESTAMPTZ`), `created_at`
  - **Constraint DB:** `CHECK (decided_by IS NULL OR decided_by <> requested_by)` menjamin larangan *self-approval* (`R-046`).
- **`audit_logs`** (*append-only*):
  - `id` (PK), `outlet_id` (FK), `actor_user_id` (nullable FK `users`), `actor_type` (`STAFF | GUEST | SYSTEM`), `action` (varchar), `subject_type` (varchar), `subject_id` (`BIGINT`), `reason` (nullable text), `metadata` (`JSONB`), `correlation_id` (uuid), `created_at` (`TIMESTAMPTZ`)

### 3.3 Domain `Catalog`
- **`categories`**: `id`, `outlet_id` (FK), `name`, `sort_order` (int), `is_active` (bool)
- **`products`**: `id`, `public_id` (unique), `outlet_id` (FK), `category_id` (FK), `name`, `description`, `base_price` (`BIGINT`), `is_available` (bool — status manual `D-018`), `is_active` (bool), `updated_by` (nullable FK `users`), `updated_at`
- **`modifier_groups`**: `id`, `outlet_id` (FK), `name`, `is_required` (bool), `min_select` (int), `max_select` (int), `sort_order` (int)
- **`modifier_options`**: `id`, `outlet_id` (FK), `modifier_group_id` (FK), `name`, `price_delta` (`BIGINT`), `is_available` (bool — satu toggle menutup opsi untuk semua menu terkait `R-002`), `is_active` (bool), `sort_order` (int)
- **`product_modifier_groups`** (pivot): `product_id` (FK), `modifier_group_id` (FK), `sort_order` (int)

### 3.4 Domain `Ordering`
- **`guest_sessions`** (`OQ-P1-03` Final Decision Opsi 2):
  - `id` (PK), `outlet_id` (FK), `table_id` (FK), `session_token_hash` (char(64) unique), `qr_version_at_scan` (int), `status` (`ACTIVE | ENDED`), `last_active_at` (`TIMESTAMPTZ`), `expires_at` (`TIMESTAMPTZ`), `ended_at` (nullable `TIMESTAMPTZ`), `ended_by_user_id` (nullable FK `users`), `end_reason` (nullable varchar: `TTL_EXPIRED | QR_ROTATED | STAFF_CLEARED_TABLE`), `created_at`
  - **Aturan `R-044`:** Ketika `status = 'ENDED'`, sesi tidak dapat mengirim pesanan baru (wajib scan QR aktif), namun tetap berhak melacak dan melunasi pesanan aktif yang sudah diterima sebelumnya.
- **`orders`**:
  - `id` (PK), `public_id` (unique), `outlet_id` (FK), `table_id` (FK), `guest_session_id` (nullable FK `guest_sessions` — null untuk walk-in POS `R-019`), `created_by_user_id` (nullable FK `users`), `short_code` (varchar(10)), `receipt_sequence_no` (nullable varchar)
  - `payment_flow` (`QRIS_PREPAID | PAY_AT_OUTLET_PREPAID | PAY_LATER_POSTPAID`)
  - `order_status` (`OPEN | COMPLETED | CANCELLED | EXPIRED | WRITTEN_OFF`)
  - `payment_status` (`UNPAID | IN_PROGRESS | NEEDS_REVIEW | PAID | REFUND_PENDING | REFUNDED | WRITTEN_OFF`)
  - `subtotal` (`BIGINT`), `service_charge` (`BIGINT`), `tax_amount` (`BIGINT`), `rounding_adjustment` (`BIGINT`), `grand_total` (`BIGINT`), `pricing_config_version` (int), `pricing_snapshot` (`JSONB` — rincian tarif saat order diterima `R-047`)
  - `payment_expires_at` (nullable `TIMESTAMPTZ`), `replacement_reason` (nullable, termasuk `PAID_PRICE_INCREASE`), `replaced_from_order_id` (nullable self-FK `orders` — jejak pesan ulang `R-009`, koreksi mandiri `R-016`, & penggantian pasca-refund `BLG-06`), `idempotency_key` (nullable varchar)
  - `placed_at` (`TIMESTAMPTZ`), `closed_at` (nullable `TIMESTAMPTZ`)
- **`order_items`**:
  - `id` (PK), `order_id` (FK), `product_id` (FK), `product_name_snapshot` (varchar), `unit_base_price` (`BIGINT`), `modifiers_total_per_unit` (`BIGINT`), `quantity` (int), `line_total` (`BIGINT`), `notes` (nullable text), `modifiers_snapshot` (`JSONB`), `item_status` (`ACTIVE | CANCELLED`), `created_at`, `updated_at`
- **`order_revisions`**:
  - `id` (PK), `order_id` (FK), `approval_request_id` (nullable FK), `changed_by_user_id` (FK `users`), `customer_confirmed` (bool), `before_snapshot` (`JSONB`), `after_snapshot` (`JSONB`), `price_delta` (`BIGINT`), `created_at` (`R-039`)

### 3.5 Domain `Payment`
- **`payments`**:
  - `id` (PK), `public_id` (unique), `outlet_id` (FK), `order_id` (FK), `cash_shift_id` (nullable FK `cash_drawer_shifts` — wajib terisi bila tunai `R-042`), `confirmed_by_user_id` (nullable FK `users`)
  - `method` (`QRIS_GATEWAY | CASH | EDC_DEBIT | EDC_CREDIT | STATIC_QRIS_POS`)
  - `status` (`PENDING | IN_PROGRESS | CONFIRMED | NEEDS_REVIEW | FAILED | EXPIRED | CANCELLED`)
  - `amount_due` (`BIGINT`), `amount_tendered` (nullable `BIGINT`), `change_amount` (`BIGINT` default `0`), `gateway_provider` (nullable varchar), `gateway_reference_id` (nullable varchar), `qris_payload` (nullable text), `qris_expires_at` (nullable `TIMESTAMPTZ`), `external_proof_ref` (nullable varchar)
  - `review_resolution` (nullable varchar: `CONFIRMED_PAID | RELEASED_UNPAID | REFUND_REQUIRED | REFUNDED`), `review_resolved_by` (nullable FK `users`), `review_resolved_at` (nullable `TIMESTAMPTZ`), `idempotency_key` (nullable varchar), `initiated_at` (`TIMESTAMPTZ`), `started_by_user_id` dan `pos_session_reference` (nullable untuk gateway), `merchant_attempt_ref` (referensi stabil sebelum request keluar), `provider_paid_at` (nullable), `verified_received_amount` (nullable), `currency` (IDR), `receipt_disposition` (`ORDER_SETTLEMENT | RECONCILIATION_ONLY`, nullable sebelum verifikasi), `confirmed_at` (nullable `TIMESTAMPTZ`)
- **`refunds`**:
  - `id` (PK), `public_id` (unique), `outlet_id` (FK), `order_id` (FK), `payment_id` (FK), `approval_request_id` (FK — wajib persetujuan manajer `R-018`), `cash_shift_id` (nullable FK `cash_drawer_shifts` — mencatat laci shift aktual yang mengeluarkan uang tunai `R-042`)
  - `refund_method` (`CASH | NON_CASH`), `amount` (`BIGINT`), `reason` (text), `status` (`WAITING_WITHDRAWAL | APPROVED_PENDING_DISBURSEMENT | DISBURSEMENT_IN_PROGRESS | DISBURSEMENT_NEEDS_REVIEW | COMPLETED | VOIDED`), `proof_reference` (nullable varchar), `disbursed_by_user_id` (nullable FK `users`), `disbursement_reference` (nullable, unique), `disbursement_started_at` (nullable), `completed_at` (nullable `TIMESTAMPTZ`), `created_at`
- **`receipts`**:
  - `id` (PK), `public_id` (unique), `outlet_id` (FK), `order_id` (FK), `payment_id` (FK), `receipt_number` (varchar unique per outlet), `receipt_snapshot` (`JSONB`), `issued_at` (`TIMESTAMPTZ`), `last_printed_at` (nullable `TIMESTAMPTZ`), `print_count` (int default `0`)
- **`payment_webhook_events`**:
  - `id` (PK), `provider` (varchar), `external_event_id` (varchar), `gateway_reference_id` (varchar), `payload` (`JSONB`), `signature_valid` (bool), `processing_status` (`RECEIVED | PROCESSED | IGNORED | FAILED`), `processed_at` (nullable `TIMESTAMPTZ`), `created_at`

### 3.6 Domain `Kitchen`
- **`production_tickets`**:
  - `id` (PK), `public_id` (unique), `outlet_id` (FK), `order_id` (FK), `table_id` (FK — ikut terbarui saat pindah meja `R-027`), `ticket_type` (`PRIMARY | REMAKE`), `parent_ticket_id` (nullable self-FK `production_tickets`), `approval_request_id` (nullable FK `approval_requests` — untuk racik ulang `R-050`)
  - `production_status` (`QUEUED | BREWING | READY | CANCELLED`), `delivery_status` (`NOT_READY | WAITING_PICKUP | DELIVERING | DELIVERED | CANCELLED`)
  - `claimed_by_barista_id` (nullable FK `users`), `assigned_runner_id` (nullable FK `users` — 1 pengantar aktif per tiket `R-045`), `has_issue` (bool default `false`), `issue_note` (nullable text)
  - `revision` (int), `pending_cancellation_approval_id` (nullable FK), `queued_at` (`TIMESTAMPTZ` — urutan antrean FIFO `R-013`), `brewing_started_at`, `ready_at`, `delivered_at`, `cancelled_at`
- **`ticket_items`**:
  - `id` (PK), `production_ticket_id` (FK), `order_item_id` (FK), `quantity` (int — mendukung racik ulang sebagian item `R-050`), `item_issue_status` (`OK | PROBLEM | CANCELLED`), `issue_reason` (nullable text)
- **`ticket_events`** (*append-only*):
  - `id` (PK), `production_ticket_id` (FK), `actor_user_id` (nullable FK `users`), `event_type` (`CREATED | CLAIMED | READY | ISSUE_FLAGGED | RUNNER_CLAIMED | RUNNER_HANDOFF | RETURNED_TO_READY | DELIVERED | TABLE_MOVED | STOP_REQUESTED | ITEMS_WITHDRAWN | DELIVERY_CONFIRMED_DURING_STOP | CANCELLED`), `reason` (nullable text), `metadata` (`JSONB`), `created_at` (`TIMESTAMPTZ`)

### 3.7 Domain `Shift`
- **`cash_drawer_shifts`**:
  - `id` (PK), `public_id` (unique), `outlet_id` (FK), `drawer_code` (varchar default `'MAIN'`), `opened_by_user_id` (FK `users`), `closed_by_user_id` (nullable FK `users`), `status` (`OPEN | CLOSED`), `opening_balance` (`BIGINT`), `expected_cash_balance` (nullable `BIGINT`), `actual_cash_counted` (nullable `BIGINT`), `variance_amount` (nullable `BIGINT`), `variance_reason` (nullable text), `handover_snapshot` (`JSONB` — tagihan terbuka, `NEEDS_REVIEW`, & refund tertunda saat serah terima `R-042`), `opened_at`, `closed_at`
- **`cash_movements`**:
  - `id` (PK), `outlet_id` (FK), `cash_shift_id` (FK `cash_drawer_shifts`), `movement_type` (`CASH_IN | CASH_OUT | POST_CLOSE_ADJUSTMENT`), `amount` (`BIGINT`), `reason` (text NOT NULL), `actor_user_id` (FK `users`), `created_at` (`TIMESTAMPTZ`), `idempotency_key` (hash nullable, unik per shift jika terisi). Koreksi setelah tutup menambah entri bertanda tanpa mengubah saldo dan snapshot saat penutupan.
- **`bad_debt_write_offs`**:
  - `id` (PK), `outlet_id` (FK), `order_id` (FK), `approval_request_id` (FK `approval_requests`), `requested_by_user_id` (FK `users`), `approved_by_user_id` (FK `users`), `amount` (`BIGINT`), `reason` (text), `approved_at` (`TIMESTAMPTZ`)

---

## 4. Constraints, Indexes & Data Integrity

### Partial Unique Indexes Kritis (PostgreSQL)

| Tabel & Kolom Index | Kondisi `WHERE` | Invarian yang Dijamin |
| --- | --- | --- |
| `orders (outlet_id, short_code)` | `order_status = 'OPEN'` | Kode singkat unik di antara pesanan aktif lintas shift (`R-043`). |
| `payments (order_id)` | `status = 'CONFIRMED'` | Maksimal 1 pembayaran terkonfirmasi per pesanan (`R-029`, `AC-040`, `BLG-06`). |
| `payments (order_id)` | Metode POS, `status IN ('IN_PROGRESS', 'NEEDS_REVIEW')`, dan bukan `RECONCILIATION_ONLY` | Satu percobaan penerimaan POS aktif per order, meski terminal memilih metode berbeda. |
| `payments (order_id, idempotency_key)` | Metode POS dan kunci terisi | Kunci mulai pembayaran tidak dapat menciptakan percobaan lain untuk order yang sama. |
| `payments (gateway_provider, gateway_reference_id)` | `gateway_reference_id IS NOT NULL` | Satu transaksi gateway hanya memicu satu record pembayaran. |
| `payment_webhook_events (provider, external_event_id)` | — (Full Unique) | Webhook retry penyedia QRIS hanya diproses satu kali (`R-038`). |
| `production_tickets (order_id)` | `ticket_type = 'PRIMARY'` | Maksimal tepat 1 tiket produksi utama per pesanan (`R-037`, `AC-054`). |
| `production_tickets (approval_request_id)` | `approval_request_id IS NOT NULL` | Persetujuan racik ulang tidak dapat membuat tiket ganda (`AC-067`). |
| `cash_drawer_shifts (outlet_id, drawer_code)` | `status = 'OPEN'` | Maksimal 1 shift aktif per laci pada satu waktu (`R-030`, `AC-041`). |
| `bad_debt_write_offs (order_id)` | — (Full Unique) | Tagihan tidak tertagih hanya dicatat sebagai kerugian satu kali (`AC-014`). |

### Constraint tambahan C-01 sampai C-06

- Unik pada order asal untuk `replacement_reason = 'PAID_PRICE_INCREASE'`. Aksi pengganti memeriksa refund penuh selesai dan menyimpan satu hasil, termasuk bila dua perangkat memakai key berbeda.
- Unik pada order asal untuk `replacement_reason IN ('EXPIRED_REORDER', 'CANCELLED_CORRECTION')`. Pembatalan dan validasi dana mengunci order asal. Pembuatan pengganti memakai lock outlet dan order asal, sehingga kasir dan pelanggan berbagi satu pengganti walaupun kunci kirim berbeda.
- Unik pada `(gateway_provider, merchant_attempt_ref)` untuk QRIS. Maksimal satu percobaan yang masih payable atau belum pasti per order. Tandai verifikasi dana eksternal terpisah sebagai `RECONCILIATION_ONLY` dan jangan isi status `CONFIRMED` yang diperuntukkan bagi pelunasan order.
- Unik pada `receipts.order_id` dan `receipts.payment_id`. Satu efek refund per `refunds.approval_request_id` dan keterkaitan order/pembayaran sumber yang sama.
- Penerbitan struk menyimpan snapshot item, rincian biaya, meja, nama outlet dan pembayaran terkonfirmasi. Permintaan cetak hanya menaikkan `print_count` dan memperbarui `last_printed_at` dalam satu operasi pada baris struk. Hasil printer fisik tidak mengubah data transaksi.
- Pada simulator Laravel, bukti pembayaran internal tersimpan di `payment_webhook_events` dengan penyedia `SIMULATOR`, satu event bayar per referensi. Keaslian berasal dari sumber internal Laravel. Pelunasan, struk, tiket utama dan perubahan event ke `PROCESSED` berada dalam satu transaksi. Event tetap `RECEIVED` jika transaksi gagal dan dapat diproses ulang.
- Percobaan pembayaran atau pencairan tunai yang sudah dimulai merujuk shift aktual. Koreksi status dengan bukti dan identitas aksi. Simpan pencatatan pemohon pembatalan, versi tiket, item target dan hasil konfirmasi pengantar.
- Kuota refund dihitung dengan menjumlahkan `WAITING_WITHDRAWAL`, `APPROVED_PENDING_DISBURSEMENT`, `DISBURSEMENT_IN_PROGRESS`, `DISBURSEMENT_NEEDS_REVIEW` dan `COMPLETED` untuk pembayaran sumber. `VOIDED` melepaskan kuota. Pengecekan kuota dan tulis komitmen memakai lock order yang sama.

### Index Performa Operasional
- `production_tickets (outlet_id, production_status, queued_at)` — query antrean FIFO KDS (`R-013`).
- `orders (outlet_id, order_status, payment_expires_at)` — scheduler kedaluwarsa Bayar di outlet (`D-007`).
- `orders (outlet_id, payment_status, placed_at)` — filter daftar kerja kasir (`R-028`).
- `orders (outlet_id, idempotency_key)` (unique where not null) — idempotensi pengiriman pesanan saat koneksi putus (`R-033`).

---

## 5. Transaction Boundaries & Concurrency Handling

1. **Konfirmasi Pembayaran Ganda (2 Terminal / Webhook Retry):**
   - Dijalankan dalam `DB::transaction()` dengan `SELECT ... FOR UPDATE` pada baris `orders`.
   - Jika `payments` berstatus `CONFIRMED` sudah ada, transaksi mengembalikan hasil yang sudah ada (idempoten, `R-029`, `AC-040`).
   - Untuk tunai, memverifikasi laci shift berstatus `OPEN` (`R-042`).
   - Menyimpan `payments`, `receipts`, dan (jika jalur prabayar) memanggil `CreateProductionTicketAction` dalam transaksi yang sama; event WebSocket hanya dipicu lewat `ShouldDispatchAfterCommit`.
2. **Tenggat, percobaan, dan konfirmasi:**
   - `start-payment`, konfirmasi, expiry, perpanjangan, pembatalan dan reorder membaca ulang order serta percobaan setelah lock. Aksi start pada atau sesudah tenggat ditolak. Scheduler menempatkan hasil yang belum pasti dalam pemeriksaan. Dua terminal merujuk percobaan yang sama.
   - Untuk perpanjangan, serialisasikan perubahan periode dengan penerbitan order baru. Perbarui order yang masih memenuhi syarat dengan tenggat dari waktu penerbitan kode. Order baru membaca akhir periode pada waktu request.
   - Gateway dipanggil di luar transaksi. Webhook dan query status memakai aksi keputusan yang sama. Saat dana masuk ke order terminal, catat penerimaan untuk rekonsiliasi tanpa mengubah order atau menerbitkan tiket.

3. **Klaim Tiket Barista & Staf Antar Bersamaan (`R-031`, `R-045`):**
   - Menggunakan *conditional atomic update* pada `production_tickets` (`WHERE id = ? AND production_status = 'QUEUED' AND claimed_by_barista_id IS NULL` untuk barista; `WHERE id = ? AND production_status = 'READY' AND delivery_status = 'WAITING_PICKUP' AND assigned_runner_id IS NULL` untuk pengantar). Hanya request pertama yang menang (`affected_rows === 1`).
4. **Bayar Belakangan (`D-008`, `D-012`):**
   - Pembuatan `orders` + `production_tickets` (`PRIMARY`) dieksekusi dalam satu `DB::transaction()`. Pelunasan di akhir kunjungan hanya memperbarui `payments`, `orders`, dan `receipts` tanpa menyentuh `production_tickets`.

5. **Pelunasan, kerugian dan refund:** kunci order sebelum validasi dan mutasi. Pencairan, konfirmasi penerimaan dan tutup laci bersaing pada row shift yang sama. Untuk aksi yang memerlukan keduanya, ambil lock **order → shift**. Tutup shift mengunci shift, memeriksa percobaan tunai yang belum pasti dan menyusun snapshot dari penerimaan/pengeluaran yang sudah terkonfirmasi. Mutasi kas non-penjualan juga mengunci shift sebelum menulis.
6. **Persetujuan, penarikan dan penyerahan:** kunci order, lalu tiket. Saat mencatat konfirmasi pengantar, validasi revisi tiket/tujuan dan penugasan aktual. Penyerahan biasa, penarikan, pencatatan hasil pengantaran selama penghentian, serta perubahan meja/handoff memakai guard yang sama. Simpan aksi, efek dan audit dalam satu commit. Broadcast menyusul setelah commit.
