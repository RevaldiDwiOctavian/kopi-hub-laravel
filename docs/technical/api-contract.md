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
Akses tanpa login (`R-010`). Cookie sesi Laravel `HttpOnly` dan `SameSite=Lax` merujuk kredensial kunjungan per browser. Middleware `ResolveGuestTableSession` memeriksa kredensial terhadap `guest_sessions.session_token_hash`.

| Method & Route | Middleware / Auth | Fungsi Utama & Aturan Bisnis |
| --- | --- | --- |
| `GET /q/{qrToken}` | Public | Validasi `tables.qr_token` aktif; buat/perbarui `guest_sessions` (`ACTIVE`); redirect ke `/menu`. QR yang telah diganti ditolak (`R-027`). |
| `GET /menu` | `guest.session` | Mengirim status layanan outlet (`R-026`), info meja aktif, kategori, produk, modifier, serta status ketersediaan manual terkini (`D-018`). |
| `POST /orders/quote` | `guest.session`, pembatas browser/IP | Menghitung ringkasan berisi item dan rincian harga tanpa membuat pesanan. Token terenkripsi berlaku lima menit dan terikat pada kunjungan, keranjang, metode pembayaran, serta hasil harga dari server. |
| `POST /orders` | `guest.session`, pembatas browser/IP, `Idempotency-Key` | Memerlukan `quote_token`. Validasi ulang meja, layanan, harga, ketersediaan dan batas Bayar belakangan sebelum membuat pesanan. Menolak `403 TABLE_SESSION_ENDED` untuk pesanan baru pada kunjungan yang berakhir. Retry dengan kunci dan isi yang sama mengembalikan pesanan asal. |
| `GET /orders/{order:public_id}` | `guest.session` (pemilik sesi) | Pelacakan status pembayaran dan produksi secara terpisah (`R-012`) serta daftar pesanan sesi saat ini (`R-044`). Tetap bisa diakses walau sesi sudah `ENDED` (`R-044`). |
| `POST /orders/{order:public_id}/qris` | Sesi pemilik dan Idempotency-Key. Kembalikan ID percobaan, status dan payload QR jika sudah tersedia. Saat timeout, kembalikan status hasil belum pasti untuk referensi yang sama. QR baru hanya tersedia setelah percobaan lama terselesaikan. |
| `POST /orders/{order:public_id}/cancel` | Kredensial browser pemilik | Membatalkan pesanan `PAY_AT_OUTLET_PREPAID` yang masih terbuka dan belum dibayar sebelum tenggat. Dana, percobaan pembayaran tertunda, atau tiket yang sudah ada menahan pembatalan. Respons `recovery_url` membuka keranjang pemulihan terpisah. Retry pembatalan membaca hasil asal. |
| `POST /orders/{order:public_id}/reorder/quote` | Kredensial browser pemilik; kunjungan aktif pada meja asal untuk penawaran baru | Memeriksa ulang isi `items` dan harga untuk pesanan kedaluwarsa atau pembatalan mandiri. Mengembalikan `quote` atau `replacement_id` bila pengganti sudah dibuat. |
| `POST /orders/{order:public_id}/reorder` | Kredensial browser pemilik, `Idempotency-Key`, kunjungan aktif pada meja asal untuk pesanan baru | Terima `items` dan `quote_token` terbaru. Buat tepat satu order pengganti tertaut. Saat harga berubah, kirim `409 CATALOG_CHANGED` untuk persetujuan penawaran baru. |
| `GET /orders/{order:public_id}/receipt` | `guest.session` / Staff | Menampilkan struk digital & layout browser print 58mm/80mm (`R-025`, `OQ-P1-05`). |

### 2.2 POS Kasir (`/pos/...`)
Akses: `auth`, peran `CASHIER` atau `MANAGER`.

| Method & Route | Fungsi Utama & Aturan Bisnis |
| --- | --- |
| `GET /pos` | Daftar kerja kasir (`R-028`): pencarian `short_code`, filter meja, kelompok `Menunggu Bayar`, `Tagihan Terbuka`, `Perlu Diperiksa`, `Riwayat`, serta status shift laci aktif. |
| `POST /pos/orders/quote` | Menghitung harga dari katalog dan tarif yang juga dipakai menu tamu. Terima `table_id` (ULID) dan `items`; penawaran terikat ke kasir, meja, dan rincian harga. |
| `POST /pos/orders` | Terima `table_id`, `items`, `quote_token`, dan header `Idempotency-Key`. Buat pesanan makan di tempat dengan `created_by_user_id` terisi dan status `UNPAID`. Ulang kirim dengan kunci dan isi yang sama mengembalikan pesanan asal. Setelah harga berubah, `409 CATALOG_CHANGED` meminta persetujuan penawaran terbaru. Pembayaran dan pemicu tiket prabayar mengikuti TASK-019. |
| `POST /pos/orders/{order:public_id}/start-payment` | Kirim `method`, header `Idempotency-Key`, dan `shift_id` (ULID) khusus tunai. Server memeriksa tenggat setelah memperoleh lock yang diperlukan. Respons memuat `attempt_public_id`, `status`, `amount_due`, `can_collect`, dan `can_confirm`. Sesi lain memperoleh percobaan yang sama tanpa instruksi menerima dana (C-03). |
| `POST /pos/orders/{order:public_id}/confirm-payment` | Kirim `attempt_public_id`, `method`, `amount_tendered`, `external_proof_ref` bila tersedia, dan `Idempotency-Key`. Konfirmasi dari sesi asal menggunakan percobaan dan laci yang sudah terikat. Kiriman ulang dengan rincian yang sama membaca hasil asal. Pelunasan prabayar menerbitkan satu tiket. Pelunasan Bayar belakangan mempertahankan tiket yang sudah ada. |
| `POST /pos/orders/{order:public_id}/resolve-review` | Terima `attempt_public_id`, `decision`, `evidence` dan `Idempotency-Key`. `CONFIRMED_PAID` dan `REFUND_REQUIRED` juga memerlukan `amount_received` dan `received_at` serta menerima `external_proof_ref` bila tersedia. `STILL_UNCERTAIN` menyimpan bukti dan tetap menahan penagihan. `RELEASED_UNPAID` hanya dipilih setelah dana dipastikan nihil. |
| `POST /pos/orders/{order:public_id}/move-table` | Pindah meja tujuan antar sebelum `DELIVERED` (`R-027`); memperbarui `orders.table_id` & `production_tickets.table_id`. |
| `POST /pos/orders/{order:public_id}/correct-same-price` | Terima `item_id`, daftar `modifier_option_ids`, catatan, alasan, `customer_confirmed` dan Idempotency-Key. Koreksi seharga sebelum `BREWING` langsung mengubah tiket. Koreksi setelah racik atau jika harga berubah mengembalikan `approval_id` untuk keputusan manajer. |
| `POST /pos/orders/{order:public_id}/reorder/quote` | Menawarkan isi dan harga terkini untuk pesanan kedaluwarsa di outlet staf pada meja asal. |
| `POST /pos/orders/{order:public_id}/reorder` | Terima `items`, `quote_token`, dan `Idempotency-Key`. Pesanan pengganti memakai kode dan tenggat baru. Bila kasir dan pelanggan mengonfirmasi sumber yang sama, keduanya menerima `replacement_id` yang sama. |
| `POST /pos/tables/{table}/clear-session` | **Tombol "Kosongkan Meja" (`OQ-P1-03` Opsi 2):** Mengakhiri `guest_sessions` `ACTIVE` pada meja tersebut (`end_reason = STAFF_CLEARED_TABLE`) tanpa memutus akses lacak/lunas pesanan aktif (`R-044`). |
| `POST /pos/service-status` | Menjeda atau melanjutkan penerimaan pesanan baru dengan alasan wajib (`R-026`, `R-046`). |
| `POST /pos/pay-at-outlet-deadline/extend` | Terima `duration_minutes` (sejak kode diterbitkan), `period_minutes` (dari sekarang), `reason`, dan `Idempotency-Key`. Perpanjangan berlaku untuk pesanan baru dan pesanan yang masih menunggu bayar. Retry dengan kunci yang sama membaca hasil asal. Saat periode selesai, pesanan baru memakai durasi default tanpa menunggu scheduler (`D-010`, `D-011`). |
| `POST /pos/approvals` | Mengajukan **Remote Approval** ke Manajer (`TICKET_CORRECTION`, `REFUND`, `REMAKE`, `BAD_DEBT_WRITE_OFF` per `OQ-P1-04`). |
| `POST /pos/refunds/{refund:public_id}/start-disbursement` | Terima Idempotency-Key dan `shift_id` untuk tunai. Metode mengikuti dana sumber. Respons mengembalikan `disbursement_reference` untuk percobaan yang berwenang memindahkan dana. Refund menunggu penarikan ditolak. |
| `POST /pos/refunds/{refund:public_id}/disburse` | Terminal asal mengirim `disbursement_reference`, `outcome` (`COMPLETED` atau `STILL_UNCERTAIN`) dan `evidence`. Retry penyelesaian dengan bukti yang sama membaca hasil asal. |
| `POST /pos/refunds/{refund:public_id}/resolve-disbursement` | Staf POS mencatat hasil tidak pasti atau mencocokkan referensi dan bukti. `NOT_DISBURSED` membuka percobaan baru dengan kunci berbeda, dan `COMPLETED` menyelesaikan refund. |
| `POST /pos/orders/{order:public_id}/replacement` | Buat pengganti koreksi harga setelah refund penuh selesai. Validasi persetujuan pelanggan, versi penawaran dan ketersediaan. Sertakan referensi asal dan Idempotency-Key. |
| `POST /pos/shifts/open` | Terima `opening_balance` dan `drawer_code` opsional (default `MAIN`). Shift kedua pada laci yang sama ditolak (`R-021`, `R-030`). |
| `POST /pos/shifts/movements` | Terima ULID `shift_id`, `type`, `amount`, `reason`, dan `Idempotency-Key`. Mutasi `CASH_IN`/`CASH_OUT` membutuhkan shift terbuka. Manajer dapat menambahkan `POST_CLOSE_ADJUSTMENT` bertanda positif atau negatif pada shift yang sudah ditutup. |
| `POST /pos/shifts/close` | Terima ULID `shift_id`, `actual_cash_counted`, dan `reason` wajib bila berbeda dari saldo buku. Server menghitung ulang saat memegang lock shift, menyimpan snapshot serah terima, dan menolak penutupan jika hasil penerimaan atau pencairan tunai masih tidak pasti. |
| `PATCH /pos/catalog/availability` | Mengubah status `Tersedia`/`Habis` manual produk atau opsi modifier (`R-001`, `R-002`). |

### 2.3 KDS Barista (`/kds/...`)
Akses: `auth`, peran `BARISTA` (atau `MANAGER`).

| Method & Route | Fungsi Utama & Aturan Bisnis |
| --- | --- |
| `GET /kds` | Menampilkan tiket aktif (`QUEUED`, `BREWING`, `READY`) urut FIFO (`queued_at`) beserta target *partial reload* saat koneksi pulih (`R-031`, `R-033`). |
| `POST /kds/tickets/{ticket:public_id}/claim` | Menandai `BREWING` secara atomik (`R-014`, `R-031`). |
| `POST /kds/tickets/{ticket:public_id}/ready` | Menandai seluruh item tiket siap antar (`READY`, `delivery_status = WAITING_PICKUP`, `R-014`). Ditolak bila masih ada item bermasalah yang belum diselesaikan (`R-032`). |
| `POST /kds/tickets/{ticket:public_id}/items/{ticketItem}/flag-issue` | Menandai item bermasalah + alasan wajib (`R-032`) dan mengirim notifikasi ke POS kasir. |
| `POST /kds/tickets/{ticket:public_id}/takeover` | Manajer mengalihkan tiket yang sedang diracik ke barista aktif. Wajib `staff_id` (ULID), `revision`, dan `reason`. Progres dan waktu mulai diracik dipertahankan. |
| `PATCH /kds/catalog/availability` | Mengubah status `Tersedia`/`Habis` manual di bar (`R-001`, `R-002`). |

### 2.4 Staf Antar (`/delivery/...`)
Akses: `auth`, pengguna aktif dengan `can_deliver = true` atau peran `MANAGER` (`R-045`, `R-046`).

| Method & Route | Fungsi Utama & Aturan Bisnis |
| --- | --- |
| `GET /delivery` | Daftar tiket siap antar (`WAITING_PICKUP`) dan yang sedang dibawa (`DELIVERING`). |
| `POST /delivery/tickets/{ticket:public_id}/claim` | Mengambil tiket (`DELIVERING`, atomic claim `R-045`). |
| `POST /delivery/tickets/{ticket:public_id}/handoff` | Serah terima tiket ke staf antar lain yang berwenang beserta riwayat (`R-045`). |
| `POST /delivery/tickets/{ticket:public_id}/takeover` | Manajer mengalihkan tugas pengantar yang sedang membawa tiket kepada petugas berwenang. Wajib `staff_id` (ULID), `revision`, dan `reason`. |
| `POST /delivery/tickets/{ticket:public_id}/return-ready` | Mengembalikan tiket ke `WAITING_PICKUP` beserta alasan wajib bila pelanggan belum ditemukan (`R-045`). |
| `POST /delivery/tickets/{ticket:public_id}/deliver` | Penyerahan biasa oleh pengantar aktif dengan revisi tiket dan tujuan terkini. Jika ada instruksi penarikan, gunakan aksi hasil pengantaran. |
| `POST /delivery/tickets/{ticket:public_id}/resolve-withdrawal` | Pengantar aktif mengirim `approval_id` (ULID), `revision`, `outcome` (`WITHDRAWN` atau `ALREADY_DELIVERED`), dan `reason`. Hasil sukses mengembalikan 204. Revisi atau persetujuan usang ditolak dengan 409. Penarikan membuka pencairan terikat, sedangkan penyerahan membatalkan komitmennya. |

Mutasi KDS, pengantaran, dan pemindahan tujuan membawa `revision` dan mengembalikan `204` jika berhasil. `409 TICKET_CHANGED` meminta layar memuat revisi terbaru. Selama ada penarikan yang belum diputuskan, aksi operasional biasa diblokir. Di M2, `GET /pos/production` memperlihatkan tiket dan masalah item kepada staf POS. `POST /pos/production/{ticket:public_id}/move` menerima `table_id` (ULID), `revision`, dan `reason` untuk memperbarui tujuan satu pesanan yang sudah memiliki tiket utama. Layar POS pembayaran mengikuti M3.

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
| `POST /manager/reports/pilot-metrics/queue` | Catat sampel fisik dengan `period` (`BASELINE` atau `PILOT`), `comparison_window`, `observed_at`, `wait_seconds` dan Idempotency-Key. |

### 2.6 Stateless External Webhook (`routes/api.php`)

| Method & Route | Keamanan & Fungsi Utama |
| --- | --- |
| `POST /api/webhooks/qris/{provider}` | Verifikasi autentisitas sesuai kontrak vendor. Catat event secara durable dan cocokkan percobaan dengan merchant/reference/nominal/mata uang. Webhook dan query memakai mesin keputusan yang sama. Order terminal hanya menghasilkan rekonsiliasi, tanpa tiket. |

---

### Baseline rute M1

Login staf tersedia di `GET/POST /login` dan panel operasional staf di `GET /staff`. Panel manajer memakai `GET /manager/outlet/settings`, `/manager/staff`, `/manager/tables`, `/manager/catalog`, `/manager/approvals`, dan `/manager/audit-logs`. Gunakan `GET /manager/tables/{table}/print` untuk mencetak QR aktif. Endpoint pemindaian memvalidasi token dan menampilkan nomor meja. Pembentukan sesi tamu dan checkout mengikuti M2.

### Menu tamu M2

`GET /menu` mengirim `tableNumber`, `sessionActive`, `cartScope`, `outletName`, `serviceOpen`, `pauseReason`, dan `categories` melalui Inertia. Untuk sesi aktif, `categories` berisi kategori outlet aktif dengan produk aktif, harga dasar dalam Rupiah, status ketersediaan, serta grup pilihan dengan batas minimum dan maksimum. Opsi aktif yang habis tetap ditampilkan bersama statusnya. ID produk memakai `public_id` dan respons menu saat ini membawa ID lokal grup serta opsi sebagai string angka. `cartScope` memisahkan penyimpanan browser per kunjungan dan tidak memberi hak akses ke endpoint. Sesi yang berakhir memperoleh katalog kosong dan perlu memindai QR aktif lagi.

### Otorisasi langganan layar M2

`POST /broadcasting/auth` menerima `socket_id` dan `channel_name` di bawah proteksi CSRF sesi browser. Channel staf memerlukan akun aktif, outlet yang sama, versi token sesi yang berlaku, dan peran yang sesuai. Channel tracker hanya diberikan kepada browser yang memegang kredensial kunjungan pemilik. Respons sukses memuat otorisasi Pusher protocol. Langganan yang ditolak mengembalikan `403`. Event `screen.changed` memicu pembacaan ulang, sedangkan data operasional tetap berasal dari endpoint masing-masing layar.

Antrean persetujuan M1 menyimpan pengajuan dan keputusan beserta audit. M5 mengintegrasikan eksekusi koreksi, pembatalan, refund, racik ulang dan penutupan kerugian. Guard penerimaan pesanan baru dan pemeriksaan pilihan katalog tersedia sebagai kontrak domain untuk integrasi checkout.

Untuk `request_type=CANCELLATION` pada `POST /pos/approvals`, kirim `cancel_mode=FULL` untuk seluruh tagihan atau `cancel_mode=PARTIAL` dengan `cancel_items` berisi `item_id` dan `quantity` per baris. Posisi dan jumlah tampilan dapat berubah, sehingga server memvalidasi ID terhadap item aktif dan menolak pengajuan yang sudah usang. Saat tiket sedang diantar, persetujuan menahan penagihan dan pengantaran biasa hingga hasil penarikan dicatat. Manajer dapat mengalihkan tugas pengantar selama penahanan, dengan revisi baru untuk pengantar pengganti.

Untuk `REFUND`, kirim `payment_public_id`, `amount`, dan `evidence`. `REMAKE` memakai `remake_items` berisi `item_id` dan `quantity`. `BAD_DEBT_WRITE_OFF` hanya berlaku untuk Bayar Belakangan yang sudah diserahkan dan belum lunas. Seluruh pengajuan memerlukan alasan. Pengesahan refund memegang lock pesanan dan mencadangkan dana sumber.

KDS melaporkan tiket yang telah dirender pada tab aktif lewat `POST /kds/observations` dengan daftar `tickets` berisi `id` dan `duplicate`. Server mempertahankan waktu pengamatan pertama per tiket, dan laporan menampilkan tiket yang belum memiliki bukti tampil. Angka ini memakai waktu penerimaan laporan oleh server, termasuk waktu kirim dari browser.

## 3. Contoh Skema Request & Response Kritis

### 3.1 Penawaran Harga dan Submit Pesanan Tamu

Kirim `payment_flow` dan `items` ke `POST /orders/quote`. Produk memakai ULID `public_id`. Setiap ID opsi adalah string angka yang merepresentasikan `modifier_options.id`. Respons berisi `quote_token`, `expires_at`, `items`, dan `pricing`. Tampilkan rincian harga dari respons untuk disetujui pelanggan. Saat dikirim ke `POST /orders`, sertakan keranjang dan pilihan pembayaran yang sama serta token yang disetujui.
```json
// Request Headers: Idempotency-Key: 9b2c...
{
  "payment_flow": "PAY_LATER_POSTPAID",
  "quote_token": "…",
  "items": [
    {
      "product_id": "01J...",
      "quantity": 1,
      "notes": "Es sedikit",
      "modifier_option_ids": ["21", "34"]
    }
  ]
}
```
- **Sukses:** Request JSON menerima `public_id` dan `tracker_url`; request web menerima redirect `303` ke tracker. Tracker memuat kode, rincian pesanan, dan tenggat bila ada. Pada M2, layar tamu menawarkan Bayar belakangan. Bayar di outlet dan QRIS mengikuti integrasi M3 dan M4.
- **Konflik Harga/Ketersediaan (`409 CATALOG_CHANGED`, `R-041`):** Bila keranjang masih dapat dipesan, respons menyertakan `quote` baru yang harus dikonfirmasi. Bila pilihan sudah tidak tersedia, respons menyertakan `changes` dengan indeks baris, ID produk, nama jika tersedia dan kode alasan per baris. Token dengan tanda autentikasi tidak valid atau milik kunjungan lain menghasilkan `422 QUOTE_INVALID`. Selama konflik ini belum terselesaikan, pesanan dan tiket belum dibuat.
```json
{
  "code": "CATALOG_CHANGED",
  "message": "Harga atau ketersediaan item berubah sebelum pesanan dikirim.",
  "correlation_id": "req_...",
  "changes": [
    { "line": 0, "product_id": "01J...", "name": "Latte", "reason": "ITEM_OR_OPTIONS_UNAVAILABLE" }
  ]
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
- Hasil konfirmasi memuat `change_amount`, `receipt_public_id` dan `receipt_number`. Nomor struk lokal berbentuk `KH-` diikuti ULID order. Snapshot struk menyimpan harga dan rincian item pada waktu pelunasan.
- Percobaan baru ditolak saat tenggat tercapai. Konfirmasi dari sesi asal boleh selesai sesudah tenggat jika percobaan sudah dimulai tepat waktu, order tetap terbuka, dan percobaan masih `IN_PROGRESS`. Saat terminal lain memeriksa percobaan yang belum pasti setelah tenggat, percobaan masuk `NEEDS_REVIEW`. Penyelesaian pemeriksaan tersebut mengikuti TASK-020.

Untuk `CONFIRMED_PAID`, `amount_received` adalah uang yang diterima sebelum kembalian untuk tunai, atau nilai pembayaran aktual untuk nontunai. Order harus masih `OPEN`, belum dilunasi, serta cocok dengan nominal dan waktu yang diketahui. Untuk `REFUND_REQUIRED`, laporkan dana bersih yang terverifikasi diterima. Aksi ini mencatat dana untuk rekonsiliasi dan mengajukan persetujuan refund dengan referensi percobaan asal. Pesanan terminal tetap terminal. Jalur ini tidak menerbitkan struk penjualan, tiket, atau pencairan dana.

### 3.3 Webhook QRIS (`POST /api/webhooks/qris/{provider}`)
- Verifikasi request asli mengikuti autentikasi penyedia yang dipilih. Bentuk ACK mengikuti kontrak vendor dan dikirim setelah hasil atau pekerjaan pemulihan tersimpan. Event selesai dapat diakui sebagai duplikat. Event pending atau gagal diteruskan ke pemulihan. Request tidak sah ditolak dengan 401.

### 3.4 Struk digital dan cetak POS

- `GET /orders/{order:public_id}/receipt` menampilkan snapshot struk untuk browser pemilik pesanan, termasuk setelah kunjungan meja berakhir. Pesanan tanpa struk dan pesanan browser lain mengembalikan 404.
- `GET /pos/orders/{order:public_id}/receipt` menampilkan snapshot dan penghitung cetak untuk kasir atau manajer outlet pesanan. Pelacak pelanggan dan detail pesanan POS menampilkan tautan jika struk sudah tersedia. Halaman struk memakai `Cache-Control: private, no-store`.
- `POST /pos/orders/{order:public_id}/receipt/print` memakai otorisasi POS yang sama, menerima `{"width":58}` atau `{"width":80}`, dan mengembalikan `{"print_count":1}` dengan nilai terbaru. Aplikasi membuka dialog cetak setelah permintaan tercatat. Penghitung mencatat permintaan dari aplikasi. Keberhasilan printer fisik diperiksa operator.

### 3.5 Simulasi QRIS lokal TASK-016 dan TASK-017

- Untuk lingkungan Laravel `local` atau `testing`, aktifkan `QRIS_SIMULATION_ENABLED=true`. Semua endpoint simulator memerlukan sesi browser pemilik pesanan `QRIS_PREPAID` dan mengembalikan 404 saat simulator dinonaktifkan atau di lingkungan produksi. Operasi POST tetap memakai proteksi CSRF web.
- `POST /orders/{order:public_id}/qris` mewajibkan `Idempotency-Key`, mengambil total dari pesanan, dan menyimpan referensi merchant sebelum membuat payload dummy. Permintaan ulang dengan kunci yang sama atau berbeda memakai percobaan yang sama. Tenggat simulasi adalah 15 menit dari awal percobaan.
- `GET /orders/{order:public_id}/qris` membaca status simulasi `CREATING`, `PENDING`, `PAID`, atau `EXPIRED`. Kirim ulang POST jika inisialisasi sempat terhenti setelah referensi tersimpan. Payload dummy hanya tersedia pada status `PENDING` dan tidak dapat dibayar di aplikasi bank atau dompet digital.
- `POST /orders/{order:public_id}/qris/simulate-paid` mencatat bukti simulasi dari nominal percobaan dan waktu server, lalu menjalankan rekonsiliasi. Permintaan sebelum QR siap atau pada tenggat ditolak dengan 409. Pengiriman ulang memakai bukti awal.
- `POST /orders/{order:public_id}/qris/reconcile` memproses bukti tersimpan, termasuk setelah pemulihan kegagalan proses sebelumnya. Hasil juga memuat `settlement_status` dan `receipt_public_id`. Status sumber `PAID` dapat berdampingan dengan `NEEDS_REVIEW` jika dana tidak dapat melunasi order. `CONFIRMED` merujuk ke satu pelunasan, satu struk dan satu tiket utama. GET status hanya membaca state.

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
