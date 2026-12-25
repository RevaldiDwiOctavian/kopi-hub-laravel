# KopiHub — System Architecture (Phase 2A)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Cakupan:** MVP Pilot — 1 Outlet Coffee Shop, Dine-In Only
- **Stack Aplikasi:** Laravel 13 + Inertia.js v3 + Vue 3 + Tailwind CSS v4 + Laravel Wayfinder
- **Keputusan Arsitektur Terkait:** [ADR-001 — Modular Monolith dengan Laravel + Inertia v3](adr/ADR-001-modular-monolith-laravel-inertia.md)

---

## 1. Overall Architecture (`Final Decision`)

KopiHub dibangun sebagai **Modular Monolith** menggunakan **Laravel 13 + Inertia.js v3 + Vue 3 + Wayfinder**.

### Justifikasi Teknis
1. **Konsistensi Transaksional ACID Lintas Domain:** Operasi inti—seperti konfirmasi pembayaran kasir/QRIS yang harus langsung menerbitkan tiket produksi KDS, mencatat penerimaan shift, dan mengunci status pesanan—membutuhkan satu `DB::transaction()` atomik agar tidak terjadi pesanan terbayar tanpa tiket atau tiket ganda (`R-029`, `R-037`, `R-038`).
2. **Target Latensi Ketat (`AC-066`):** Target $\ge 95\%$ tiket tampil di layar KDS dalam $\le 3$ detik pada koneksi normal lebih andal dicapai dalam satu proses aplikasi dan siaran WebSocket langsung dibanding arsitektur terdistribusi.
3. **Efisiensi Stack Inertia v3 + Wayfinder:** Inertia v3 menghubungkan controller Laravel langsung ke halaman Vue 3 melalui *props* dan *partial reload* dengan proteksi CSRF serta sesi bawaan tanpa membangun lapisan REST/GraphQL API terpisah untuk UI internal. Endpoint API stateless (`routes/api.php`) hanya disediakan untuk integrasi eksternal (**webhook QRIS**).

### Trade-off yang Diterima
- Seluruh domain di-deploy sebagai satu unit aplikasi (*single deployable*). Isolasi batas modul melalui `Actions/` dan `Contracts/` tetap disiapkan agar domain tertentu dapat diekstrak apabila beban skala multi-outlet di masa depan menuntut pemisahan layanan.

---

## 2. Application Structure

Struktur memisahkan **Domain Logic** (`app/Domains/*`) dari **Delivery / UI Surface** (`app/Http/Controllers/*`):

```text
app/
├── Domains/
│   ├── Outlet/          # Profil outlet, pajak/pembulatan, buka/jeda layanan, meja & QR token
│   ├── Catalog/         # Kategori, produk, modifier group/option, ketersediaan manual (+ hook BOM)
│   ├── Ordering/        # Sesi tamu, keranjang/order, snapshot harga, revisi, kode singkat
│   ├── Payment/         # Adapter QRIS, konfirmasi POS, Perlu diperiksa, refund, struk digital
│   ├── Kitchen/         # Tiket KDS (FIFO), progres racik, item bermasalah, racik ulang, pengantaran
│   ├── Shift/           # Shift laci kasir, mutasi kas, hitung fisik, serah terima & kerugian
│   ├── Identity/        # Akun staf, RBAC peran/izin, remote approval, cabut sesi, audit log
│   └── Reporting/       # Query read-only rekap shift, sumber transaksi & metrik pilot
├── Http/
│   ├── Controllers/
│   │   ├── Guest/       # Menu QR meja, checkout, tracking pesanan tamu
│   │   ├── Pos/         # Pencarian kode, order walk-in, konfirmasi bayar, kontrol shift laci
│   │   ├── Kds/         # Antrean barista, progres racik, tandai item bermasalah
│   │   ├── Delivery/    # Antrean siap antar, klaim pengantar, serah terima meja
│   │   ├── Manager/     # Master data, katalog, antrean remote approval, audit log, laporan
│   │   └── Webhooks/    # Stateless webhook QRIS (routes/api.php)
│   └── Middleware/
│       ├── ResolveGuestTableSession.php
│       ├── EnsureOutletAcceptingOrders.php
│       ├── EnsureActiveCashShift.php
│       └── HandleIdempotencyKey.php
└── Support/             # Value Objects (Money, Rounding), CorrelationId, Shared helpers
```

### Post-MVP Hook (Inventory & BOM)
- Sesuai keputusan `K-01`, domain `Inventory` **tidak dibangun** pada MVP.
- Domain `Catalog` mengekspos kontrak internal `ItemAvailabilityChecker` yang di MVP diimplementasikan oleh `ManualAvailabilityChecker`. Pada fase Setelah MVP (`BL-017`, `R-091`), implementasi berbasis stok dan resep dapat dipasang per kelompok menu tanpa mengubah alur checkout.

---

## 3. Module Boundaries & Domain Responsibilities

| Domain | Tanggung Jawab Inti | Batasan Tegas (Boundaries) |
| --- | --- | --- |
| **Outlet** | Konfigurasi outlet (tarif pajak, *service charge*, pembulatan `R-047`), status buka/jeda layanan (`R-026`), meja & rotasi token QR (`R-027`), durasi & perpanjangan tenggat Bayar di outlet (`D-009`–`D-011`). | Tidak menyimpan item menu, tagihan, atau pembayaran. |
| **Catalog** | Kategori, produk, modifier wajib/opsional, selisih harga, status `Tersedia`/`Habis` manual di level produk & opsi bahan (`D-018`, `R-001`–`R-002`). | Tidak menyimpan transaksi order atau stok bahan baku pada MVP. |
| **Ordering** | Sesi tamu tanpa login (`R-010`, `R-044`), validasi meja/harga/ketersediaan saat kirim (`R-041`), kode singkat unik lintas shift (`R-043`), snapshot harga & item, pesan ulang (`R-009`), koreksi sebelum bayar (`R-016`), batas nominal & rate-limit Bayar belakangan (`BLG-01`). | Tidak memproses uang/refund dan tidak mengelola progres racik atau pengantaran (`K-02`). |
| **Payment** | Orkestrasi QRIS lewat *adapter*, verifikasi signature & idempotensi webhook, konfirmasi pembayaran tunai/nontunai di POS (`R-020`, `R-029`), penanganan `Perlu diperiksa` (`R-038`), alur refund & struk digital (`R-018`, `R-025`). | Tidak langsung mengubah status racikan; memanggil `Kitchen` melalui `Action` setelah pembayaran sah (`R-037`). |
| **Kitchen** | Pembuatan tiket produksi (`1 order = 1 ticket`, `R-014`), antrean FIFO (`R-013`), status racik (`Menunggu` $\to$ `Sedang diracik` $\to$ `Siap`), penandaan item bermasalah (`R-032`), tugas racik ulang (`R-050`), serta penugasan & serah terima **Pengantaran** (`R-015`, `R-045`). | Tidak menerima uang atau menutup tagihan. Pelunasan Bayar belakangan tidak pernah menerbitkan tiket baru (`R-037`). |
| **Shift** | Satu shift aktif per laci (`R-030`), saldo awal, mutasi kas non-penjualan, pencatatan refund tunai di laci aktif yang mengeluarkan uang (`R-042`), hitung fisik & selisih, serah terima tagihan terbuka & kasus `Perlu diperiksa`, serta penutupan tagihan tidak tertagih (`D-015`). | Tidak mengubah harga katalog atau status produksi tiket. |
| **Identity** | Akun staf individual, RBAC peran (`Barista`, `Kasir`, `Staf Antar`, `Manajer`), pencabutan sesi perangkat (`R-051`), mekanisme **Remote Approval** manajer (`OQ-P1-04`) dengan larangan *self-approval* (`R-046`), serta *immutable audit log* (`R-034`). | Pelanggan tamu tidak memakai akun di domain ini; tamu terikat ke sesi meja. |
| **Reporting** | Query read-only untuk rekap shift (`R-035`), penelusuran ke transaksi sumber, serta kalkulasi metrik uji pilot (median antrean kasir, persentase tiket $\le 3$ detik `R-005`, `R-049`). | Bersifat **read-only**; dilarang menulis ke tabel operasional domain lain. |

---

## 4. Inter-Module Communication

1. **Synchronous Action Calls dalam `DB::transaction()`:**
   - Digunakan untuk operasi lintas domain yang menuntut konsistensi atomik (misalnya konfirmasi pembayaran prabayar memanggil `CreateProductionTicketAction`; pengiriman Bayar belakangan langsung memanggil `CreateProductionTicketAction` dalam satu transaksi).
2. **Laravel Events dengan `ShouldDispatchAfterCommit`:**
   - Digunakan untuk siaran WebSocket ke layar KDS/POS/Pengantar/Pelanggan (`OrderTicketCreated`, `TicketStatusChanged`, `MenuAvailabilityUpdated`, `PaymentNeedsReview`, `ApprovalRequested`) agar UI tidak pernah menerima event dari transaksi yang *rollback*.
3. **Aturan Isolasi:**
   - Dilarang melakukan *write* langsung ke tabel milik domain lain dari luar `Actions/` domain pemilik.

---

## 5. External Integrations (MVP)

1. **QRIS Payment Gateway (`QrisGatewayContract` — Adapter Pattern):**
   - Penyedia dipilih melalui uji checkout satu HP (`R-024`, `R-048`, `BL-034`).
   - Antarmuka `QrisGatewayContract` membungkus operasi `createDynamicQris()`, `queryTransactionStatus()`, `verifyWebhookSignature()`, dan `requestRefund()` (bila didukung penyedia) dengan *timeout* HTTP ketat serta *active status polling/reconciliation* saat jaringan putus atau webhook terlambat (`R-033`, `R-038`).
2. **Struk Digital & Cetak (`MR-04`):**
   - Struk digital via tautan/halaman web serta dukungan cetak browser CSS layout 58mm/80mm (`R-025`), tanpa integrasi driver ESC/POS khusus pada fase MVP.

---

## 6. Client Surfaces & Deployment Considerations

- **5 Antarmuka Web pada Satu Inertia Vue 3 SPA:**
  1. **Guest Ordering (`/q/{token}`, `/menu`, `/orders/{code}`):** Mobile-first, tanpa login, akses terisolasi pada sesi browser (`R-010`, `R-053`).
  2. **POS Kasir (`/pos`):** Tablet/desktop, *keyboard-navigable* (`R-053`), pencarian kode cepat, kelompok `Menunggu Bayar`, `Tagihan Terbuka`, `Perlu Diperiksa`, `Riwayat`, dan kontrol laci shift.
  3. **KDS Barista (`/kds`):** Tablet landscape, urutan FIFO, durasi tunggu, highlight modifier, suara opsional, dan fallback sinkronisasi saat koneksi pulih (`R-031`, `R-033`).
  4. **Layar Staf Antar (`/delivery`):** Mobile/tablet untuk klaim tiket `Siap` (`Sedang diantar`), serah terima (`Sudah diantar`), atau pengembalian ke antrean `Siap` dengan alasan (`R-045`).
  5. **Panel Manajer (`/manager`):** Setup master data, katalog, antrean **Remote Approval** (`OQ-P1-04`), audit log, dan laporan shift.
- **Deployment Considerations:**
  - Single managed server/VPS atau Laravel Cloud di region terdekat (Jakarta/Singapura) untuk latensi rendah.
  - Supervisor mengelola proses `queue:work`, `schedule:run` (expiry Bayar di outlet `D-007` & pemulihan durasi `D-011`), dan WebSocket server.
  - Backup otomatis harian + *point-in-time recovery* serta latihan pemulihan data di lingkungan terpisah wajib lulus sebelum pilot dibuka (`R-052`, `BL-055`).
