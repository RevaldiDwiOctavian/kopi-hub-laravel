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
| **TASK-009** | Sampaikan perubahan ketersediaan dan jeda layanan ke layar tamu/POS setelah commit. Sinkronkan layar melalui Reverb dan fallback (BL-016, BL-032, BL-036). | P1 | `TASK-006`, `TASK-008`, `TASK-011`, `TASK-027` | HP menampilkan alasan jeda dan status opsi terbaru dengan push maupun fallback (AC-037, AC-044, AC-058). | Uji browser dengan Reverb aktual, putuskan push dan verifikasi hasil via polling. | Lulus lokal. Push memperbarui jeda dan opsi pada menu tamu. Polling menerima jeda saat socket putus, lalu status pembukaan pulih setelah tersambung. |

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
| **TASK-010** | Implementasi `GET /q/{qrToken}`, middleware `ResolveGuestTableSession`, cookie `HttpOnly`, isolasi sesi tamu, TTL idle otomatis, dan endpoint POS **"Kosongkan Meja"** (`BL-012`, `BL-020`, `OQ-P1-03`). | P0 | `TASK-005` | Pelanggan tidak melihat pesanan sesi lain meski tahu kode; setelah meja dikosongkan/QR diganti, order baru butuh scan ulang sementara lacak/lunas order lama tetap jalan (`AC-021`, `AC-061`). | Feature test isolasi sesi, TTL scheduler, & aksi Kosongkan Meja. | Implementasi sesi lulus lokal di PostgreSQL. Verifikasi AC-021 dan AC-061 melalui alur checkout, pelacakan, dan pelunasan mengikuti integrasi. |
| **TASK-011** | Bangun halaman Web Menu Tamu (`/menu`), bottom-sheet modifier, dan persistensi keranjang browser (`localStorage`) terhadap reload/putus koneksi (`BL-001`, `BL-032`, `BL-043`). | P0 | `TASK-007`, `TASK-010` | Reload halaman mempertahankan keranjang; nomor meja aktif dan opsi wajib yang kosong ditandai jelas (`AC-012`, `AC-033`). | Feature test Inertia di PostgreSQL, pemeriksaan Vue, dan uji Chromium dengan viewport HP. | Lulus lokal. Bukti lintas POS dan tiket KDS untuk AC-012 dan AC-033 menyusul pada integrasi terkait. |
| **TASK-012** | Penawaran harga `POST /orders/quote` dan `POST /orders` dengan ID opsi numerik berbentuk string, kode singkat, snapshot harga dan tarif (`R-047`), validasi katalog, idempotensi, serta batas Bayar belakangan. | P0 | `TASK-008`, `TASK-011` | Penawaran terikat kunjungan, pilihan, harga dan metode. Perubahan meminta revisi sebelum penerbitan order/tiket. Retry identik memakai order yang sama. Batas nominal dan jumlah aktif ditegakkan (`AC-034`, `AC-058`). | PostgreSQL untuk tiga jalur pembuatan order, revisi harga, opsi habis, quote antar-kunjungan, retry, serta batas Bayar belakangan. | Lulus lokal. Integrasi pembayaran di outlet dan QRIS mengikuti M3 dan M4. |
| **TASK-013** | Bangun halaman Ringkasan Checkout & Tracker `/orders/{public_id}` yang menampilkan status pembayaran dan status produksi secara terpisah serta riwayat pesanan dalam satu sesi (`BL-021`, `BL-022`, `R-044`). | P0 | `TASK-012` | Reload halaman membuka kembali pesanan aktif dengan status pembayaran vs produksi terpisah dan instruksi tunggu di meja saat siap (`AC-022`, `AC-023`). | Feature test tracker milik kunjungan, riwayat, serta penolakan browser lain. | Lulus lokal untuk tracker, riwayat, dan push status produksi di channel pemilik pesanan. |
| **TASK-014** | Implementasi pembatalan mandiri tamu sebelum bayar (`POST /orders/{id}/cancel`) untuk `PAY_AT_OUTLET_PREPAID` dengan pengembalian isi ke keranjang (`BL-026`, `R-016`). | P0 | `TASK-012` | Batal berhasil menyalin item ke keranjang dan menutup kode lama; diblokir jika transaksi `IN_PROGRESS`/`NEEDS_REVIEW` (`AC-027`). | Feature test guard status, persaingan dengan mulai bayar di PostgreSQL, dan uji pemulihan keranjang di browser. | Lulus lokal. Kode asal berstatus Dibatalkan, keranjang terpisah dapat diedit, dan pesanan koreksi tertaut ke asal. |
| **TASK-015** | Implementasi aksi Pesan Ulang (`POST /orders/{id}/reorder`) untuk pesanan `EXPIRED` tanpa pembayaran tertunda, baik oleh tamu maupun kasir (`BL-019`, `R-009`). | P0 | `TASK-012` | Menyalin item, memvalidasi ulang meja/harga/ketersediaan, dan menerbitkan tepat satu order pengganti tertaut `replaced_from_order_id` (`AC-020`). | Uji penawaran, harga berubah, opsi habis, guard pembayaran, dua koneksi PostgreSQL, dan pelunasan pengganti. | Lulus lokal. Kasir dan pelanggan mendapatkan pengganti yang sama. Pembayaran pengganti menerbitkan satu tiket. |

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
| **TASK-016** | Simpan percobaan dan merchant reference sebelum inisialisasi QRIS. PO menyetujui simulator Laravel sebagai slice awal. Integrasi pencarian status dan recovery timeout vendor mengikuti BL-034 (C-05). | P0 | `TASK-012`. BL-034 untuk integrasi vendor. | Simulasi memakai satu referensi pada retry, memproses status dan tenggat, serta menolak akses browser lain. Satu HP dan recovery timeout vendor tetap mengikuti AC-035 dan AC-065. | Feature test dan persaingan dua koneksi PostgreSQL untuk simulasi. Fake HTTP dan transaksi vendor uji menyusul integrasi. | Simulator lulus lokal dan CI dev pada `eed16c7`. BL-034 dan validasi vendor masih terbuka. |
| **TASK-017** | Gunakan satu rekonsiliasi bagi aksi bayar dan pemeriksaan ulang simulator. Simpan bukti dalam inbox dan verifikasi identitas, nominal, mata uang, waktu dan status bayar. Integrasi webhook/query vendor mengikuti BL-034 (C-04/C-05). | P0 | `TASK-016`, `TASK-020`, `TASK-023` | Order OPEN layak menghasilkan satu pelunasan, struk dan tiket. Dana terminal atau penerimaan kedua masuk pemeriksaan tanpa tiket (AC-054, AC-055). | PostgreSQL untuk persaingan dua koneksi, replay, pemulihan transaksi, dana terlambat dan nominal tidak cocok. | Simulator lulus lokal dan CI dev pada `eed16c7`. Webhook, query vendor, dan bukti BL-034 masih terbuka. |
| **TASK-018** | Bangun layar POS Kasir (`/pos`): pencarian `short_code`, filter meja, pengelompokan `Menunggu Bayar`, `Tagihan Terbuka`, `Perlu Diperiksa`, `Riwayat`, serta input pesanan *walk-in* `POST /pos/orders` (`BL-029`, `BL-038`). | P0 | `TASK-012`, `TASK-003` | Kasir menemukan order asal lewat kode atau meja, melihat item dan total, dan membedakan tagihan serupa dengan kode serta waktu pemesanan. Walk-in memakai katalog bersama dan penawaran yang dikonfirmasi (`AC-030`, `AC-039`, `AC-060`). | Feature test pencarian POS, scoping outlet, perubahan katalog dan retry walk-in. | Lulus lokal untuk pencarian dan pembuatan walk-in. Pembayaran dan tiket prabayar AC-030 mengikuti TASK-019. |
| **TASK-019** | Implementasikan mulai dan konfirmasi pembayaran POS terhadap satu percobaan, dengan laci aktual untuk tunai dan pelunasan idempoten (C-02/C-03). | P0 | `TASK-018`, `TASK-023`, `TASK-034` | Satu percobaan lintas terminal. Konfirmasi menghasilkan satu penerimaan, struk, dan paling banyak satu tiket (AC-031, AC-040, AC-055, AC-059). | Feature test sesi POS berbeda, race PostgreSQL, kembalian, laci dan penolakan tutup saat kas belum pasti. | Lulus lokal. Pemeriksaan POS dasar lulus pada TASK-020. Tampilan/cetak struk mengikuti TASK-022. |
| **TASK-020** | Sediakan pemeriksaan dasar Bayar di outlet pada M3. Cocokkan bukti, dana nihil atau hasil masih tidak pasti. M4 menambah kasus QRIS terminal melalui TASK-017, M5 mencairkan melalui TASK-031. | P0 | `TASK-019`, `TASK-021` | Penagihan berikutnya tertahan selama hasil belum pasti. Dana yang cocok dapat melunasi percobaan asal, dana nihil dapat melepas percobaan, dan dana pada pesanan terminal dirujuk ke persetujuan refund tanpa struk penjualan atau tiket. | Uji dana cocok tepat waktu, dana nihil sebelum dan sesudah tenggat, retry, dana terminal, dan rekonsiliasi laci. | Lulus lokal untuk pemeriksaan POS. Bukti pesan ulang, QRIS, serta pembayaran refund mengikuti TASK-015, TASK-017 dan TASK-031. |
| **TASK-021** | Scheduler expiry, perpanjangan dan pemulihan durasi. Serialisasikan dengan start dan perubahan periode (C-03). | P0 | `TASK-012`, `TASK-019` | Pesanan baru setelah periode memakai 15 menit. Tenggat yang sudah diperpanjang tetap berlaku. Order terminal tidak dibuka kembali. Percobaan yang belum pasti masuk pemeriksaan (AC-008, AC-010, AC-011, AC-055). | Uji waktu terkontrol, retry perpanjangan, dua koneksi PostgreSQL, dan tampilan tenggat tracker. | Lulus lokal untuk Bayar di outlet. Scheduler QRIS mengikuti integrasi M4. |
| **TASK-022** | Terbitkan satu struk otomatis saat lunas. Tampilkan struk digital di pelacak pelanggan dan riwayat POS, dengan cetak browser 58/80 mm dan cetak ulang di POS (`BL-035`, `OQ-P1-05`). | P0 | `TASK-019` | Struk memuat kode, meja, item, total, metode, dan waktu bayar. Pelanggan hanya melihat struk milik browser asal. Kasir atau manajer outlet dapat mencetak ulang struk yang sama. Permintaan cetak menambah `print_count` tanpa mengubah snapshot, pembayaran, tiket, atau saldo laci (`AC-036`). | Feature test PostgreSQL untuk snapshot, akses, validasi lebar dan cetak ulang. Verifikasi layout PDF di Chromium untuk kedua ukuran. | Lulus lokal dan CI dev `a4984e5`. Verifikasi printer fisik outlet masih terbuka sebelum pilot. |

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
| **TASK-023** | Bangun aksi pembuatan tiket utama dan pencatatan waktu masuk produksi. Integrasikan pemicu Bayar belakangan saat submit di M2. POS dan QRIS terintegrasi pada TASK-019 (M3) dan TASK-017 (M4). | P0 | `TASK-002`, `TASK-012` | Submit Bayar belakangan membuat satu tiket utama dan tagihan terbuka. Retry merujuk order dan tiket asal (AC-009). Penutupan AC-054 pada M4. | Feature test submit/retry di PostgreSQL serta constraint PRIMARY. Bukti pemicu prabayar mengikuti slice masing-masing. | Lulus lokal untuk pemicu M2 dan retry. |
| **TASK-024** | Bangun KDS FIFO, klaim atomik, status racikan/siap dan flag item bermasalah. Sediakan pengambilalihan tiket oleh staf berwenang saat akun pemegang tugas tidak bisa melanjutkan. | P0 | `TASK-003`, `TASK-023` | Klaim menghasilkan satu penanggung jawab. PROBLEM menahan READY. Pengganti meneruskan tiket dan progres yang sama. Audit mencatat staf asal dan pengganti (AC-042, AC-043, AC-068). | Race klaim pada PostgreSQL, serta uji takeover dan penolakan perangkat lama. | Lulus lokal untuk aksi barista, pengambilalihan oleh manajer dan tampilan masalah kasir. Perubahan tiket memicu pembaruan KDS dan POS. |
| **TASK-025** | Bangun layar dan aksi antar, klaim, handoff, return-ready, pindah meja dan pengambilalihan tugas ketika pengantar awal tidak dapat melanjutkan. TASK-030 menutup penarikan saat pembatalan (C-06). | P0 | `TASK-003`, `TASK-024` | Klaim tunggal, tujuan meja konsisten dan layar usang ditolak. Pengantar pengganti menggunakan tiket yang sama. Audit mencatat alih tugas (AC-026, AC-038, AC-062, AC-068). | Uji race klaim, handoff, alih tugas, revisi tujuan, dan status tagihan sesudah penyerahan. | Lulus lokal untuk alur tiket M2. Jalur pembatalan saat dibawa dan pembayaran POS tetap mengikuti task terkait. |
| **TASK-026** | Siapkan Reverb/Echo, otorisasi channel dan event after-commit lintas permukaan sesuai ADR-004. | P0 | `TASK-023` | Buktikan waktu tampil tiket pada KDS di M2 untuk Bayar belakangan. Lengkapi pengukuran setelah pemicu POS/QRIS tersedia dan verifikasi AC-066 pada M6. | Uji otorisasi channel dan ukur waktu tampil pertama di perangkat KDS dengan Reverb aktual. | Lulus lokal. Chromium dan Reverb dengan queue PostgreSQL menunjukkan 20/20 tiket ≤3 detik, p95 866 ms. Bukti perangkat dan jaringan outlet masih diperlukan untuk pilot. |
| **TASK-027** | Implementasi indikator koneksi terputus + waktu update terakhir, *fallback polling* otomatis saat WebSocket putus, dan *full state resync* (`router.reload()`) saat tersambung kembali (`BL-043`, `R-033`). | P0 | `TASK-026` | Saat koneksi putus lalu pulih, KDS/POS memuat ulang antrean aktif tanpa duplikasi tiket (`AC-044`). | Manual/automated simulation putus-sambung WebSocket & reload resync. | Lulus lokal pada KDS dan menu. Socket diputus dengan HTTP tetap tersedia. Setelah pulih, reload penuh tidak menggandakan tiket. POS pembayaran mengikuti M3. |
| **TASK-028** | Tambahkan notifikasi audio opsional di KDS dengan toggle mute dan penanda visual tiket baru (`BL-041`, `R-031`). | P2 | `TASK-024` | Saat audio dimatikan, penanda visual tiket baru dan lama tunggu tetap jelas (`AC-042`). | UI verification di browser tablet/desktop. | Bunyi nonaktif secara default dan tiket baru tetap muncul di Chromium melalui Reverb. Pemeriksaan keluaran suara di perangkat outlet masih terbuka. |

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
| **TASK-029** | Koreksi seharga sebelum racik dengan persetujuan pelanggan. Manajer menyetujui koreksi setelah racik atau jika harga berubah. Untuk pesanan lunas yang menjadi lebih murah, pertahankan pesanan dan refund selisih sesuai keputusan PO. Untuk kenaikan, refund penuh selesai sebelum checkout pengganti tertaut (C-01). | P0 | `TASK-004`, `TASK-024`, `TASK-031` | Pengganti memakai harga/ketersediaan terkini dan satu tautan asal setelah pelanggan mengonfirmasi. Koreksi lebih murah mempertahankan tiket dan pelunasan asal (AC-028, AC-056). | Feature test opsi seharga, selisih, refund tertunda, retry dan pengganti tunggal. | Lulus lokal dan CI dev pada `bd7c232`. |
| **TASK-030** | Tangani pembatalan penuh/sebagian dengan approval. Saat sedang diantar, tunggu konfirmasi penarikan atau penyerahan aktual dari pengantar aktif (C-06). | P0 | `TASK-004`, `TASK-025` | Tagihan Bayar Belakangan dihitung ulang dengan harga dan tarif asal. Penarikan sebagian menyisakan tiket siap untuk item aktif. Penyerahan lebih dahulu menutup jalur pembatalan prapenyerahan. Penagihan dan pencairan ditahan selama penarikan tertunda (AC-056, AC-057, AC-062). | Uji PostgreSQL pada pembatalan penuh/sebagian, harga historis, kedua urutan cancel vs deliver, penggantian pengantar dan revisi usang. | Lulus lokal dan CI dev pada `bd7c232`. Pembatalan pesanan lunas terintegrasi dengan TASK-031. |
| **TASK-031** | Cadangkan kuota refund saat approval, tahan pencairan hingga hasil penarikan, lalu mulai/konfirmasi pencairan dengan bukti dan identitas aksi. Tangani dana QRIS terminal (C-01/C-02/C-04/C-06). | P0 | `TASK-017`, `TASK-020`, `TASK-030`, `TASK-034` | Refund kumulatif tidak melebihi dana sumber. Hasil tunai belum pasti diperiksa sebelum pencairan ulang atau tutup laci (AC-029, AC-055, AC-057, AC-059). | Race PostgreSQL dua approval, close vs disburse, dan uji refund QRIS. | Lulus lokal dan CI dev pada `bd7c232` untuk tunai, nontunai berbukti dan QRIS simulator. Integrasi vendor tetap mengikuti BL-034. |
| **TASK-032** | Ajukan dan setujui penutupan tagihan Bayar belakangan tidak tertagih di bawah lock order yang sama dengan pelunasan (C-02). | P0 | `TASK-004`, `TASK-019` | Jika sudah lunas, persetujuan kerugian ditolak. Jika write-off menang, penagihan ditolak. Rugi dicatat sekali tanpa penerimaan (AC-014). | Race pelunasan vs write-off. | Lulus lokal dan CI dev pada `bd7c232`. |
| **TASK-033** | Implementasi pengajuan & **Remote Approval** Racik Ulang (`REMAKE`) setelah `DELIVERED` yang menerbitkan tepat satu tiket `REMAKE` tertaut `parent_ticket_id` tanpa mengubah tagihan (`BL-053`, `R-050`). | P0 | `TASK-004`, `TASK-025` | Sebagian item (mis. 1 dari 2 minuman) dibuat ulang dan diantar ulang; pengiriman ulang approval merujuk tiket yang sama (`AC-067`). | Feature test `REMAKE` partial items & idempotensi approval. | Lulus lokal dan CI dev pada `bd7c232`. |

---

### EPIC-07: Manajemen Shift Laci Kasir & Laporan Evaluasi Pilot
- **Feature 7.1 — Buka/Tutup Shift, Mutasi Kas & Serah Terima**
  - *User Story (`US-019`, `US-021`, `FR-030`, `FR-039`):* Sebagai kasir & manajer, saya ingin mencatat saldo awal, kas masuk/keluar, hitung fisik, selisih, dan serah terima tagihan terbuka/tertunda.
- **Feature 7.2 — Laporan Shift & Metrik Evaluasi Pilot (`R-035`, `R-049`)**
  - *User Story (`US-022`, `FR-044`, `R-005`):* Sebagai manajer, saya ingin menelusuri rekap keuangan shift ke transaksi sumber dan mengevaluasi durasi antrean/produksi.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-034** | Buka/tutup shift, mutasi laci, hitung fisik, penyesuaian dan serah terima. Gunakan lock shift untuk kas dan tahan tutup bila hasil perpindahan dana tidak pasti (C-02). | P0 | `TASK-003` | Satu shift aktif per laci. Mutasi idempoten, alasan selisih wajib, snapshot penutupan tetap utuh, dan tagihan atau pencairan tertunda dapat diserahterimakan (AC-032, AC-041, AC-059). | Feature test saldo dan serah terima, serta race dua koneksi PostgreSQL dengan fixture penerimaan/pencairan. | Lulus lokal untuk laci, rekonsiliasi, penyesuaian dan penguncian. Bukti pembayaran dan refund tunai melalui endpoint mengikuti TASK-019 dan TASK-031. |
| **TASK-035** | Bangun laporan shift dan audit log dengan penelusuran ke transaksi sumber. Siapkan laporan ini sebagai bahan rekonsiliasi wajib TASK-039. | P1 | `TASK-031`, `TASK-032`, `TASK-034` | Ringkasan penerimaan per metode, refund selesai, mutasi kas, kerugian dan tagihan terbuka cocok dengan transaksi sumber (AC-046, AC-047). | Feature test agregasi dan penelusuran transaksi; verifikasi ulang saat uji satu shift. | Lulus lokal dan CI dev pada `bd7c232`. Rekonsiliasi shift aktual mengikuti TASK-039. |
| **TASK-036** | Bangun halaman Metrik Evaluasi Pilot (`/manager/reports/pilot-metrics`): jumlah order per jalur, persentase tiket tampil $\le 3$ detik (`AC-066`), durasi masuk $\to$ siap & siap $\to$ diantar, serta input observasi antrean fisik sebelum/selama pilot (`BL-018`, `BL-045`). | P1 | `TASK-025`, `TASK-026` | Menampilkan persentase tiket $\le 3$s, jumlah tiket tanpa bukti tampil atau tampil ganda, serta perbandingan median antrean (`AC-019`, `AC-066`). | Feature test pembaruan idempoten, durasi tampil dan median antrean. | Lulus lokal dan CI dev pada `bd7c232`. Baseline antrean dan bukti SLA perangkat outlet masih terbuka. |

---

### EPIC-08: Aksesibilitas, Pemulihan Data & Uji Operasional 1 Shift
- **Feature 8.1 — Aksesibilitas HP & Keyboard-First POS (`R-053`)**
  - *User Story (`US-027`, `FR-068`):* Sebagai pengguna HP atau kasir, saya ingin tetap bisa membaca status dengan teks jelas, pembesaran huruf, dan mengoperasikan POS dengan keyboard.
- **Feature 8.2 — Kesiapan Operasional & Latihan Pemulihan (`R-052`, `R-036`)**
  - *User Story (`US-026`, `US-022`, `FR-045`, `FR-067`):* Sebagai pengelola outlet, saya ingin memverifikasi pemulihan backup dan kelulusan uji simulasi 1 shift penuh sebelum pilot dibuka.

| Unique ID | Description | Priority | Dependencies | Acceptance Criteria | Testing Requirements | Status |
| --- | --- | :---: | --- | --- | --- | --- |
| **TASK-037** | Audit & sempurnakan aksesibilitas: label teks eksplisit untuk semua badge status di HP/POS/KDS, dukungan *text scaling* mobile tanpa terpotong, serta navigasi keyboard lengkap (`Tab`/`Enter`/shortcut) untuk cari kode & konfirmasi di POS (`BL-056`, `R-053`). | P1 | `TASK-013`, `TASK-018` | Pelanggan membedakan status bayar vs produksi tanpa bergantung warna; kasir menyelesaikan pencarian kode hingga konfirmasi memakai keyboard saja (`AC-070`). | Uji Chromium dengan emulasi HP pada zoom 200% dan teks 200%, serta POS hanya dengan keyboard. | Lulus lokal untuk skenario AC-070. Pemeriksaan perangkat outlet mengikuti uji shift. |
| **TASK-038** | Buat skrip/runbook backup otomatis PostgreSQL harian + PITR dan jalankan **Latihan Pemulihan Data** di lingkungan *staging* terpisah sebelum pembukaan pilot (`BL-055`, `R-052`). | P0 | `TASK-002`, `TASK-034` | Hasil restore di staging cocok dengan tagihan terbuka, kasus `NEEDS_REVIEW`, dan tiket aktif pembanding; RTO & selisih terdokumentasi (`AC-069`). | Operational restore drill di staging + verifikasi rekonsiliasi tertulis. | Lulus drill staging lokal. Bukti off-site, RPO dan rekonsiliasi outlet untuk kelulusan pilot masih terbuka. |
| **TASK-039** | Jalankan shift penuh dari buka sampai tutup. Uji tiga jalur bayar, pengecualian, pergantian staf dan SLA. Cocokkan laporan TASK-035 dengan transaksi uji. | P0 | `TASK-001`–`TASK-038`, termasuk laporan TASK-035, aksesibilitas TASK-037 dan restore TASK-038 | AC-047, AC-066, AC-068, AC-069 dan AC-070 terbukti. Sedikitnya 95% tiket tampil dalam ≤3 detik pada koneksi normal, tanpa tiket hilang atau ganda dalam sampel. Laporan dan transaksi sumber cocok. | Uji shift, rekonsiliasi, bukti browser/perangkat dan sign-off PO. | Simulasi shift lokal lulus. Pengujian outlet, BL-034, bukti off-site dan sign-off PO masih terbuka. |

---

### Bukti implementasi slice pertama M1

- **PostgreSQL 18.7 dan PHP 8.6.0.** Enam migrasi berhasil dari database kosong. Tiga migrasi inti berhasil di-rollback dan diterapkan ulang. Dua seed demo menghasilkan satu outlet, satu versi harga, satu produk dan satu pengguna demo.
- **Tes lokal.** 20 tes dan 59 assertion lulus. Guard menolak SQLite dan nama database non-uji. Dua koneksi PostgreSQL membuktikan percobaan pembayaran terkonfirmasi kedua menunggu transaksi pertama dan ditolak setelah transaksi pertama commit. Pint dan Larastan selesai tanpa temuan yang tersisa.
- **Batas bukti slice.** Hasil GitHub Actions tercatat pada gerbang TASK-001 di bawah. Middleware M1 memvalidasi key. Pencatatan dan replay efek tiap mutasi mengikuti task pemilik aksi.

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

### Bukti slice sesi tamu M2

- **TASK-010.** Tes mencakup pemindaian QR, penggunaan kembali kunjungan pada browser yang sama, isolasi antar-browser, kedaluwarsa idle, rotasi QR, pembatasan aksi staf per outlet, audit pengosongan meja, dan kepemilikan pesanan lama setelah pindai ulang. TTL idle awal 60 menit dapat diatur. Verifikasi lewat checkout, pelacakan pelanggan, dan pelunasan menunggu integrasi alur tersebut.
- **Verifikasi lokal.** Pest lulus di PostgreSQL 18.7 dengan 32 tes dan 218 assertion. Pint, PHPStan dengan batas memori lokal 512 MB, pemeriksaan frontend, tipe Vue, dan build frontend lulus.

### Bukti slice menu pelanggan M2

- **TASK-011.** Menu menampilkan nomor meja, kategori, pencarian, harga, status jeda, dan pilihan wajib atau opsional. Keranjang disimpan per kunjungan, memisahkan varian dan catatan, serta menandai item yang perlu diperiksa ulang saat menerima katalog terbaru. Subtotal keranjang adalah perkiraan sebelum checkout.
- **Verifikasi lokal.** PostgreSQL 18.7 dan Pest lulus dengan 34 tes dan 312 assertion. Uji Chromium pada viewport HP membuktikan validasi pilihan wajib, opsi habis tidak bisa dipilih, dua varian terpisah, perubahan keranjang saat offline, pemulihan setelah reload, dan isolasi antar-kunjungan. Pemeriksaan frontend, tipe Vue, build, Pint, dan PHPStan lulus.

### Bukti slice checkout, tracker, KDS dan antar M2

- **TASK-012/013/023.** Checkout memperbarui penawaran jika harga berubah, menolak opsi habis, dan mengulang respons saat kiriman identik diulang. Ketiga jalur diuji sampai pembuatan pesanan. Bayar belakangan membuka tagihan dan tiket utama secara atomik. Tracker memisahkan pembayaran, produksi dan pengantaran serta membatasi riwayat pada kunjungan pemilik.
- **TASK-024/025/028.** Dua koneksi PostgreSQL membuktikan bahwa klaim barista dan pengantar kedua menunggu lock dan kemudian ditolak bila revisi sudah berubah. Tiket bermasalah terlihat oleh kasir dan belum dapat menjadi Siap. Penyerahan mempertahankan tagihan Bayar belakangan tetap terbuka. Tombol bunyi KDS dimulai dalam kondisi nonaktif. Hasil latensi, push/fallback dan verifikasi perangkat pilot masih mengikuti TASK-026/027/009 dan uji perangkat.
- **Verifikasi lokal.** Setelah migrasi PostgreSQL 18.7, 46 tes dan 516 assertion lulus. Chromium membuktikan alur QR → penawaran harga → tiket Bayar belakangan → klaim barista → Siap → penyerahan → tracker tetap Belum bayar. Simulasi persaingan klaim memakai dua koneksi PostgreSQL independen. Penawaran berlaku lima menit. Manajer dapat memilih dasar pajak subtotal atau subtotal ditambah biaya layanan, dengan subtotal sebagai nilai awal.

### Bukti real-time M2

- **Push dan isolasi.** Laravel Reverb 1.15.0, Echo 2.6.5, dan Pusher JS 8.6.0. Uji PostgreSQL membuktikan event diantrekan sesudah commit dan dibuang saat rollback. Channel staf menolak outlet, peran, atau versi sesi yang salah. Tracker menerima pembaruan produksi lewat channel browser pemilik.
- **Latensi Bayar belakangan.** Uji Chromium lokal dengan HTTP, Reverb dan queue PostgreSQL mengukur dari awal `POST /orders` sampai tiket pertama muncul di KDS. Setiap sampel diverifikasi menerima frame WebSocket. Hasil 20/20 dalam 3 detik, p50 822 ms, p95 866 ms, dan maksimum 875 ms. Pengukuran ini menggunakan loopback dan profil tampilan HP/tablet. Verifikasi jaringan dan perangkat outlet serta tiga jalur pembayaran tetap mengikuti pengujian pilot.
- **Putus-sambung.** Browser menutup WebSocket sambil mempertahankan HTTP. Polling memperlihatkan order di KDS tanpa frame push dan merekamnya satu kali. Saat tersambung, browser mengirim reload Inertia penuh. Menu menerima perubahan jeda melalui push dan polling serta perubahan opsi tanpa memuat ulang halaman secara manual.
- **Gerbang lokal M2.** `composer ci:check` lulus dengan PostgreSQL 18.7, 50 tes, dan 544 assertion. Pint, PHPStan, lint dan pemeriksaan tipe frontend lulus. Build Vite juga lulus pada pemeriksaan terpisah.
- **Risiko kesiapan pilot.** `composer audit --locked` menemukan 36 advisori pada sembilan paket PHP yang versi dan namanya sudah ada di lockfile sebelum perubahan M2. Penambahan Reverb tidak menambah paket terdampak dalam hasil audit ini. Triase dan pembaruan paket terdampak perlu dijadwalkan sebelum deployment pilot. Audit npm produksi tidak menemukan advisori pada pemeriksaan ini.

### Bukti slice pertama M3

- **TASK-034.** Dengan saldo awal Rp100.000, penjualan tunai bersih Rp200.000 dan refund selesai Rp20.000, saldo buku Rp280.000. Hitung fisik Rp275.000 menghasilkan selisih kurang Rp5.000 dan meminta alasan. Fixture PostgreSQL juga mencakup mutasi idempoten, tagihan dan refund dalam serah terima, penyesuaian manajer, serta isolasi outlet. Dua koneksi database membuktikan penutupan menunggu lock laci, kemudian ditolak ketika penerimaan atau pencairan yang bersaing masih belum pasti. Pembayaran dan pencairan melalui endpoint mengikuti TASK-019 dan TASK-031.
- **TASK-018.** POS mencari pesanan asal lewat kode atau meja dan memisahkan antrean dari riwayat. Walk-in memilih meja dan modifier dari katalog yang sama dengan menu QR. Kasir mengonfirmasi harga sebelum membuat pesanan. Retry identik mengembalikan order asal. Walk-in tersimpan sebagai pesanan prabayar Bayar di outlet berstatus belum bayar; penerimaan dana dan tiket mengikuti TASK-019.
- **Verifikasi lokal.** `composer ci:check` lulus di PostgreSQL 18.7 dengan 56 tes dan 658 assertion. Migrasi dari database kosong dan build frontend lulus. Chromium menguji buka laci, kas masuk, opsi wajib walk-in, pencarian kode, tutup dengan selisih, serta penyesuaian setelah tutup.

### Bukti pembayaran POS M3

- **TASK-019.** Percobaan pembayaran mengikat sesi kasir dan laci aktual untuk tunai. Dua koneksi PostgreSQL yang bersaing menunggu lock order dan membaca hasil yang sama setelah commit. Konfirmasi menghasilkan tepat satu penerimaan, struk, dan tiket untuk pesanan prabayar. Bayar belakangan melunasi tagihan tanpa menggandakan tiket.
- **Tenggat dan laci.** Tes membuktikan percobaan baru ditolak tepat pada tenggat, percobaan yang dimulai sebelum tenggat dapat dikonfirmasi oleh sesi asal setelah tenggat, dan percobaan belum pasti ditahan saat diperiksa dari terminal lain. Dalam Chromium, tagihan Rp38.000 dengan uang Rp50.000 menghasilkan kembalian Rp12.000. Dua terminal melihat struk yang sama dan satu tiket di KDS. Laci bersaldo awal Rp100.000 ditahan saat penerimaan berlangsung dan ditutup dengan saldo buku Rp138.000 setelah pelunasan.
- **Verifikasi lokal.** `composer ci:check` lulus dengan PostgreSQL 18.7, 63 tes dan 761 assertion. Build Vite serta migrasi dari database kosong lulus. Rekonsiliasi setelah percobaan sudah masuk `NEEDS_REVIEW`, scheduler kedaluwarsa, dan cetak struk masih mengikuti task M3 terkait.

### Bukti kedaluwarsa dan pemeriksaan POS M3

- **TASK-021.** Uji waktu terkontrol mereplikasi kode 12.00, tenggat awal 12.15, perpanjangan ke 12.30, serta durasi default yang kembali tepat 12.25 untuk pesanan baru. Dua koneksi PostgreSQL membuktikan scheduler menunggu lock order dan membaca ulang tenggat setelah perpanjangan commit. Pesanan terminal tidak dibuka kembali dan pesanan Bayar belakangan serta QRIS dikecualikan dari scheduler ini.
- **TASK-020.** Tes memverifikasi bukti dana cocok tepat waktu, pelepasan saat dana nihil, idempotensi keputusan, dan rujukan refund tanpa membuka pesanan terminal. Penerimaan tunai terverifikasi untuk rekonsiliasi menambah saldo laci yang dihitung tanpa menambah omzet. Ketika hasil masih belum pasti, penutupan laci tetap tertahan. Persetujuan dan pencairan refund memakai alur berikutnya.
- **Verifikasi lokal.** `composer ci:check` lulus dengan PostgreSQL 18.7, 69 tes, dan 842 assertion. Build frontend lulus. Chromium membuktikan pelanggan dapat memilih Bayar di outlet, melihat tenggat baru setelah perubahan di POS, melihat pesan pemeriksaan, lalu kembali ke Belum bayar ketika kasir memverifikasi dana nihil.

### Bukti pembatalan dan pesan ulang M3

- **TASK-014.** Browser pemilik dapat membatalkan pesanan Bayar di outlet yang masih terbuka dan belum dibayar. Pesanan asal ditutup. Pilihan dan catatan disalin ke keranjang pemulihan yang terpisah dari keranjang biasa. Konfirmasi koreksi menghasilkan pesanan baru tertaut. Uji dua koneksi PostgreSQL membuktikan pembatalan ditolak saat aksi mulai pembayaran memperoleh lock lebih dahulu.
- **TASK-015.** Kasir dan pelanggan meninjau ulang item, ketersediaan, harga dan meja sebelum mengonfirmasi pesanan kedaluwarsa. Pelanggan perlu kunjungan aktif pada meja asal untuk membuat pesanan pengganti. Dua koneksi PostgreSQL membuktikan kiriman kasir dan pelanggan dengan kunci berbeda menghasilkan satu pengganti yang sama. Pesanan asal tetap kedaluwarsa. Satu tiket muncul setelah pembayaran pengganti dikonfirmasi.
- **Verifikasi lokal.** `composer ci:check` lulus di PostgreSQL 18.7 dengan 77 tes dan 933 assertion. Migrasi dari database kosong dan build Vite lulus. Chromium membuktikan pembatalan, pemulihan dan edit keranjang, kedaluwarsa, pesan ulang melalui POS, dan pelacakan pengganti yang sama di HP pelanggan.

### Bukti struk dan gerbang lokal M3

- **TASK-022 dan AC-036.** Browser pelanggan membuka struk dari pelacak setelah lunas. Kasir membuka transaksi lama dari POS. Tes membuktikan snapshot tetap sama setelah perubahan nama outlet, nomor meja dan harga katalog. Browser pelanggan lain, staf outlet lain, dan peran barista ditolak. Cetak dan cetak ulang menghasilkan penghitung 1 lalu 2 pada struk yang sama, tanpa pembayaran, tiket, atau mutasi kas baru.
- **Alur M3.** Chromium dengan PostgreSQL memproses Bayar di outlet dari QR meja, pelunasan Bayar belakangan, dan walk-in POS. Masing-masing menghasilkan satu pembayaran, satu struk, dan satu tiket. Saldo awal Rp100.000 dengan tiga pelunasan tunai Rp35.000 menghasilkan saldo aktual dan saldo buku Rp205.000 tanpa selisih. AC-055 untuk POS dibuktikan oleh tes pembayaran dan pemeriksaan M3, termasuk penerimaan yang dimulai sebelum tenggat dan dikonfirmasi setelah tenggat, serta hasil yang perlu diperiksa dari terminal lain.
- **Bukti cetak.** Chromium menghasilkan masing-masing satu halaman PDF berukuran 58 dan 80 mm untuk struk sampel, dengan kontrol UI tersembunyi. `print_count` menghitung permintaan cetak dari aplikasi, termasuk saat operator membatalkan dialog atau kertas gagal keluar. Driver printer outlet dan hasil fisik masih perlu verifikasi sebelum pilot.
- **Gerbang M3.** Seluruh delapan task M3 lulus lokal. Migrasi dari database kosong, build Vite, dan `composer ci:check` lulus di PostgreSQL 18.7 dengan 79 tes dan 1.048 assertion. GitHub Actions pada commit `a4984e56ccd00aabc0b107691f2f2e231648c5a4` di `dev` juga meluluskan setup aplikasi, migrasi PostgreSQL 18 dari database kosong, dan `composer ci:check`. [Run GitHub Actions](https://github.com/RevaldiDwiOctavian/kopi-hub-laravel/actions/runs/51825214318)

### Bukti simulasi Laravel TASK-016

- PostgreSQL 18.7 membuktikan satu referensi merchant untuk permintaan ulang dan dua koneksi yang bersaing, pemulihan setelah inisialisasi terputus, penolakan pada tenggat, serta isolasi browser pemilik pesanan. Status dibayar pada simulator tidak membuat pelunasan, struk, atau tiket produksi.
- `composer ci:check` lulus lokal dengan 83 tes dan 1.108 asersi. BL-034 dan validasi transaksi vendor tetap terbuka. [Kontrak simulator](../technical/api-contract.md#35-simulasi-qris-lokal-task-016-dan-task-017)

### Bukti pelunasan simulasi TASK-017

- PostgreSQL 18.7 membuktikan replay, pemeriksaan ulang, dan dua koneksi yang bersaing menghasilkan satu pelunasan, satu struk dan satu tiket utama. Rincian pesanan tampil pada struk pelanggan dan layar KDS. Konflik penulisan struk membatalkan pelunasan dan mempertahankan event untuk diproses ulang.
- Bukti tepat waktu dapat melunasi order OPEN walau diproses setelah tenggat. Pesanan kedaluwarsa atau dibatalkan, dana pada tenggat, nominal tidak cocok, dan penerimaan kedua tercatat untuk pemeriksaan tanpa menambah struk atau tiket.
- `composer ci:check` lulus lokal dengan 91 tes dan 1.259 asersi. Bukti ini mencakup simulator Laravel. Integrasi webhook/query vendor dan uji satu HP masih terbuka.
- GitHub Actions pada commit `eed16c706ff06b3d12124e5bc0300a267807c80f` di `dev` lulus build aplikasi, migrasi PostgreSQL 18 dari database kosong dan `composer ci:check`. Hasil ini memverifikasi versi simulator. BL-034 tetap terbuka. [Run GitHub Actions](https://github.com/RevaldiDwiOctavian/kopi-hub-laravel/actions/runs/52316009099)

### Bukti pembatalan Bayar Belakangan TASK-030

- Kasir mengajukan pembatalan penuh atau jumlah per item di POS. Persetujuan manajer diterapkan sekali. Uji tagihan Rp60.000 yang dikurangi satu item Rp25.000 menghasilkan Rp35.000, dan uji terpisah mempertahankan tarif serta pembulatan dari pesanan asal. Pembatalan penuh menutup tagihan dan tiket tanpa penerimaan atau refund.
- Tiket yang sedang dibawa menahan penagihan hingga pengantar aktif merekam hasil dengan ID persetujuan dan revisi terbaru. Uji dua koneksi PostgreSQL membuktikan kedua urutan penarikan dan penyerahan. Penarikan sebagian mengembalikan sisa item ke Siap diantar. Penyerahan lebih dulu mempertahankan tagihan. Manajer dapat mengalihkan pengantar dan perangkat pengantar lama ditolak.
- Build Vite dan `composer ci:check` lulus lokal pada PostgreSQL 18.7 dengan 102 tes dan 1.412 asersi. Slice ini mencakup Bayar Belakangan yang belum lunas. Integrasi pesanan lunas dicatat di bukti regresi M5.

### Bukti regresi M5

- **TASK-029 sampai TASK-031.** Koreksi seharga memperbarui satu tiket. Koreksi pesanan lunas yang lebih murah mempertahankan pesanan dan mencadangkan selisih harga untuk refund sesuai keputusan PO. Koreksi yang lebih mahal baru membuka pengganti setelah refund penuh selesai. Pembatalan pesanan lunas selama pengantaran mencadangkan kuota sebelum hasil penarikan, lalu membuka pencairan atau melepaskan kuota sesuai konfirmasi pengantar.
- **Pencairan.** Dua koneksi PostgreSQL membuktikan kuota dua persetujuan tidak melampaui dana asal dan tutup laci tidak dapat mendahului pencairan yang sudah dimulai. Pencairan lintas shift memakai laci yang benar-benar mengeluarkan uang. Refund nontunai memakai bukti aktual. Dana QRIS terminal diuji melalui simulator.
- **TASK-032 dan TASK-033.** Uji dua koneksi memeriksa kedua urutan pelunasan dan kerugian. Racik ulang sebagian setelah penyerahan menerbitkan tepat satu tiket dan mengantar ulang tanpa mengubah tagihan asal.
- **TASK-035 dan TASK-036.** Rekap shift menautkan penerimaan, refund, mutasi kas, kerugian, tagihan terbuka, dan dana rekonsiliasi ke sumbernya. Pengujian metrik membuktikan satu waktu tampil awal per tiket dan median antrean per kelompok pembanding. Bukti SLA perangkat outlet dan rekonsiliasi shift aktual menunggu pengujian pilot.
- **Gerbang M5.** Build Vite dan `composer ci:check` lulus pada PostgreSQL 18.7 dengan 119 tes dan 1.615 asersi. Migrasi pengamatan KDS dan antrean dijalankan pada database pengujian. Validasi vendor BL-034 dan sampel antrean outlet tetap terbuka. GitHub Actions untuk commit `bd7c232e362510b87c930c92bc48e7435cda4a36` di `dev` meluluskan build, migrasi PostgreSQL 18 dari database kosong, dan `composer ci:check`. [Run GitHub Actions](https://github.com/RevaldiDwiOctavian/kopi-hub-laravel/actions/runs/52325326965)

### Bukti aksesibilitas TASK-037

- **HP.** Chromium dengan viewport 360 piksel menyelesaikan Bayar di Outlet dan Bayar Belakangan dengan zoom visual 200%. Pengujian terpisah dengan teks 200% menemukan lebar halaman hingga 415 piksel sebelum perbaikan. Sesudah perbaikan, menu, dialog opsi, ringkasan Rp35.000, dan pelacak tetap selebar 360 piksel. Pelacak menampilkan **Sudah dibayar** dan **Siap diantar** sebagai status terpisah.
- **POS.** `Tab`, tombol panah, dan `Enter` dipakai dari pencarian kode melalui pemilihan pesanan, pemeriksaan total, pengisian bukti debit atau nominal tunai, hingga konfirmasi. Fokus berpindah ke hasil pencarian, judul pesanan, field pembayaran, dan hasil lunas. Hasil kosong diumumkan lewat judul. Nominal kosong mengembalikan fokus ke isian. Pengujian tunai Rp50.000 untuk tagihan Rp35.000 menghasilkan kembalian Rp15.000.
- **Regresi.** Build Vite dan `composer ci:check` lulus pada PostgreSQL 18.7 dengan 119 tes dan 1.615 asersi.
- **Batas bukti.** Pengujian memakai emulasi Chromium dan data PostgreSQL terisolasi. Pemeriksaan HP fisik outlet tetap bagian uji shift. BL-034 tetap terbuka.

### Bukti pemulihan TASK-038

- Cadangan harian terenkripsi dan PITR lulus pada klaster staging PostgreSQL 18.7 yang terpisah dari sumber. Durasi pemulihan sampai rekonsiliasi selesai 0,74 detik untuk cadangan logis dan 3,72 detik untuk PITR. Kedua jalur cocok per record dengan 2 tagihan terbuka, 2 kasus `NEEDS_REVIEW`, dan 3 tiket aktif. PITR berhenti sebelum perubahan yang disengaja setelah titik pemulihan.
- Bukti AC-069 untuk pilot masih terbuka sampai tersedia hasil restore off-site, bukti RPO dan rekonsiliasi terhadap sumber outlet. BL-034 tetap terbuka. [Runbook dan bukti drill](../technical/postgresql-recovery.md#bukti-drill-task-038)

### Bukti simulasi shift TASK-039

Pada 29 Desember 2026, shift sintetis dijalankan dari buka sampai tutup pada PostgreSQL 18.7. Aksi pelanggan dan staf memakai sesi HTTP terpisah melalui endpoint aplikasi. Tiket diukur pada Chromium KDS dengan Reverb dan worker PostgreSQL. Koneksi normal dalam pengujian adalah loopback satu mesin. QRIS memakai simulator Laravel.

| Pemeriksaan | Hasil lokal |
| --- | --- |
| Tiga jalur pembayaran dan SLA (AC-047, AC-066) | 7 Bayar Belakangan, 7 Bayar di Outlet, dan 7 QRIS simulator. Semua 21 tiket tercatat tampil dalam 424–724 ms sejak `queued_at`. Nol tiket hilang atau ganda. Tiket prabayar menunggu pelunasan. Pelunasan Bayar Belakangan dan replay QRIS mempertahankan tiket asal. |
| Gangguan koneksi (AC-047) | Selama browser offline, satu tiket baru belum terlihat. Setelah koneksi kembali dengan Reverb tetap diblokir, tiket muncul sekali melalui HTTP. Durasi sejak pemicu 1,719 detik termasuk waktu offline. Sampel ini dipisahkan dari SLA koneksi normal. |
| Meja, pengantaran dan pergantian staf (AC-047, AC-068) | Dua sesi pelanggan memesan di meja 07 dan akses silang ditolak. Kasir pertama membuka laci dan kasir kedua menutupnya. Sesi kasir pertama ditolak setelah dicabut. Alih tugas barista dan pengantar mempertahankan tiket dan menolak perubahan dari staf sebelumnya. Tiga tiket utama dan satu tiket racik ulang diserahkan. Sembilan belas tiket lainnya dibuat sebagai sampel waktu tampil dan masih antre saat laci ditutup. |
| Koreksi, refund dan kerugian (AC-047) | Koreksi catatan mempertahankan tiket. Racik ulang satu dari dua unit memakai satu tiket pengganti dan mempertahankan tagihan asal. Satu refund EDC Rp10.000 selesai dengan bukti. Manajer menyetujui kerugian Rp35.000 untuk tagihan yang sudah diserahkan. |
| Laporan TASK-035 (AC-046, AC-047) | 17 struk senilai Rp630.000 cocok dengan ID pembayaran, ID pesanan, metode dan nominal sumber. Tunai Rp210.000, EDC Rp175.000 dan QRIS simulator Rp245.000. Refund Rp10.000, kas keluar Rp5.000, kerugian Rp35.000 dan empat tagihan terbuka Rp140.000 cocok dengan PostgreSQL. Kas harapan dan hitungan penutupan masing-masing Rp305.000, selisih Rp0. |
| Pengamatan antrean (AC-066) | Tiga observasi sintetis per periode menghasilkan median baseline 45 detik dan median simulasi 25 detik. Ini menguji perhitungan laporan. Baseline dan target bisnis outlet masih terbuka. |
| Aksesibilitas dan pemulihan (AC-070, AC-069) | Gunakan bukti HP/POS lokal dari TASK-037 dan restore dari TASK-038. Uji perangkat outlet dan bukti restore off-site masih terbuka. |

Saat tujuh akun staf login berturut-turut dari IP uji yang sama, akun ketujuh menerima HTTP 429. Login petugas pengganti berhasil pada jendela berikutnya. Catat perilaku ini saat uji pergantian staf pada jaringan outlet.

Build aplikasi dan `composer ci:check` lulus pada PostgreSQL 18.7 dengan 119 tes dan 1.615 asersi.

### Bukti GitHub Actions M6

GitHub Actions untuk commit `f022945a9fa641a39848b59385ac2320407f2a42` di `dev` lulus. Job `ci` menyelesaikan build aplikasi, verifikasi dan migrasi PostgreSQL 18 dari database kosong, serta `composer ci:check`. Bukti CI melengkapi bukti lokal TASK-037–039. [Run GitHub Actions](https://github.com/RevaldiDwiOctavian/kopi-hub-laravel/actions/runs/52492636477)

M6 menunggu uji shift dengan staf, perangkat dan jaringan outlet, baseline antrean fisik, BL-034, bukti AC-069 pada infrastruktur target, dan keputusan go/no-go Product Owner.

## B. PEMISAHAN TEGAS: POST-MVP vs FUTURE SCALE-UP

### 1. Post-MVP (Pengembangan 1 Outlet Pasca-Pilot Tervalidasi)
- **POST-01 — Sistem Inventory & HPP Bahan 1 Outlet (`BL-017`, `BL-057`–`BL-094`):** Satuan dasar & konversi kemasan, resep berversi, alokasi cadangan porsi terakhir, mutasi/opname berjalan, penerimaan parsial & PO, lot/FEFO & masa buka wadah, karantina & silsilah batch olahan, perpindahan lokasi internal, HPP bahan & penyesuaian faktur, serta *shadow-mode rollout* (prasyarat: selesaikan `R-092`–`R-095`).
- **POST-02 — Kanal Pembayaran & Penyerahan Tambahan 1 Outlet:** Transfer Bank Virtual Account (`BL-005`) dan opsi Ambil di Bar per pesanan (`BL-015`).
- **POST-03 — Ekstensi POS & Hardware:** Pesanan Takeaway (`BL-048`), Penggabungan & Pembagian Tagihan / *Open Bill* lintas ronde (`BL-050`, `BL-051`), serta integrasi langsung printer thermal ESC/POS.

### 2. Future Scale-up (Ekspansi Jaringan & Skalabilitas Lanjutan)
- **SCALE-01 — Operasional Multi-Outlet & Multi-Node Infrastructure (`BL-052`, `ADR-003`):** Manajemen lintas cabang, laporan konsolidasi Owner, transfer stok antar-outlet, serta aktivasi **Redis** untuk horizontal scaling Reverb & cache/queue multi-server.
- **SCALE-02 — Mode Transaksi Offline Penuh & Sinkronisasi Konflik (`BL-047`):** Kemampuan transaksi POS lokal saat internet mati total dan rekonsiliasi konflik saat online kembali.
- **SCALE-03 — Pesan Antar Eksternal & Pertumbuhan Pelanggan (`BL-049`):** Delivery di luar outlet serta program loyalitas/poin & promo bertingkat.
