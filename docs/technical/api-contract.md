# KopiHub — API & Route Contract (Phase 2C)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Cakupan:** MVP Pilot — 1 Outlet Coffee Shop, Dine-In Only
- **Stack Routing:** Inertia.js v3 (`routes/web.php` + Laravel Wayfinder) & Stateless Webhook API (`routes/api.php`)

---

## 1. Arsitektur Routing & Header Standar

1. **Inertia Web Routes (`routes/web.php` + Wayfinder):**
   - Seluruh layar internal (**Guest QR**, **POS Kasir**, **KDS Barista**, **Staf Antar**, **Panel Manajer**) dilayani melalui route web Inertia v3 dengan proteksi CSRF dan session cookie bawaan. Frontend mengimpor fungsi route bertipe aman dari Wayfinder (tanpa hardcoded URL).
2. **Stateless External API (`routes/api.php`):**
   - Hanya digunakan untuk endpoint integrasi eksternal (**Webhook QRIS Gateway**) tanpa session/CSRF, dilindungi verifikasi signature penyedia.
3. **Header Standar Mutasi & Pelacakan:**
   - **`Idempotency-Key`:** Wajib dikirim klien pada operasi mutasi kritis (submit/reorder/pengganti, permintaan QRIS, mulai/konfirmasi pembayaran, approval, mulai/konfirmasi/resolusi pencairan, konfirmasi hasil penarikan) untuk mencegah duplikasi saat koneksi terputus atau ketukan ganda (`R-029`, `R-033`).
   - **`X-Correlation-Id`:** Dihasilkan/diteruskan pada setiap request dan webhook untuk merantai log JSON dan `audit_logs`.

Middleware fondasi M1 meneruskan UUID yang valid atau membuat UUID baru, lalu mengembalikannya pada respons, termasuk respons error. Rute yang memakai alias `idempotent` menerima key sepanjang 1–128 karakter yang terdiri dari huruf dan angka ASCII atau karakter `.`, `_`, `:`, dan `-`. Persyaratan replay, cakupan aktor dan pencatatan efek berlaku di aksi domain yang memakai key tersebut.

---

## 2. Daftar Endpoint per Surface

### 2.1 Guest QR Ordering (`/q/...`, `/menu`, `/orders/...`)
Akses tanpa login (`R-010`), dilindungi middleware `ResolveGuestTableSession` (cookie `HttpOnly`, `SameSite=Lax`, terikat `guest_sessions.session_token_hash`).

| Method & Route | Middleware / Auth | Fungsi Utama & Aturan Bisnis |
| --- | --- | --- |
| `GET /q/{qrToken}` | Public | Validasi `tables.qr_token` aktif; buat/perbarui `guest_sessions` (`ACTIVE`); redirect ke `/menu`. QR yang telah diganti ditolak (`R-027`). |
| `GET /menu` | `guest.session` | Mengirim status layanan outlet (`R-026`), info meja aktif, kategori, produk, modifier, serta status ketersediaan manual terkini (`D-018`). |
| `POST /orders` | `guest.session`, `outlet.open`, `idempotent` | Validasi ulang meja, status layanan, harga/pajak/pembulatan, ketersediaan item, serta batas `Bayar belakangan` (`R-041`, `BLG-01`). Menolak `403 TABLE_SESSION_ENDED` jika sesi meja sudah `ENDED` (`OQ-P1-03`). |
| `GET /orders/{order:public_id}` | `guest.session` (pemilik sesi) | Pelacakan status pembayaran dan produksi secara terpisah (`R-012`) serta daftar pesanan sesi saat ini (`R-044`). Tetap bisa diakses walau sesi sudah `ENDED` (`R-044`). |
| `POST /orders/{order:public_id}/qris` | Sesi pemilik dan Idempotency-Key. Kembalikan ID percobaan, status dan payload QR jika sudah tersedia. Saat timeout, kembalikan status hasil belum pasti untuk referensi yang sama. QR baru hanya tersedia setelah percobaan lama terselesaikan. |
| `POST /orders/{order:public_id}/cancel` | `guest.session` (pemilik sesi) | Pembatalan mandiri sebelum bayar khusus jalur `PAY_AT_OUTLET_PREPAID` jika belum ada transaksi `IN_PROGRESS`/`NEEDS_REVIEW` (`R-016`); mengembalikan item untuk diisi ke keranjang. |
| `POST /orders/{order:public_id}/reorder` | `guest.session` (pemilik sesi), `outlet.open`, `idempotent` | Pesan ulang dari pesanan kedaluwarsa (`R-009`) jika sesi masih `ACTIVE` dan tidak ada pembayaran tertunda. |
| `GET /orders/{order:public_id}/receipt` | `guest.session` / Staff | Menampilkan struk digital & layout browser print 58mm/80mm (`R-025`, `OQ-P1-05`). |

### 2.2 POS Kasir (`/pos/...`)
Akses: `auth`, peran `CASHIER` atau `MANAGER`.

| Method & Route | Fungsi Utama & Aturan Bisnis |
| --- | --- |
| `GET /pos` | Daftar kerja kasir (`R-028`): pencarian `short_code`, filter meja, kelompok `Menunggu Bayar`, `Tagihan Terbuka`, `Perlu Diperiksa`, `Riwayat`, serta status shift laci aktif. |
| `POST /pos/orders` | Membuat pesanan makan di tempat dari konter POS (`R-019`, dengan `created_by_user_id` terisi). |
| `POST /pos/orders/{order:public_id}/start-payment` | Sebelum menerima dana, kirim metode pembayaran dan Idempotency-Key. Untuk tunai, identifikasi laci aktif. Server memeriksa tenggat terakhir dan mengembalikan percobaan aktif beserta ID/status. Respons membedakan pemilik percobaan yang boleh menerima dana dari terminal kedua yang hanya melihat hasil atau merekonsiliasi bukti (C-03). |
| `POST /pos/orders/{order:public_id}/confirm-payment` | Kirim `attempt_public_id`, jumlah diterima dan bukti yang tersedia. Konfirmasi persis sekali, termasuk pada pemeriksaan yang memenuhi syarat. Jalur prabayar menghasilkan satu tiket, sedangkan pelunasan Bayar belakangan hanya mencatat dana dan struk. |
| `POST /pos/orders/{order:public_id}/resolve-review` | Kirim ID percobaan, keputusan dan bukti. `CONFIRMED_PAID` hanya untuk order OPEN yang memenuhi syarat. `RELEASED_UNPAID` memerlukan verifikasi dana nihil. `REFUND_REQUIRED` mengarahkan penerimaan sah pada order terminal atau lainnya yang tidak dapat melunasi order ke pengajuan refund. |
| `POST /pos/orders/{order:public_id}/move-table` | Pindah meja tujuan antar sebelum `DELIVERED` (`R-027`); memperbarui `orders.table_id` & `production_tickets.table_id`. |
| `POST /pos/orders/{order:public_id}/correct-same-price` | Koreksi opsi berharga sama atas persetujuan pelanggan sebelum `BREWING` dimulai (`R-017`). |
| `POST /pos/orders/{order:public_id}/reorder` | Membantu pesan ulang dari kode kedaluwarsa (`R-009`, `idempotent`). |
| `POST /pos/tables/{table}/clear-session` | **Tombol "Kosongkan Meja" (`OQ-P1-03` Opsi 2):** Mengakhiri `guest_sessions` `ACTIVE` pada meja tersebut (`end_reason = STAFF_CLEARED_TABLE`) tanpa memutus akses lacak/lunas pesanan aktif (`R-044`). |
| `POST /pos/service-status` | Menjeda atau melanjutkan penerimaan pesanan baru dengan alasan wajib (`R-026`, `R-046`). |
| `POST /pos/pay-at-outlet-deadline/extend` | Memperpanjang durasi bayar di outlet saat antrean panjang tanpa persetujuan manajer (`D-010`, `D-011`). |
| `POST /pos/approvals` | Mengajukan **Remote Approval** ke Manajer (`TICKET_CORRECTION`, `REFUND`, `REMAKE`, `BAD_DEBT_WRITE_OFF` per `OQ-P1-04`). |
| `POST /pos/refunds/{refund:public_id}/start-disbursement` | Identifikasi metode dan laci OPEN aktual untuk tunai, lalu catat identitas aksi sebelum dana dipindahkan. Refund menunggu penarikan ditolak. |
| `POST /pos/refunds/{refund:public_id}/disburse` | Catat satu hasil percobaan pencairan dengan bukti penyerahan aktual. Jika hasil belum pasti, bayar ulang ditahan hingga rekonsiliasi. |
| `POST /pos/refunds/{refund:public_id}/resolve-disbursement` | Cocokkan identitas pencairan dan bukti untuk menyelesaikan refund atau melepaskan percobaan yang dipastikan belum memindahkan dana. |
| `POST /pos/orders/{order:public_id}/replacement` | Buat pengganti koreksi harga setelah refund penuh selesai. Validasi persetujuan pelanggan, versi penawaran dan ketersediaan. Sertakan referensi asal dan Idempotency-Key. |
| `POST /pos/shifts/open` | Buka shift laci kasir dengan saldo awal (`R-021`, `R-030`). |
| `POST /pos/shifts/movements` | Catat mutasi kas non-penjualan (`CASH_IN`/`CASH_OUT`) dengan alasan wajib (`R-030`). |
| `POST /pos/shifts/close` | Hitung fisik, catat alasan selisih, dan serah terima tagihan terbuka/tertunda (`R-021`, `R-042`). |
| `PATCH /pos/catalog/availability` | Mengubah status `Tersedia`/`Habis` manual produk atau opsi modifier (`R-001`, `R-002`). |

### 2.3 KDS Barista (`/kds/...`)
Akses: `auth`, peran `BARISTA` (atau `MANAGER`).

| Method & Route | Fungsi Utama & Aturan Bisnis |
| --- | --- |
| `GET /kds` | Menampilkan tiket aktif (`QUEUED`, `BREWING`, `READY`) urut FIFO (`queued_at`) beserta target *partial reload* saat koneksi pulih (`R-031`, `R-033`). |
| `POST /kds/tickets/{ticket:public_id}/claim` | Menandai `BREWING` secara atomik (`R-014`, `R-031`). |
| `POST /kds/tickets/{ticket:public_id}/ready` | Menandai seluruh item tiket siap antar (`READY`, `delivery_status = WAITING_PICKUP`, `R-014`). Ditolak bila masih ada item bermasalah yang belum diselesaikan (`R-032`). |
| `POST /kds/tickets/{ticket:public_id}/items/{ticketItem}/flag-issue` | Menandai item bermasalah + alasan wajib (`R-032`) dan mengirim notifikasi ke POS kasir. |
| `PATCH /kds/catalog/availability` | Mengubah status `Tersedia`/`Habis` manual di bar (`R-001`, `R-002`). |

### 2.4 Staf Antar (`/delivery/...`)
Akses: `auth`, pengguna aktif dengan `can_deliver = true` atau peran `MANAGER` (`R-045`, `R-046`).

| Method & Route | Fungsi Utama & Aturan Bisnis |
| --- | --- |
| `GET /delivery` | Daftar tiket siap antar (`WAITING_PICKUP`) dan yang sedang dibawa (`DELIVERING`). |
| `POST /delivery/tickets/{ticket:public_id}/claim` | Mengambil tiket (`DELIVERING`, atomic claim `R-045`). |
| `POST /delivery/tickets/{ticket:public_id}/handoff` | Serah terima tiket ke staf antar lain yang berwenang beserta riwayat (`R-045`). |
| `POST /delivery/tickets/{ticket:public_id}/return-ready` | Mengembalikan tiket ke `WAITING_PICKUP` beserta alasan wajib bila pelanggan belum ditemukan (`R-045`). |
| `POST /delivery/tickets/{ticket:public_id}/deliver` | Penyerahan biasa oleh pengantar aktif dengan revisi tiket dan tujuan terkini. Jika ada instruksi penarikan, gunakan aksi hasil pengantaran. |
| `POST /delivery/tickets/{ticket:public_id}/resolve-withdrawal` | Pengantar aktif mengirim ID persetujuan, revisi tiket, hasil `WITHDRAWN` atau `ALREADY_DELIVERED`, dan catatan bukti. Efek sesuai C-06 dicatat sekali. |

### 2.5 Panel Manajer (`/manager/...`)
Akses: `auth`, peran `MANAGER`.

| Method & Route | Fungsi Utama & Aturan Bisnis |
| --- | --- |
| `GET /manager/approvals` | Antrean **Remote Approval** (`PENDING` & riwayat keputusan, `OQ-P1-04`). |
| `POST /manager/approvals/{approval:public_id}/approve` | Menyetujui pengajuan; memblokir `403 SELF_APPROVAL_FORBIDDEN` jika `decided_by === requested_by` (`R-046`). Mengeksekusi efek transaksi terkait (`REMAKE`, `REFUND`, `BAD_DEBT_WRITE_OFF`, pembatalan, atau koreksi tiket). Untuk pembatalan saat dibawa, persetujuan memicu instruksi berhenti. Efek akhir dan pencairan menunggu hasil dari pengantar. |
| `POST /manager/approvals/{approval:public_id}/reject` | Menolak pengajuan dengan alasan wajib. |
| `PUT /manager/outlet/settings` | Profil outlet, tarif pajak/service charge/pembulatan (`R-047`), dan toggle/batas Bayar belakangan (`BLG-01`). |
| `GET/POST/PATCH /manager/tables` & `POST .../rotate-qr` | CRUD meja, cetak QR, dan rotasi QR meja (`MR-01`, `R-027`). |
| `GET/POST/PATCH /manager/catalog/*` | Manajemen kategori, produk, modifier group/option, dan harga (`R-022`). |
| `GET/POST/PATCH /manager/staff` & `POST .../revoke-sessions` | Manajemen akun staf, kewenangan `can_deliver`, pemulihan akses, dan pencabutan sesi perangkat hilang (`R-046`, `R-051`). |
| `GET /manager/reports/shifts`, `pilot-metrics`, `audit-logs` | Laporan rekap shift, metrik antrean/durasi tiket pilot (`R-035`, `R-049`), dan audit log (`R-034`). |

### 2.6 Stateless External Webhook (`routes/api.php`)

| Method & Route | Keamanan & Fungsi Utama |
| --- | --- |
| `POST /api/webhooks/qris/{provider}` | Verifikasi autentisitas sesuai kontrak vendor. Catat event secara durable dan cocokkan percobaan dengan merchant/reference/nominal/mata uang. Webhook dan query memakai mesin keputusan yang sama. Order terminal hanya menghasilkan rekonsiliasi, tanpa tiket. |

---

### Baseline rute M1

Login staf tersedia di `GET/POST /login` dan panel operasional staf di `GET /staff`. Panel manajer memakai `GET /manager/outlet/settings`, `/manager/staff`, `/manager/tables`, `/manager/catalog`, `/manager/approvals`, dan `/manager/audit-logs`. Gunakan `GET /manager/tables/{table}/print` untuk mencetak QR aktif. Endpoint pemindaian memvalidasi token dan menampilkan nomor meja. Pembentukan sesi tamu dan checkout mengikuti M2.

Antrean persetujuan M1 menyimpan pengajuan dan keputusan beserta audit. M5 mengintegrasikan eksekusi koreksi, pembatalan, refund, racik ulang dan penutupan kerugian. Guard penerimaan pesanan baru dan pemeriksaan pilihan katalog tersedia sebagai kontrak domain untuk integrasi checkout.

## 3. Contoh Skema Request & Response Kritis

### 3.1 Submit Pesanan Tamu (`POST /orders`)
```json
// Request Headers: Idempotency-Key: 9b2c...
{
  "payment_flow": "PAY_AT_OUTLET_PREPAID",
  "items": [
    {
      "product_id": "01J...",
      "quantity": 1,
      "notes": "Es sedikit",
      "modifier_option_ids": ["01J_ICE", "01J_OAT"]
    }
  ]
}
```
- **Sukses:** Redirect Inertia ke `/orders/{public_id}` dengan detail pesanan, `short_code`, `pricing_snapshot`, dan `payment_expires_at`.
- **Konflik Harga/Ketersediaan (`409 Conflict` / Inertia Error Bag, per `R-041`):**
```json
{
  "code": "CATALOG_CHANGED",
  "message": "Harga atau ketersediaan item berubah sebelum pesanan dikirim.",
  "correlation_id": "req_...",
  "changes": [
    { "product_id": "01J...", "reason": "OPTION_UNAVAILABLE", "option_name": "Susu Oat" }
  ],
  "refreshed_pricing": { "subtotal": 30000, "tax_amount": 3000, "grand_total": 33000 }
}
```

### 3.2 Konfirmasi Pembayaran di POS (`POST /pos/orders/{order:public_id}/confirm-payment`)
```json
// Request Headers: Idempotency-Key: 4f1a...
{
  "attempt_public_id": "01J...",
  "method": "CASH",
  "amount_tendered": 50000,
  "external_proof_ref": null
}
```
- Nilai `method` yang valid: `CASH`, `EDC_DEBIT`, `EDC_CREDIT`, `STATIC_QRIS_POS` (`OQ-P1-05`).
- Untuk metode nontunai (`EDC_DEBIT`, `EDC_CREDIT`, `STATIC_QRIS_POS`), `amount_tendered` bernilai sama dengan `amount_due` dan `external_proof_ref` mencatat nomor referensi bukti yang tersedia (`R-020`).

### 3.3 Webhook QRIS (`POST /api/webhooks/qris/{provider}`)
- Verifikasi request asli mengikuti autentikasi penyedia yang dipilih. Bentuk ACK mengikuti kontrak vendor dan dikirim setelah hasil atau pekerjaan pemulihan tersimpan. Event selesai dapat diakui sebagai duplikat. Event pending atau gagal diteruskan ke pemulihan. Request tidak sah ditolak dengan 401.

---

## 4. Standar Validasi & Error Handling

- **Validasi Input (`422 Unprocessable Entity`):** Ditangani oleh Laravel `FormRequest` (format input, `amount_tendered >= amount_due`, alasan wajib pada pembatalan, refund, kerugian, jeda layanan, flag item bermasalah, dan `return-ready`).
- **Konflik Bisnis & State (`409 Conflict` dengan kode domain stabil):**
  - `OUTLET_PAUSED`, `CATALOG_CHANGED`, `ITEM_UNAVAILABLE`
  - `PAY_LATER_LIMIT_EXCEEDED`, `PAY_LATER_DISABLED`
  - `NO_ACTIVE_CASH_SHIFT`, `PAYMENT_IN_PROGRESS`, `ORDER_EXPIRED`
  - `TICKET_ALREADY_CLAIMED`, `TICKET_HAS_UNRESOLVED_ISSUE`, `STALE_TICKET_REVISION`, `WITHDRAWAL_PENDING`
  - `REFUND_QUOTA_EXCEEDED`, `REFUND_NOT_COMPLETED`, `CASH_RESULT_UNCERTAIN`
- **Otorisasi & Sesi (`403 Forbidden`):**
  - `TABLE_SESSION_ENDED`, `SELF_APPROVAL_FORBIDDEN`, `INSUFFICIENT_ROLE`

---

## 5. Autentikasi & Otorisasi

- **Pelanggan Tamu:** Sesi cookie acak `HttpOnly` terikat ke `guest_sessions`. Mengetahui `short_code` pelanggan lain tidak memberi akses melihat atau membatalkan pesanan sesi lain (`R-010`, `AC-060`).
- **Staf Outlet:** Session auth Laravel standar + middleware `EnsureUserTokenVersionMatches` (memaksa logout instan jika `users.token_version` dinaikkan saat pencabutan perangkat hilang `R-051`) + `Laravel Policies` terisolasi pada `outlet_id`, peran (`MANAGER`, `CASHIER`, `BARISTA`), serta flag `can_deliver`.
