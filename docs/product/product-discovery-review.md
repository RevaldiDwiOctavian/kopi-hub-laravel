# KopiHub — Product Discovery Review (Phase 1)

- **Tanggal Review:** 6 Desember 2026
- **Status Dokumen:** Disetujui oleh Product Owner (6 Desember 2026)
- **Prioritas Source of Truth:**
  1. Keputusan Product Discovery yang disetujui (`D-001`–`D-034`, `R-001`–`R-091`)
  2. Dokumentasi terbaru dalam repository ([product-discovery.md](product-discovery.md))
  3. PDF referensi awal ([KopiHub — Dokumen Arsitektur, Spesifikasi Teknis & PRD (1).pdf](../reference/KopiHub%20%E2%80%94%20Dokumen%20Arsitektur,%20Spesifikasi%20Teknis%20&%20PRD%20(1).pdf))
  4. Source code aktual (skeleton Laravel 13 + Inertia v3 + Vue 3 + Tailwind CSS v4 + Wayfinder)

---

## 1. Audit Product & Kondisi Source Code Aktual

### Kondisi Source Code Aktual (`Confirmed Observation`)
- Repository saat ini berisi skeleton aplikasi **Laravel 13 (`^13.17`) + Inertia v3 (`^3.0`) + Vue 3 (`^3.5.13`) + Tailwind CSS v4 (`^4.1.11`) + Wayfinder (`^0.1.14`)**.
- Belum terdapat tabel domain, model domain (selain `User`), controller fitur, maupun konfigurasi runtime khusus (PostgreSQL, Redis, Laravel Reverb, atau gateway pembayaran).

### Audit Produk
- **`Confirmed Requirement` — Tujuan & Masalah Utama:** Jelas dan terukur melalui `D-001` (mengurangi antrean kasir pada jam ramai lewat pemesanan dan pembayaran mandiri dari meja, serta pengiriman tiket otomatis ke layar barista pada jalur prabayar). Keberhasilan pilot diukur melalui median waktu antre kasir, jumlah pembayaran dari meja (`R-005`), serta target teknis $\ge 95\%$ tiket tampil dalam $\le 3$ detik pada koneksi normal dengan $0$ tiket hilang/ganda (`R-049`, `AC-066`).
- **`Confirmed Requirement` — Target Pengguna & Kebutuhan:** Lima peran operasional pada pilot (Pelanggan, Barista, Kasir, Staf Antar, Manajer Outlet) sudah terdefinisi di `R-001`–`R-053` dan `FR-001`–`FR-068`.
- **Isu Konsistensi Ringan:** Bagian `User Personas` pada [product-discovery.md](product-discovery.md#L300-L309) baru mendeskripsikan peran Manajer secara sempit (persetujuan kerugian) dan belum mencerminkan tanggung jawab penuh Manajer pada pilot (`R-018`, `R-022`, `R-027`, `R-046`, `R-050`) serta kewenangan Staf Antar (`R-045`).

---

## 2. Resolusi Konflik Antar Dokumen (Product Discovery vs PDF Referensi)

| ID | Sumber Konflik | PDF Referensi | Product Discovery | Status & Keputusan |
| --- | --- | --- | --- | --- |
| **K-01** | **Inventory/BOM di MVP vs Post-MVP** | Hal. 1, 8, 10 memasukkan pemotongan stok otomatis berbasis BOM & `track_inventory` ke **MVP (Fase 1)**. | `D-018`, `D-019`, `D-025` memutuskan ketersediaan di **MVP bersifat manual**; inventory/BOM masuk **Setelah MVP**. | **`Confirmed Requirement` / `Final Decision`:** Ikuti Product Discovery (ketersediaan manual di MVP; BOM/inventory otomatis ditunda ke Setelah MVP). Bagian BOM pada PDF tidak berlaku untuk pilot. |
| **K-02** | **FSM Tunggal vs Status Terpisah** | Hal. 6 memakai satu kolom `orders.status` (`PENDING_PAYMENT` $\to$ `PAID` $\to$ `PREPARING` $\to$ `READY` $\to$ `COMPLETED`) dengan asumsi prabayar mendahului produksi. | `D-008`, `D-012`, `R-012`, `R-037` memasukkan **Bayar belakangan** ke MVP (tiket diracik dan dapat diantar sebelum pelunasan). | **`Confirmed Requirement` / `Final Decision`:** Pisahkan lifecycle menjadi **Order/Production Ticket**, **Payment/Bill**, dan **Delivery** di Phase 2. |
| **K-03** | **Alur Pengantaran & Peran Staf** | Hal. 1, 6, 8 hanya mengenal `READY` $\to$ `COMPLETED` dan 4 peran (`GUEST`, `BARISTA`, `CASHIER`, `MANAGER/OWNER`). | `D-016`, `R-015`, `R-045`, `R-046` menambahkan status `Sedang diantar` $\to$ `Sudah diantar`, satu pengantar aktif per tiket, serta kewenangan antar per akun staf. | **`Confirmed Requirement` / `Final Decision`:** Ikuti Product Discovery (model data & RBAC mendukung penugasan pengantar dan kegagalan serah terima). |
| **K-04** | **Takeaway, Open Bill & Split Bill** | Hal. 3 & 7 memasukkan `TAKEAWAY`, `bills` multi-ronde, dan `split by item` ke skema inti. | `D-014`, `R-036` membatasi pilot pada **makan di tempat (dine-in) saja, 1 pesanan = 1 tagihan**. Takeaway, gabung, dan bagi tagihan masuk **Setelah MVP**. | **`Confirmed Requirement` / `Final Decision`:** Pilot tidak membangun tabel/alur *open bill* lintas ronde, *takeaway*, maupun *split bill*; cukup jaga batas domain agar dapat diperluas pasca-MVP. |

### Isu Dokumentasi Tambahan
- **I-01 (Over-specification Post-MVP):** Sebanyak 39 dari 94 backlog (`BL-017`, `BL-057`–`BL-094`) dan 38 dari 106 FR (`FR-069`–`FR-106`) merupakan detail inventory pasca-MVP. Pada Phase 2, rancangan teknis detail difokuskan pada **MVP Pilot**, sedangkan Post-MVP cukup dipetakan melalui batasan modul (*architectural hooks*).
- **I-02 (Inkonsistensi Minor):** Dependency `BL-046` menyebut *"BL-001 sampai BL-045"* padahal `BL-005`, `BL-015`, dan `BL-017` adalah Setelah MVP; PDF Hal. 9 memiliki duplikasi bagian `10. Penanganan Error`; bagian `User Personas` di [product-discovery.md](product-discovery.md#L300-L309) belum sepenuhnya sinkron dengan peran Manajer dan Staf Antar.

---

## 3. Business Logic Gaps

| ID | Celah Logika Bisnis | Rujukan | Klasifikasi & Resolusi |
| --- | --- | --- | --- |
| **BLG-01** | **Mitigasi *Abuse* / *Walk-out* pada "Bayar Belakangan" Tanpa Login** | `D-012`, `R-010` | **`Final Decision` (`OQ-P1-02` — Diputuskan PO pada 6 Desember 2026):** Tetap pertahankan Bayar belakangan sesuai `D-012` dengan pengaman di pengaturan outlet: *toggle* aktif/nonaktif (`pay_later_enabled`), batas nominal maksimal per pesanan yang **dapat diinput dan diubah oleh Manajer** (`pay_later_max_amount`), serta batas maksimal **3 pesanan Bayar belakangan aktif per sesi meja** (dapat disesuaikan di pengaturan outlet). |
| **BLG-02** | **Tenggat & "Pesan Ulang" pada Jalur QRIS** | `D-007`, `R-009`, `R-024` | **`Recommendation` / `Open Question`:** Tegaskan bahwa perpanjangan tenggat kasir (`D-009`) **tidak** berlaku untuk QRIS; dukung pesan ulang satu klik bila QRIS kedaluwarsa tanpa dana masuk; tetapkan fallback expiry lokal jika gateway tidak mengirim expiry eksplisit. |
| **BLG-03** | **Perpindahan Metode Pembayaran (*Payment Method Switching*)** | `D-004`, `R-016` | **`Recommendation`:** Sebelum dana terverifikasi/diterima, pelanggan mengganti metode pembayaran lewat pembatalan pesanan lama (salin ke keranjang per `R-016`) dan membuat pesanan/kode baru agar audit transaksi tetap bersih. |
| **BLG-04** | **Definisi "Kunjungan Berakhir" pada Sesi Meja** | `R-044` | **`Final Decision` (`OQ-P1-03` — Diputuskan PO pada 6 Desember 2026): Opsi 2 — TTL otomatis + tombol manual "Akhiri Sesi / Kosongkan Meja" di POS.** Pemutusan sesi memblokir pembuatan pesanan baru tanpa scan QR aktif, sementara pelacakan dan pelunasan pesanan yang sudah diterima tetap dapat diakses sesuai `R-044`. |
| **BLG-05** | **Mekanisme Persetujuan Manajer saat Off-Site** | `R-017`, `R-018`, `R-046`, `R-050`, `D-015` | **`Final Decision` (`OQ-P1-04` — Diputuskan PO pada 6 Desember 2026): Opsi 1 — Remote Approval.** Kasir mengajukan dari POS, manajer menyetujui atau menolak dari akunnya sendiri pada perangkat manajer (menjamin *separation of duties* `R-046` tanpa *PIN override* di terminal kasir). |
| **BLG-06** | **Koreksi Item Lebih Mahal pada Pesanan Sudah Lunas** | `R-039` | **`Final Decision` (`OQ-P1-01` — Diputuskan PO pada 6 Desember 2026):** Untuk MVP pilot, jika pesanan yang sudah lunas dikoreksi menjadi item lebih mahal, gunakan alur **pembatalan atau refund pesanan asal lalu buat pesanan baru** (tidak mendukung pembayaran selisih/*top-up* multi-payment pada pesanan yang sama di MVP). C-01 memperjelas bahwa refund penuh harus selesai sebelum pengganti dikirim. Detail C-01 sampai C-06 tercatat di D-035. |
| **BLG-07** | **Empat Temuan Inventory Terbuka (`R-092`–`R-095`)** | [product-discovery.md](product-discovery.md#L137-L142) | **`Open Question` (Post-MVP):** Bukan blocker pilot MVP; tetap dicatat sebagai item terbuka hingga memasuki fase implementasi inventory pasca-MVP. |

---

## 4. Missing Requirements (Kebutuhan Pilot yang Perlu Dilengkapi)

1. **MR-01 — Master Data & Setup Outlet Minimum (`Confirmed Addition to MVP Scope`):**
   - Manajemen profil outlet, konfigurasi tarif pajak, biaya layanan, dan aturan pembulatan (`R-047`), CRUD meja & generate QR awal (`R-027`), serta CRUD akun staf, peran, dan pemulihan akses (`R-046`, `R-051`).
2. **MR-02 — Daftar Metode Pembayaran di POS (`Final Decision` `OQ-P1-05` — Diputuskan PO pada 6 Desember 2026):**
   - Daftar resmi metode pembayaran di kasir POS untuk pilot adalah **Tunai (`CASH`)**, **EDC Debit (`EDC_DEBIT`)**, **EDC Kredit (`EDC_CREDIT`)**, dan **QRIS Statis Kasir (`STATIC_QRIS_POS`)** untuk pencatatan `R-020` dan rekap shift `R-021`.
3. **MR-03 — Format Kode Pesanan Singkat (`Recommendation`):**
   - Gunakan kode pendek yang *voice-friendly* (mis. 4–5 karakter alfanumerik tanpa huruf/angka ambigu seperti `0/O/1/I`, atau nomor antrean harian unik per pesanan aktif lintas shift sesuai `R-043`).
4. **MR-04 — Kebutuhan Printer Fisik saat Pilot (`Final Decision` `OQ-P1-05` — Diputuskan PO pada 6 Desember 2026):**
   - Pilot menggunakan **Struk Digital + Browser Print layout 58mm/80mm** (`R-025`), tanpa integrasi driver ESC/POS (*WebUSB/Web Bluetooth/print bridge*) di MVP.

---

## 5. Batas Scope Disetujui (MVP vs Post-MVP)

- **MVP Pilot (1 Outlet, Dine-In Only):**
  - Katalog bersama & ketersediaan manual (`D-018`, `BL-016`, `BL-032`–`BL-033`), Master Data Setup Minimum (`MR-01`).
  - Pemesanan mandiri tamu via QR meja (`BL-001`, `BL-012`, `BL-020`–`BL-022`), 3 alur pembayaran: QRIS dari HP (`BL-004`), Bayar di outlet (`BL-006`–`BL-008`, `BL-010`–`BL-011`, `BL-019`), dan Bayar belakangan dengan pengaman (`BL-009`, `BLG-01`).
  - Antrean KDS barista & pengantaran ke meja (`BL-003`, `BL-014`, `BL-023`–`BL-025`, `BL-041`–`BL-042`).
  - Koreksi sebelum/di bar, refund dengan persetujuan manajer, racik ulang, dan penutupan tagihan tidak tertagih (`BL-013`, `BL-026`–`BL-028`, `BL-053`, dengan keputusan `BLG-06`).
  - POS walk-in, pencatatan pembayaran, buka/tutup/serah terima shift laci, struk digital + cetak (`BL-029`–`BL-031`, `BL-035`, `BL-038`–`BL-040`).
  - Pemulihan koneksi, RBAC & audit log, pemulihan akun, aksesibilitas, laporan shift & metrik pilot, serta latihan pemulihan data (`BL-018`, `BL-034`, `BL-036`–`BL-037`, `BL-043`–`BL-046`, `BL-054`–`BL-056`).
- **Post-MVP (Ditunda):**
  - Inventory & BOM penuh (`BL-017`, `BL-057`–`BL-094`), Transfer VA (`BL-005`), Ambil di bar (`BL-015`), Transaksi offline penuh (`BL-047`), Takeaway (`BL-048`), Delivery (`BL-049`), Gabung/Bagi tagihan (`BL-050`–`BL-051`), Multi-outlet (`BL-052`).

---

## 6. Open Questions untuk Diselesaikan Bertahap di Phase 2

Keputusan pilot C-01 sampai C-06 telah dikonfirmasi PO. Acuan operasional terkini ada di [D-035](product-discovery.md#keputusan-pilot-setelah-technical-review).

- **OQ-P1-02 (`BLG-01`):** **`Final Decision` (Terjawab oleh PO — 6 Desember 2026):** Batas nominal maksimal per pesanan dapat diinput/diubah oleh Manajer di pengaturan outlet; batas pesanan Bayar belakangan aktif per sesi meja = 3 pesanan (dapat disesuaikan). Seluruh Open Questions MVP (`OQ-P1-01` s.d. `OQ-P1-05`) telah berstatus `Final Decision`.
- **OQ-P1-03 (`BLG-04`):** **`Final Decision` (Terjawab oleh PO — 6 Desember 2026):** Opsi 2 — TTL otomatis + tombol manual "Kosongkan Meja" di POS (ditambah invalidasi otomatis bila QR meja dirotasi).
- **OQ-P1-04 (`BLG-05`):** **`Final Decision` (Terjawab oleh PO — 6 Desember 2026):** Opsi 1 — Remote Approval dari akun Manajer sendiri di perangkatnya.
- **OQ-P1-05 (`MR-02`, `MR-04`):** **`Final Decision` (Terjawab oleh PO — 6 Desember 2026):** Metode POS pilot = `CASH`, `EDC_DEBIT`, `EDC_CREDIT`, `STATIC_QRIS_POS`; cetak struk pilot = Struk Digital + Browser Print 58mm/80mm.
- **R-092 hingga R-095:** Kebijakan lanjutan inventory pasca-MVP (bukan blocker pilot).
