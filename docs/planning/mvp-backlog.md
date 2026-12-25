# KopiHub — MVP Backlog Refinement (Phase 3)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Cakupan:** Pilot 1 Coffee Shop (Dine-In Only)
- **Dokumen Teknis Acuan:** [Architecture](../technical/architecture.md), [Database Design](../technical/database-design.md), [API Contract](../technical/api-contract.md), [Business Process Design](../technical/business-process-design.md), [Infrastructure](../technical/infrastructure.md), [Security Design](../technical/security-design.md), [Testing Strategy](../technical/testing-strategy.md)

**Skala Prioritas:**
- **`P0`**: Wajib untuk MVP Pilot (blocker operasional).
- **`P1`**: Penting untuk kelengkapan & evaluasi pilot, bukan blocker alur transaksi inti.
- **`P2`**: *Nice to have* di pilot (peningkatan kenyamanan tanpa mengubah inti alur).

---

## A. BACKLOG MVP PILOT (1 Outlet, Dine-In Only)

### EPIC-01: Fondasi Sistem, Autentikasi, RBAC & Master Data Outlet
- **Feature 1.1 — Skema Database Inti & Konfigurasi PostgreSQL**
  - *User Story:* Sebagai tim teknis, saya membutuhkan skema PostgreSQL beserta *partial unique indexes* agar integritas order, pembayaran, tiket, dan shift terjamin.
- **Feature 1.2 — Akun Staf, RBAC, Pencabutan Sesi & Audit Log**
  - *User Story (`US-022`, `US-025`, `FR-043`, `FR-066`):* Sebagai manajer & staf, saya membutuhkan akun individual dengan hak akses per peran dan pencabutan sesi perangkat hilang agar riwayat tindakan akurat.
- **Feature 1.3 — Setup Outlet, Meja/QR & Kontrol Layanan**
  - *User Story (`US-020`, `MR-01`, `FR-032`, `FR-035`, `FR-036`):* Sebagai manajer dan kasir, saya ingin mengelola tarif pajak/pembulatan, meja/QR, dan jeda layanan agar outlet siap beroperasi mandiri.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-001** | Siapkan konfigurasi PostgreSQL (driver database untuk sesi/cache/queue per ADR-003), konvensi public ID, kalkulasi harga dan middleware korelasi/idempotensi. Sediakan PostgreSQL terisolasi di CI dan lokal, versi mayor sama dengan target pilot serta pdo_pgsql (H-12). | P0 | — | CI menampilkan versi PostgreSQL dan migrasi sukses dari DB pengujian kosong. Suite feature/integrasi berbasis DB menolak driver selain PostgreSQL atau target selain DB pengujian. Hasil tarif/pembulatan cocok dengan contoh AC-064. | Unit test harga tanpa DB, smoke test koneksi dan guard target, serta verifikasi CI. | Lulus. GitHub Actions dev d60f276 memverifikasi PostgreSQL 18.7, migrasi database kosong, guard dan kalkulator dari struk publik. |
| **TASK-002** | Buat migrasi dan model inti MVP beserta partial unique indexes dan check larangan self-approval (ADR-002). | P0 | `TASK-001` | Migrasi dari PostgreSQL kosong berhasil. DB menolak duplikat kode aktif/CONFIRMED payment/PRIMARY ticket/OPEN shift dan persetujuan diri sendiri. | Uji constraint dan rollback di PostgreSQL. Gunakan fixture committed dan koneksi independen untuk skenario konkurensi. | Lulus verifikasi lokal PostgreSQL 18.7. |
| **TASK-003** | Implementasi autentikasi staf individual, Laravel Policies terisolasi `outlet_id` (`BARISTA`, `CASHIER`, `can_deliver`, `MANAGER`), CRUD staf, dan pencabutan sesi via `token_version` (`BL-044`, `BL-054`). | P0 | `TASK-002` | Staf hanya bisa mengakses rute perannya; perangkat yang dicabut sesinya langsung ditolak ke layar login (`AC-045`, `AC-068`). | Feature test RBAC matrix per peran & uji pencabutan sesi `AC-068` di M1. Bukti alih tugas ada pada TASK-024/025 di M2. | Lulus lokal untuk login, akses per outlet, pengelolaan staf dan pencabutan sesi. Alih tugas diuji pada M2. |
| **TASK-004** | Implementasi `audit_logs` *append-only* dan kerangka antrean **Remote Approval** (`approval_requests` + blokir *self-approval* 2 lapis per `OQ-P1-04`, `R-046`). | P0 | `TASK-003` | Pengaju yang memiliki peran manajer tetap ditolak (`403`) saat menyetujui pengajuannya sendiri (`AC-063`). | Feature test `SELF_APPROVAL_FORBIDDEN` & integritas `audit_logs`. | Lulus lokal untuk antrean, persetujuan, idempotensi pengajuan dan audit append-only. Efek bisnis mengikuti slice pemilik transaksi. |
| **TASK-005** | Bangun halaman Panel Manajer untuk pengaturan outlet: tarif pajak/service charge/pembulatan (`outlet_pricing_versions`), toggle & batas nominal `Bayar belakangan` (`OQ-P1-02`), serta CRUD meja + cetak & rotasi QR (`MR-01`, `BL-037`). | P0 | `TASK-003` | QR yang dirotasi langsung menolak pemindaian sesi baru; perubahan tarif membuat versi konfigurasi baru (`AC-038`, `AC-064`). | Feature test rotasi QR & versioning tarif; UI check Manager. | Lulus lokal untuk versi harga, pengaturan outlet, QR lokal dan rotasi. Fixture publik AC-064 lulus pada kalkulator. Uji cetak fisik masih terbuka. |
| **TASK-006** | Bangun kontrol buka/jeda layanan dengan alasan wajib, persistensi dan audit (BL-036, R-026). Penyiaran ditangani TASK-009 di M2. | P0 | `TASK-005` | Server menyimpan status/alasan dan memblokir kiriman baru saat jeda. Penyajian/pelunasan order aktif tetap tersedia saat jalur terkait terintegrasi (AC-037). | Feature test guard dan audit M1. UI tamu dibuktikan pada M2. | Lulus lokal untuk perubahan status, guard penerimaan dan audit M1. Integrasi layar tamu mengikuti M2. |

---

### EPIC-02: Katalog Menu Bersama & Ketersediaan Manual
- **Feature 2.1 — Manajemen Katalog & Modifier**
  - *User Story (`US-020`, `FR-031`):* Sebagai manajer, saya ingin mengelola kategori, produk, modifier wajib/opsional, dan harga di satu katalog bersama HP dan POS.
- **Feature 2.2 — Kontrol Ketersediaan Manual (`D-018`)**
  - *User Story (`US-012`, `FR-016`):* Sebagai barista/kasir, saya ingin menandai produk atau opsi bahan (mis. Susu Oat) habis sekali saja untuk seluruh menu terkait.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-007** | Bangun CRUD kategori, produk, modifier group (wajib/opsional, min/max select), dan modifier option beserta harga delta di Panel Manajer (`BL-032`). | P0 | `TASK-003` | Dua varian modifier berbeda pada produk yang sama tampil sebagai rincian terpisah dan harga terhitung benar (`AC-033`, `AC-065`). | Feature test CRUD katalog & validasi opsi wajib. | Lulus lokal untuk manajemen katalog dan harga varian dari data uji. Checkout tamu diuji pada M2. |
| **TASK-008** | Implementasi kontrak `ItemAvailabilityChecker` (`ManualAvailabilityChecker` hook untuk Post-MVP `K-01`) dan endpoint toggle `Tersedia`/`Habis` untuk Kasir/Barista (`BL-016`, `R-001`–`R-002`). | P0 | `TASK-007` | Menandai satu opsi bahan habis menonaktifkan opsi tersebut di semua menu; jika semua opsi wajib habis, menu tidak bisa dipesan (`AC-017`). | Unit & Feature test aturan ketersediaan manual & grup wajib. | Lulus lokal untuk toggle bersama dan guard grup pilihan wajib. |
| **TASK-009** | Sampaikan perubahan ketersediaan dan jeda layanan ke layar tamu/POS setelah commit. Sinkronkan layar melalui Reverb dan fallback (BL-016, BL-032, BL-036). | P1 | `TASK-006`, `TASK-008`, `TASK-011`, `TASK-027` | HP menampilkan alasan jeda dan status opsi terbaru dengan push maupun fallback (AC-037, AC-044, AC-058). | Uji browser dengan Reverb aktual, putuskan push dan verifikasi hasil via polling. | Backlog |

---

### EPIC-03: Pemesanan Mandiri Pelanggan via QR Meja
- **Feature 3.1 — Akses Tamu via QR Meja & Sesi Terisolasi**
  - *User Story (`US-015`, `FR-012`, `FR-019`):* Sebagai pelanggan di meja, saya ingin scan QR dan langsung melihat menu beserta nomor meja tanpa login.
- **Feature 3.2 — Keranjang, Validasi Checkout & 3 Jalur Bayar**
  - *User Story (`US-001`, `US-006`, `US-015`, `FR-001`, `FR-020`):* Sebagai pelanggan, saya ingin meninjau rincian harga, memilih cara bayar, dan mengirim pesanan dari meja.
- **Feature 3.3 — Pelacakan Pesanan, Batal Mandiri & Pesan Ulang**
  - *User Story (`US-014`, `US-017`, `FR-018`, `FR-021`, `FR-025`):* Sebagai pelanggan, saya ingin melacak progres, membatalkan pesanan *Bayar di outlet* sebelum bayar, atau memesan ulang bila kedaluwarsa.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-010** | Implementasi `GET /q/{qrToken}`, middleware `ResolveGuestTableSession`, cookie `HttpOnly`, isolasi sesi tamu, TTL idle otomatis, dan endpoint POS **"Kosongkan Meja"** (`BL-012`, `BL-020`, `OQ-P1-03`). | P0 | `TASK-005` | Pelanggan tidak melihat pesanan sesi lain meski tahu kode; setelah meja dikosongkan/QR diganti, order baru butuh scan ulang sementara lacak/lunas order lama tetap jalan (`AC-021`, `AC-061`). | Feature test isolasi sesi, TTL scheduler, & aksi Kosongkan Meja. | Backlog |
| **TASK-011** | Bangun halaman Web Menu Tamu (`/menu`), bottom-sheet modifier, dan persistensi keranjang browser (`localStorage`) terhadap reload/putus koneksi (`BL-001`, `BL-032`, `BL-043`). | P0 | `TASK-007`, `TASK-010` | Reload halaman mempertahankan keranjang; nomor meja aktif dan opsi wajib yang kosong ditandai jelas (`AC-012`, `AC-033`). | Component/type check Vue + Feature test Inertia props `/menu`. | Backlog |
| **TASK-012** | Implementasi `POST /orders` dengan generator `short_code` *voice-friendly* (`MR-03`), snapshot harga/tarif (`R-047`), deteksi perubahan katalog (`409 CATALOG_CHANGED`, `R-041`), idempotency, dan batas `Bayar belakangan` (`OQ-P1-02`). | P0 | `TASK-008`, `TASK-011` | Perubahan harga/ketersediaan saat checkout menampilkan ringkasan revisi sebelum disetujui; batas nominal & max 3 order `Bayar belakangan` per sesi ditegakkan (`AC-034`, `AC-058`). | Unit test `short_code`; Feature test submit 3 jalur, `CATALOG_CHANGED`, idempotensi, & limit Bayar belakangan. | Backlog |
| **TASK-013** | Bangun halaman Ringkasan Checkout & Tracker `/orders/{public_id}` yang menampilkan status pembayaran dan status produksi secara terpisah serta riwayat pesanan dalam satu sesi (`BL-021`, `BL-022`, `R-044`). | P0 | `TASK-012` | Reload halaman membuka kembali pesanan aktif dengan status pembayaran vs produksi terpisah dan instruksi tunggu di meja saat siap (`AC-022`, `AC-023`). | Feature test akses `/orders/{public_id}` milik sesi vs ditolak untuk sesi lain. | Backlog |
| **TASK-014** | Implementasi pembatalan mandiri tamu sebelum bayar (`POST /orders/{id}/cancel`) untuk `PAY_AT_OUTLET_PREPAID` dengan pengembalian isi ke keranjang (`BL-026`, `R-016`). | P0 | `TASK-012` | Batal berhasil menyalin item ke keranjang dan menutup kode lama; diblokir jika transaksi `IN_PROGRESS`/`NEEDS_REVIEW` (`AC-027`). | Feature test guard status saat batal mandiri. | Backlog |
| **TASK-015** | Implementasi aksi Pesan Ulang (`POST /orders/{id}/reorder`) untuk pesanan `EXPIRED` tanpa pembayaran tertunda, baik oleh tamu maupun kasir (`BL-019`, `R-009`). | P0 | `TASK-012` | Menyalin item, memvalidasi ulang meja/harga/ketersediaan, dan menerbitkan tepat satu order pengganti tertaut `replaced_from_order_id` (`AC-020`). | Feature test pesan ulang normal, double-submit idempoten, & blokir saat `NEEDS_REVIEW`. | Backlog |

---

### EPIC-04: Pembayaran QRIS, POS Kasir & Tenggat Bayar
- **Feature 4.1 — Integrasi QRIS Gateway & Webhook Idempoten**
  - *User Story (`US-001`, `US-003`, `FR-004`, `FR-033`):* Sebagai pelanggan, saya ingin membayar via QRIS dari HP yang sama dan melihat konfirmasi pembayaran otomatis.
- **Feature 4.2 — POS Kasir, Order Walk-in & Konfirmasi Pembayaran**
  - *User Story (`US-005`, `US-008`, `US-019`, `US-021`, `FR-006`, `FR-028`–`FR-029`):* Sebagai kasir, saya ingin mencari kode, membuat order konter, mengonfirmasi pembayaran tunai/EDC/QRIS statis, dan menerbitkan struk.
- **Feature 4.3 — Tenggat 15 Menit, Perpanjangan Kasir & Penanganan `Perlu Diperiksa`**
  - *User Story (`US-004`, `US-007`, `FR-008`, `FR-010`–`FR-011`, `FR-053`):* Sebagai kasir, saya ingin memperpanjang tenggat bayar di kasir saat antrean panjang dan menyelesaikan pembayaran meragukan (`NEEDS_REVIEW`).

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-016** | Simpan percobaan dan merchant reference sebelum request QRIS. Integrasikan pencarian status dan recovery timeout dengan adapter vendor yang lulus BL-034 (C-05). | P0 | `TASK-012`, BL-034 | Satu HP menyelesaikan pembayaran dan timeout memakai percobaan asal (AC-035, AC-065). | Fake HTTP dan transaksi vendor uji. | Backlog |
| **TASK-017** | Satukan keputusan webhook/query. Verifikasi identitas, nominal, mata uang, waktu dan status bayar, lalu simpan inbox durable dan klasifikasikan dana terminal/duplikat (C-04/C-05). | P0 | `TASK-016`, `TASK-020`, `TASK-023` | Order OPEN layak menghasilkan satu pelunasan, struk dan tiket. Dana terminal atau penerimaan kedua masuk pemeriksaan tanpa tiket (AC-054, AC-055). | PostgreSQL race, replay, event telat/keluar urutan dan mismatch. | Backlog |
| **TASK-018** | Bangun layar POS Kasir (`/pos`): pencarian `short_code`, filter meja, pengelompokan `Menunggu Bayar`, `Tagihan Terbuka`, `Perlu Diperiksa`, `Riwayat`, serta input pesanan *walk-in* `POST /pos/orders` (`BL-029`, `BL-038`). | P0 | `TASK-012`, `TASK-003` | Kasir menemukan tagihan lewat kode atau meja; pesanan identik dibedakan lewat penanda tambahan (`AC-030`, `AC-039`, `AC-060`). | Feature test pencarian POS, scoping outlet, dan walk-in order. | Backlog |
| **TASK-019** | Implementasikan mulai dan konfirmasi pembayaran POS terhadap satu percobaan, dengan laci aktual untuk tunai dan pelunasan idempoten (C-02/C-03). | P0 | `TASK-018`, `TASK-023`, `TASK-034` | Satu percobaan lintas terminal. Konfirmasi menghasilkan satu penerimaan, struk, dan paling banyak satu tiket (AC-031, AC-040, AC-055, AC-059). | Feature test dua terminal dan race lock laci. | Backlog |
| **TASK-020** | Sediakan pemeriksaan dasar Bayar di outlet pada M3. Cocokkan bukti, dana nihil atau hasil masih tidak pasti. M4 menambah kasus QRIS terminal melalui TASK-017, M5 mencairkan melalui TASK-031. | P0 | `TASK-019`, `TASK-021` | Tidak dapat menagih/pesan ulang selagi hasil belum pasti. Resolusi POS tercatat dan tidak menerbitkan tiket ganda (AC-055). | Feature test disconnect, pelunasan tepat waktu dan verifikasi dana nihil. | Backlog |
| **TASK-021** | Scheduler expiry, perpanjangan dan pemulihan durasi. Serialisasikan dengan start dan perubahan periode (C-03). | P0 | `TASK-012`, `TASK-019` | Pesanan baru setelah periode memakai 15 menit. Order terminal tidak dibuka kembali. Percobaan yang belum pasti masuk pemeriksaan (AC-008, AC-010, AC-011, AC-055). | Uji waktu terkontrol dan race PostgreSQL. | Backlog |
| **TASK-022** | Implementasi penerbitan `receipts` otomatis saat lunas dan halaman Struk Digital + Browser Print layout 58mm/80mm serta cetak ulang tanpa duplikasi transaksi (`BL-035`, `OQ-P1-05`). | P0 | `TASK-019` | Struk memuat kode, meja, item, total, metode, dan waktu bayar; cetak ulang menambah `print_count` tanpa transaksi baru (`AC-036`). | Feature test snapshot struk & otorisasi akses struk. | Backlog |

---

### EPIC-05: KDS Barista, Pengantaran ke Meja & Real-Time Sync
- **Feature 5.1 — Antrean Produksi Barista (KDS)**
  - *User Story (`US-002`, `US-016`, `US-021`, `FR-003`, `FR-022`–`FR-023`, `FR-040`–`FR-041`):* Sebagai barista, saya ingin melihat tiket terurut FIFO, mengklaim tiket, menandai siap, dan menandai item bermasalah.
- **Feature 5.2 — Pengantaran ke Meja & Pindah Meja**
  - *User Story (`US-010`, `FR-014`, `FR-024`, `FR-036`, `FR-060`):* Sebagai staf antar, saya ingin mengklaim tiket siap, mengantarnya ke meja yang benar, atau melakukan serah terima.
- **Feature 5.3 — Real-Time Reverb & Pemulihan Koneksi**
  - *User Story (`US-022`, `FR-042`):* Sebagai staf & pelanggan, saya ingin layar diperbarui seketika ($\le 3$ detik) dan pulih otomatis tanpa duplikasi saat jaringan terputus.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-023** | Bangun aksi pembuatan tiket utama dan pencatatan waktu masuk produksi. Integrasikan pemicu Bayar belakangan saat submit di M2. POS dan QRIS terintegrasi pada TASK-019 (M3) dan TASK-017 (M4). | P0 | `TASK-002`, `TASK-012` | Submit Bayar belakangan membuat satu tiket utama dan tagihan terbuka. Retry merujuk order dan tiket asal (AC-009). Penutupan AC-054 pada M4. | Feature test submit/retry di PostgreSQL serta constraint PRIMARY. Bukti pemicu prabayar mengikuti slice masing-masing. | Backlog |
| **TASK-024** | Bangun KDS FIFO, klaim atomik, status racikan/siap dan flag item bermasalah. Sediakan pengambilalihan tiket oleh staf berwenang saat akun pemegang tugas tidak bisa melanjutkan. | P0 | `TASK-003`, `TASK-023` | Klaim menghasilkan satu penanggung jawab. PROBLEM menahan READY. Pengganti meneruskan tiket dan progres yang sama. Audit mencatat staf asal dan pengganti (AC-042, AC-043, AC-068). | Race klaim pada PostgreSQL, serta uji takeover dan penolakan perangkat lama. | Backlog |
| **TASK-025** | Bangun layar dan aksi antar, klaim, handoff, return-ready, pindah meja dan pengambilalihan tugas ketika pengantar awal tidak dapat melanjutkan. TASK-030 menutup penarikan saat pembatalan (C-06). | P0 | `TASK-003`, `TASK-024` | Klaim tunggal, tujuan meja konsisten dan layar usang ditolak. Pengantar pengganti menggunakan tiket yang sama. Audit mencatat alih tugas (AC-026, AC-038, AC-062, AC-068). | Uji race klaim, handoff, alih tugas setelah pencabutan, dan perubahan tujuan. | Backlog |
| **TASK-026** | Siapkan Reverb/Echo, otorisasi channel dan event after-commit lintas permukaan sesuai ADR-004. | P0 | `TASK-023` | Buktikan waktu tampil tiket pada KDS di M2 untuk Bayar belakangan. Lengkapi pengukuran setelah pemicu POS/QRIS tersedia dan verifikasi AC-066 pada M6. | Uji otorisasi channel dan ukur waktu tampil pertama di perangkat KDS dengan Reverb aktual. | Backlog |
| **TASK-027** | Implementasi indikator koneksi terputus + waktu update terakhir, *fallback polling* otomatis saat WebSocket putus, dan *full state resync* (`router.reload()`) saat tersambung kembali (`BL-043`, `R-033`). | P0 | `TASK-026` | Saat koneksi putus lalu pulih, KDS/POS memuat ulang antrean aktif tanpa duplikasi tiket (`AC-044`). | Manual/automated simulation putus-sambung WebSocket & reload resync. | Backlog |
| **TASK-028** | Tambahkan notifikasi audio opsional di KDS dengan toggle mute dan penanda visual tiket baru (`BL-041`, `R-031`). | P2 | `TASK-024` | Saat audio dimatikan, penanda visual tiket baru dan lama tunggu tetap jelas (`AC-042`). | UI verification di browser tablet/desktop. | Backlog |

---

### EPIC-06: Pengecualian Transaksi, Remote Approval Manajer & Racik Ulang
- **Feature 6.1 — Koreksi Tiket, Pembatalan & Aturan `BLG-06`**
  - *User Story (`US-018`, `FR-026`, `FR-054`):* Sebagai kasir & manajer, saya ingin mengoreksi item sesuai tahap produksi dan dampak harga dengan riwayat persetujuan pelanggan.
- **Feature 6.2 — Refund & Penutupan Tagihan Tidak Tertagih (`D-015`)**
  - *User Story (`US-009`, `US-018`, `FR-013`, `FR-027`):* Sebagai kasir & manajer, saya ingin memproses refund dengan bukti transaksi dan menutup tagihan kabur sebagai kerugian.
- **Feature 6.3 — Racik Ulang Setelah Penyerahan (`R-050`)**
  - *User Story (`US-024`, `FR-065`):* Sebagai pelanggan & barista, saya ingin minuman salah racik dibuat ulang melalui persetujuan manajer tanpa pungutan tambahan.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-029** | Implementasikan koreksi sesuai progres dan harga. Pengganti lebih mahal untuk pesanan lunas menunggu penghentian layanan dan refund penuh selesai, lalu checkout pengganti tertaut (C-01). | P0 | `TASK-004`, `TASK-024`, `TASK-031` | Pengganti memakai harga/ketersediaan terkini dan satu tautan asal setelah pelanggan mengonfirmasi (AC-028, AC-056). | Feature test perubahan harga, refund tertunda, retry dan pengganti ganda. | Backlog |
| **TASK-030** | Tangani pembatalan penuh/sebagian dengan approval. Saat sedang diantar, tunggu konfirmasi penarikan atau penyerahan aktual dari pengantar aktif (C-06). | P0 | `TASK-004`, `TASK-025` | Penarikan parsial menyisakan tiket siap untuk item yang masih aktif. Penyerahan lebih dahulu menutup jalur pembatalan prapenyerahan (AC-056, AC-057, AC-062). | Uji kedua urutan race cancel vs deliver dan perubahan revisi. | Backlog |
| **TASK-031** | Cadangkan kuota refund saat approval, tahan pencairan hingga hasil penarikan, lalu mulai/konfirmasi pencairan dengan bukti dan identitas aksi. Tangani dana QRIS terminal (C-01/C-02/C-04/C-06). | P0 | `TASK-017`, `TASK-020`, `TASK-030`, `TASK-034` | Refund kumulatif tidak melebihi dana sumber. Hasil tunai belum pasti diperiksa sebelum pencairan ulang atau tutup laci (AC-029, AC-055, AC-057, AC-059). | Race PostgreSQL dua approval, close vs disburse, dan uji refund QRIS. | Backlog |
| **TASK-032** | Ajukan dan setujui penutupan tagihan Bayar belakangan tidak tertagih di bawah lock order yang sama dengan pelunasan (C-02). | P0 | `TASK-004`, `TASK-019` | Jika sudah lunas, persetujuan kerugian ditolak. Jika write-off menang, penagihan ditolak. Rugi dicatat sekali tanpa penerimaan (AC-014). | Race pelunasan vs write-off. | Backlog |
| **TASK-033** | Implementasi pengajuan & **Remote Approval** Racik Ulang (`REMAKE`) setelah `DELIVERED` yang menerbitkan tepat satu tiket `REMAKE` tertaut `parent_ticket_id` tanpa mengubah tagihan (`BL-053`, `R-050`). | P0 | `TASK-004`, `TASK-025` | Sebagian item (mis. 1 dari 2 minuman) dibuat ulang dan diantar ulang; pengiriman ulang approval merujuk tiket yang sama (`AC-067`). | Feature test `REMAKE` partial items & idempotensi approval. | Backlog |

---

### EPIC-07: Manajemen Shift Laci Kasir & Laporan Evaluasi Pilot
- **Feature 7.1 — Buka/Tutup Shift, Mutasi Kas & Serah Terima**
  - *User Story (`US-019`, `US-021`, `FR-030`, `FR-039`):* Sebagai kasir & manajer, saya ingin mencatat saldo awal, kas masuk/keluar, hitung fisik, selisih, dan serah terima tagihan terbuka/tertunda.
- **Feature 7.2 — Laporan Shift & Metrik Evaluasi Pilot (`R-035`, `R-049`)**
  - *User Story (`US-022`, `FR-044`, `R-005`):* Sebagai manajer, saya ingin menelusuri rekap keuangan shift ke transaksi sumber dan mengevaluasi durasi antrean/produksi.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-034** | Buka/tutup shift, mutasi laci, hitung fisik dan serah terima. Gunakan lock shift untuk kas dan tahan tutup bila hasil perpindahan dana tidak pasti (C-02). | P0 | `TASK-003` | Satu shift aktif per laci. Mutasi di bawah shift aktual, dan pencairan tertunda yang belum dimulai tersedia untuk shift berikutnya (AC-032, AC-041, AC-059). | Race tutup laci terhadap penerimaan/pencairan serta agregasi saldo. | Backlog |
| **TASK-035** | Bangun laporan shift dan audit log dengan penelusuran ke transaksi sumber. Siapkan laporan ini sebagai bahan rekonsiliasi wajib TASK-039. | P1 | `TASK-031`, `TASK-032`, `TASK-034` | Ringkasan penerimaan per metode, refund selesai, mutasi kas, kerugian dan tagihan terbuka cocok dengan transaksi sumber (AC-046, AC-047). | Feature test agregasi dan penelusuran transaksi; verifikasi ulang saat uji satu shift. | Backlog |
| **TASK-036** | Bangun halaman Metrik Evaluasi Pilot (`/manager/reports/pilot-metrics`): jumlah order per jalur, persentase tiket tampil $\le 3$ detik (`AC-066`), durasi masuk $\to$ siap & siap $\to$ diantar, serta input observasi antrean fisik sebelum/selama pilot (`BL-018`, `BL-045`). | P1 | `TASK-025`, `TASK-026` | Menampilkan persentase tiket $\le 3$s, jumlah tiket hilang/ganda, serta perbandingan median antrean (`AC-019`, `AC-066`). | Unit & Feature test kalkulasi persentil/median & metrik durasi tiket. | Backlog |

---

### EPIC-08: Aksesibilitas, Pemulihan Data & Uji Operasional 1 Shift
- **Feature 8.1 — Aksesibilitas HP & Keyboard-First POS (`R-053`)**
  - *User Story (`US-027`, `FR-068`):* Sebagai pengguna HP atau kasir, saya ingin tetap bisa membaca status dengan teks jelas, pembesaran huruf, dan mengoperasikan POS dengan keyboard.
- **Feature 8.2 — Kesiapan Operasional & Latihan Pemulihan (`R-052`, `R-036`)**
  - *User Story (`US-026`, `US-022`, `FR-045`, `FR-067`):* Sebagai pengelola outlet, saya ingin memverifikasi pemulihan backup dan kelulusan uji simulasi 1 shift penuh sebelum pilot dibuka.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-037** | Audit & sempurnakan aksesibilitas: label teks eksplisit untuk semua badge status di HP/POS/KDS, dukungan *text scaling* mobile tanpa terpotong, serta navigasi keyboard lengkap (`Tab`/`Enter`/shortcut) untuk cari kode & konfirmasi di POS (`BL-056`, `R-053`). | P1 | `TASK-013`, `TASK-018` | Pelanggan membedakan status bayar vs produksi tanpa bergantung warna; kasir menyelesaikan pencarian kode hingga konfirmasi memakai keyboard saja (`AC-070`). | Manual accessibility checklist + browser zoom 200% & keyboard-only test. | Backlog |
| **TASK-038** | Buat skrip/runbook backup otomatis PostgreSQL harian + PITR dan jalankan **Latihan Pemulihan Data** di lingkungan *staging* terpisah sebelum pembukaan pilot (`BL-055`, `R-052`). | P0 | `TASK-002`, `TASK-034` | Hasil restore di staging cocok dengan tagihan terbuka, kasus `NEEDS_REVIEW`, dan tiket aktif pembanding; RTO & selisih terdokumentasi (`AC-069`). | Operational restore drill di staging + verifikasi rekonsiliasi tertulis. | Backlog |
| **TASK-039** | Jalankan shift penuh dari buka sampai tutup. Uji tiga jalur bayar, pengecualian, pergantian staf dan SLA. Cocokkan laporan TASK-035 dengan transaksi uji. | P0 | `TASK-001`–`TASK-038`, termasuk laporan TASK-035, aksesibilitas TASK-037 dan restore TASK-038 | AC-047, AC-066, AC-068, AC-069 dan AC-070 terbukti. Sedikitnya 95% tiket tampil dalam ≤3 detik pada koneksi normal, tanpa tiket hilang atau ganda dalam sampel. Laporan dan transaksi sumber cocok. | Uji shift, rekonsiliasi, bukti browser/perangkat dan sign-off PO. | Backlog |

---

### Bukti implementasi slice pertama M1

- **PostgreSQL 18.7 dan PHP 8.6.0.** Enam migrasi berhasil dari database kosong. Tiga migrasi inti berhasil di-rollback dan diterapkan ulang. Dua seed demo menghasilkan satu outlet, satu versi harga, satu produk dan satu pengguna demo.
- **Tes lokal.** 20 tes dan 59 assertion lulus. Guard menolak SQLite dan nama database non-uji. Dua koneksi PostgreSQL membuktikan percobaan pembayaran terkonfirmasi kedua menunggu transaksi pertama dan ditolak setelah transaksi pertama commit. Pint dan Larastan selesai tanpa temuan yang tersisa.
- **Bukti tertunda.** Workflow GitHub Actions sudah memiliki service PostgreSQL dan langkah migrasi. Hasil eksekusi GitHub Actions belum tersedia. Kalkulator AC-064 diverifikasi dengan contoh publik untuk kedua kemungkinan dasar pajak atas biaya layanan. Kesamaan hasil POS/HP dan penelusuran refund tetap dibuktikan saat alurnya tersedia. Middleware M1 memvalidasi key. Pencatatan dan replay efek tiap mutasi mengikuti task pemilik aksi.

### Bukti slice operasi outlet M1

- **Verifikasi lokal.** `composer ci:check` lulus dengan PostgreSQL 18.7, termasuk 27 tes dan 162 assertion, Pint, Larastan, serta gate frontend dan pemeriksaan tipe Vue. Build frontend juga lulus.
- **Identitas dan audit.** Login staf, pengelolaan akun oleh manajer, pembatasan outlet dan pencabutan sesi diuji lewat rute aplikasi. Dua pengajuan ulang merujuk satu persetujuan. Policy menolak persetujuan diri sendiri. Trigger PostgreSQL melindungi audit dari perubahan.
- **Outlet dan katalog.** Perubahan tarif membuat versi baru. QR SVG dibuat lokal memakai BaconQrCode yang disetujui PO. Rotasi menolak token lama dan mengakhiri sesi lama. Status jeda tersimpan dengan alasan dan guard tersedia untuk integrasi checkout. Toggle opsi bersama berlaku pada produk yang menautkan opsi tersebut.
- **Gerbang TASK-001.** GitHub Actions lulus pada dev d60f276 dengan PostgreSQL 18.7, migrasi dari database kosong, serta 29 tes dan 170 assertion. AC-064 memakai referensi publik untuk verifikasi kalkulator di M1. Kesamaan total POS dan HP serta penelusuran refund tetap diuji saat alurnya tersedia. [Run GitHub Actions](https://github.com/RevaldiDwiOctavian/kopi-hub-laravel/actions/runs/51787456378)

### Referensi publik untuk AC-064

| Contoh | Subtotal | Biaya layanan | Pajak | Total |
| --- | ---: | ---: | ---: | ---: |
| Safari Cafe, struk kedua pada Lampiran 1 | Rp60.000 | Rp6.000 | Rp6.000 dari subtotal | Rp72.000 |
| Ilustrasi struk KasirPOS | Rp120.000 | Rp6.000 | Rp12.600 dari subtotal dan biaya layanan | Rp138.600 |

Kedua contoh menjadi fixture kalkulator. Tes modifier dan pembulatan yang terpisah memakai data sintetis. Tarif pada contoh hanya dipakai sebagai input tes.

[Struk Safari Cafe, lampiran repositori UIN Saizu](https://repository.uinsaizu.ac.id/32942/1/HANA%20VIDA%20AZALIA%20-%20214110301088%20-%20SKRIPSI.pdf#page=125) · [Contoh struk KasirPOS](https://ihwan.id/kasirpos/pajak-pb1-dan-service-charge-di-struk)

## B. PEMISAHAN TEGAS: POST-MVP vs FUTURE SCALE-UP

### 1. Post-MVP (Pengembangan 1 Outlet Pasca-Pilot Tervalidasi)
- **POST-01 — Sistem Inventory & HPP Bahan 1 Outlet (`BL-017`, `BL-057`–`BL-094`):** Satuan dasar & konversi kemasan, resep berversi, alokasi cadangan porsi terakhir, mutasi/opname berjalan, penerimaan parsial & PO, lot/FEFO & masa buka wadah, karantina & silsilah batch olahan, perpindahan lokasi internal, HPP bahan & penyesuaian faktur, serta *shadow-mode rollout* (prasyarat: selesaikan `R-092`–`R-095`).
- **POST-02 — Kanal Pembayaran & Penyerahan Tambahan 1 Outlet:** Transfer Bank Virtual Account (`BL-005`) dan opsi Ambil di Bar per pesanan (`BL-015`).
- **POST-03 — Ekstensi POS & Hardware:** Pesanan Takeaway (`BL-048`), Penggabungan & Pembagian Tagihan / *Open Bill* lintas ronde (`BL-050`, `BL-051`), serta integrasi langsung printer thermal ESC/POS.

### 2. Future Scale-up (Ekspansi Jaringan & Skalabilitas Lanjutan)
- **SCALE-01 — Operasional Multi-Outlet & Multi-Node Infrastructure (`BL-052`, `ADR-003`):** Manajemen lintas cabang, laporan konsolidasi Owner, transfer stok antar-outlet, serta aktivasi **Redis** untuk horizontal scaling Reverb & cache/queue multi-server.
- **SCALE-02 — Mode Transaksi Offline Penuh & Sinkronisasi Konflik (`BL-047`):** Kemampuan transaksi POS lokal saat internet mati total dan rekonsiliasi konflik saat online kembali.
- **SCALE-03 — Pesan Antar Eksternal & Pertumbuhan Pelanggan (`BL-049`):** Delivery di luar outlet serta program loyalitas/poin & promo bertingkat.
