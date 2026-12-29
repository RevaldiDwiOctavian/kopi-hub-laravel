# KopiHub — Implementation Roadmap (Phase 4)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Cakupan:** Pilot 1 Coffee Shop (Dine-In Only) — 6 Milestone *Vertical Slice* (`39 / 39` MVP Tasks)
- **Backlog Acuan:** [MVP Backlog Refinement](mvp-backlog.md)

```mermaid
flowchart LR
    m1["M1: Fondasi, RBAC & Katalog"] --> m2["M2: QR Order, KDS & Delivery"]
    m1 --> m3["M3: POS, Shift & Bayar di Outlet"]
    m2 --> m3
    bl034["Track Paralel: Uji 1 HP QRIS (BL-034)"] --> m4["M4: QRIS Mandiri & Review"]
    m2 --> m4
    m3 --> m4
    m3 --> m5["M5: Pengecualian, Approval & Laporan"]
    m4 --> m5
    m5 --> m6["M6: Aksesibilitas, Restore Drill & Uji 1 Shift"]
```

---

## Milestone 1 (M1) — Fondasi Platform, RBAC, Master Data & Katalog Manual

- **Objective:** Menyiapkan fondasi database PostgreSQL, autentikasi & RBAC staf, kerangka *Remote Approval* & audit log, master data outlet/meja/QR, serta katalog menu dengan kontrol ketersediaan manual (`D-018`).
- **Scope:** Setup PostgreSQL & middleware inti, migrasi seluruh tabel MVP + *partial unique indexes*, akun staf individual & pencabutan sesi, pengaturan tarif/pembulatan & limit `Bayar belakangan`, kontrol jeda layanan, CRUD katalog/modifier, dan toggle `Tersedia`/`Habis` manual. *(Track paralel non-coding: memulai uji kelayakan calon penyedia QRIS pada 1 HP sesuai `BL-034`.)*
- **Tasks:** `TASK-001`, `TASK-002`, `TASK-003`, `TASK-004`, `TASK-005`, `TASK-006`, `TASK-007`, `TASK-008` *(8 task `P0`)*.
- **Dependencies:** — (fondasi awal proyek).
- **Expected Result:** Manajer dapat login, mengatur tarif pajak/pembulatan, membuat meja beserta QR unik, membuat akun Kasir/Barista/Pengantar, mengelola menu + modifier, menandai item/opsi `Habis` secara manual, dan mencabut sesi perangkat staf.
- **Testing Strategy:**
  - Unit tests kalkulasi `Money`/`Rounding` (`R-047`) & aturan ketersediaan manual (`R-002`).
  - Feature tests pada PostgreSQL memverifikasi *partial unique indexes*, RBAC per peran, blokir *self-approval* 2 lapis (`AC-063`), rotasi QR (`AC-038`), jeda layanan (`AC-037`), dan pencabutan sesi (`AC-068`).
- **Definition of Done:**
  - Migrasi dari DB pengujian PostgreSQL kosong, guard lingkungan tes, seeder demo dan pengujian constraint lulus. Lampirkan versi PostgreSQL serta bukti CI sesuai TASK-001/002.
  - `composer ci:check` (Pint, Larastan, `vue-tsc`, `vp check`, Pest) lulus 100%.
  - Demo verifikasi: Manajer mengubah tarif + rotasi QR + mencabut sesi akun uji, dan perubahan langsung berlaku. Bukti jeda layanan M1 berada pada server dan audit. Push/fallback dibuktikan di M2.

---

## Milestone 2 (M2) — Vertical Slice: Pemesanan QR Tamu, KDS Barista & Pengantaran (`Bayar Belakangan`)

- **Objective:** Menghadirkan *vertical slice* operasional penuh pertama dari **meja tamu $\to$ KDS barista $\to$ staf antar** menggunakan jalur `Bayar belakangan` (`D-008`), lengkap dengan real-time Reverb + fallback polling (`ADR-004`).
- **Scope:** Akses tamu via scan QR meja + sesi terisolasi + aksi *Kosongkan Meja* (`OQ-P1-03`), menu mobile & persistensi keranjang, checkout + generator `short_code` + batas `Bayar belakangan` (`OQ-P1-02`), tracker pesanan terpisah, KDS FIFO + klaim atomik + tandai item bermasalah, layar Staf Antar (`DELIVERING` $\to$ `DELIVERED` / `handoff` / `return-ready`), Reverb real-time + fallback koneksi putus, siaran perubahan status katalog, dan suara opsional KDS.
- **Tasks:** `TASK-010`, `TASK-011`, `TASK-012`, `TASK-013`, `TASK-023`, `TASK-024`, `TASK-025`, `TASK-026`, `TASK-027` (`P0`); `TASK-009` (`P1`); `TASK-028` (`P2`) *(11 tasks)*.
- **Dependencies:** `M1` selesai.
- **Expected Result:** Pelanggan memindai QR meja dan memesan dengan jalur `Bayar belakangan`; tiket langsung tampil di KDS dalam $\le 3$ detik; barista meracik hingga `Siap`; staf antar menyerahkan ke meja (`Sudah diantar`); layar pulih tanpa duplikasi tiket saat jaringan putus.
- **Testing Strategy:**
  - Feature tests PostgreSQL untuk isolasi sesi tamu (`AC-021`, `AC-060`), tombol Kosongkan Meja (`AC-061`), batas nominal & max 3 order `Bayar belakangan` (`OQ-P1-02`), `409 CATALOG_CHANGED`, idempotensi `POST /orders`, concurrency klaim 2 barista (`AC-042`) & 2 pengantar (`AC-062`), serta guard item bermasalah (`AC-043`).
  - Simulasi putus-sambung WebSocket Reverb memverifikasi fallback polling & `router.reload()` tanpa tiket ganda (`AC-044`).
- **Definition of Done:**
  - Alur end-to-end `Scan QR -> Order Bayar Belakangan -> KDS -> Delivery` lulus verifikasi lintas browser HP + tablet.
  - Uji latensi Bayar belakangan di layar KDS dan uji alih tugas AC-068 lulus. Pengukuran tiga jalur dilengkapi setelah M4 dan diverifikasi pada uji shift M6.
  - `composer ci:check` lulus 100%.
- **Bukti lokal saat ini:** Checkout Bayar belakangan, KDS, antar, tracker, otorisasi Reverb, pembaruan katalog/jeda dan pemulihan socket sudah diverifikasi. Pada Chromium dengan Reverb dan antrean PostgreSQL, 20 dari 20 tiket muncul dalam 3 detik, dengan p95 866 ms. Ini bukti loopback. Verifikasi fisik HP/tablet, jaringan outlet, dan uji tiga jalur belum tercakup dan tetap bagian dari kesiapan pilot.

---

## Milestone 3 (M3) — Vertical Slice: POS Kasir, Shift Laci & Jalur `Bayar di Outlet`

- **Objective:** Melengkapi alur transaksi di konter kasir: buka/tutup shift laci, pesanan *walk-in*, jalur prabayar `Bayar di outlet` (tenggat 15 menit, perpanjangan, batal mandiri, dan pesan ulang), pelunasan `Bayar belakangan`, serta penerbitan struk digital & browser print.
- **Scope:** Buka/tutup shift & mutasi kas (`R-030`), antrean kerja kasir & walk-in POS, konfirmasi pembayaran (`CASH`, `EDC_DEBIT`, `EDC_CREDIT`, `STATIC_QRIS_POS` per `OQ-P1-05`), anti-konfirmasi ganda 2 terminal, scheduler expiry 15 menit + perpanjangan kasir + pemulihan otomatis (`D-007`–`D-011`), batal mandiri sebelum bayar (`R-016`), pesan ulang (`R-009`), pindah meja, dan struk digital + cetak 58mm/80mm. C-03 menambahkan Mulai menerima dan resolusi dasar Perlu diperiksa. C-02 menahan tutup laci saat penerimaan tunai belum pasti.
- **Tasks:** `TASK-034`, `TASK-018`, `TASK-019`, `TASK-022`, `TASK-021`, `TASK-020`, `TASK-014`, `TASK-015` *(8 task `P0`)*.
- **Dependencies:** `M1`, `M2` selesai.
- **Expected Result:** Kasir membuka laci, menerima pembayaran pesanan dari HP (`Bayar di outlet`) sehingga tiket terbit ke KDS, melunasi tagihan `Bayar belakangan` tanpa menerbitkan tiket ulang (`R-037`), memperpanjang tenggat antrean, mencetak struk, dan menutup shift dengan serah terima tagihan terbuka.
- **Bukti slice pertama:** TASK-034 dan TASK-018 lulus lokal untuk laci, serah terima, pengelompokan/cari pesanan, dan pembuatan walk-in. Pembayaran POS, penerbitan struk dan tiket prabayar, penanganan expiry, batal serta pesan ulang masih mengikuti task M3 terkait.
- **Bukti slice pembayaran:** TASK-019 lulus lokal untuk mulai dan konfirmasi pembayaran POS. Penguncian dua terminal, penerimaan tunai pada laci aktual, snapshot struk dan tiket prabayar diuji di PostgreSQL. Resolusi pemeriksaan, penjadwalan kedaluwarsa, cetak struk, batal, dan pesan ulang belum masuk bukti slice ini.
- **Bukti slice tenggat dan pemeriksaan:** TASK-021 dan TASK-020 lulus lokal untuk perpanjangan, pemulihan durasi, expiry Bayar di outlet dan resolusi POS berdasarkan bukti.
- **Bukti slice pemulihan pesanan:** TASK-014 dan TASK-015 lulus lokal untuk pembatalan sebelum bayar dan pesan ulang setelah kedaluwarsa. Pembatalan tidak mendahului pembayaran yang sedang berjalan. Kasir dan pelanggan yang mengonfirmasi bersamaan memperoleh satu pesanan pengganti yang sama.
- **Bukti slice struk:** TASK-022 lulus lokal untuk akses struk pelanggan dan POS, cetak 58/80 mm melalui Chromium ke PDF, serta cetak ulang tanpa transaksi tambahan.
- **Hasil gerbang M3:** Delapan task lulus lokal. Skenario Bayar di outlet, Bayar belakangan, dan walk-in berjalan hingga rekonsiliasi laci dengan selisih nol. AC-055 untuk POS lulus dan `composer ci:check` lulus dengan 79 tes dan 1.048 assertion di PostgreSQL 18.7. GitHub Actions untuk commit `a4984e5` di `dev` lulus, termasuk migrasi dari database kosong dan `composer ci:check`. Verifikasi printer fisik outlet masih terbuka sebelum pilot. [Bukti M3](mvp-backlog.md#bukti-struk-dan-gerbang-lokal-m3)
- **Testing Strategy:**
  - Feature tests PostgreSQL untuk konfirmasi ganda 2 terminal (`AC-040`), wajib laci `OPEN` untuk tunai (`AC-059`), partial unique index 1 shift `OPEN` (`AC-041`), `Carbon::setTestNow` untuk expiry 15m/perpanjangan/auto-reset (`AC-008`, `AC-010`, `AC-011`), batal mandiri (`AC-027`), pesan ulang (`AC-020`), dan rekonsiliasi shift (`AC-032`).
- **Definition of Done:**
  - Dua dari tiga alur pembayaran pilot (`Bayar di outlet` & `Bayar belakangan`) plus *walk-in* POS berjalan lengkap dari order hingga tutup shift & cetak struk. Verifikasi AC-055 untuk pembayaran di outlet sebelum lanjut M4.
  - `composer ci:check` lulus 100%.

---

## Milestone 4 (M4) — Vertical Slice: Integrasi QRIS Mandiri & Rekonsiliasi `Perlu Diperiksa`

- **Objective:** Menghadirkan pembayaran mandiri QRIS langsung dari HP pelanggan yang terverifikasi otomatis oleh webhook idempoten, beserta penanganan kasus pembayaran meragukan / terlambat (`NEEDS_REVIEW`).
- **Scope:** Uji satu HP, pencarian percobaan setelah timeout, waktu/status bayar dan jalur refund/rekonsiliasi pada vendor (BL-034). Integrasikan percobaan persisten, status query dan webhook idempoten. C-04/C-05 menempatkan dana sah yang tidak dapat melunasi order asal ke Perlu diperiksa tanpa memicu tiket.
- **Tasks:** `TASK-016`, `TASK-017` *(2 task `P0`)*.
- **Dependencies:** `M2`, `M3`, serta **Gerbang Eksternal: Uji Kelayakan 1 HP Calon Penyedia QRIS (`BL-034` / `AC-035`) lulus**.
- **Slice lokal yang disetujui PO:** TASK-016 dapat diuji dengan simulator Laravel tanpa kredensial vendor. Hasilnya meliputi penyimpanan satu referensi, pemulihan inisialisasi dan status sumber dana simulasi. BL-034 tetap menjadi gerbang sebelum integrasi vendor dan kesiapan pilot QRIS.
- **Bukti pelunasan simulasi:** TASK-017 memproses bukti bayar lewat satu aksi dan satu inbox. Uji PostgreSQL membuktikan satu pelunasan, struk dan tiket utama pada replay dan persaingan dua koneksi. Dana yang tidak memenuhi syarat tercatat sebagai Perlu Diperiksa. [Kontrak simulator](../technical/api-contract.md#35-simulasi-qris-lokal-task-016-dan-task-017)
- **Expected Result:** Seluruh **3 alur pembayaran MVP** (`QRIS`, `Bayar di outlet`, `Bayar belakangan`) aktif penuh. Pembayaran QRIS dari HP otomatis menerbitkan tepat 1 tiket KDS & 1 struk, sementara pembayaran terlambat/meragukan tertampung di tab `Perlu Diperiksa`.
- **Testing Strategy:**
  - Uji PostgreSQL dan fake HTTP untuk timeout, duplikat, webhook/query paralel, mismatch dan order terminal sesuai AC-054/055. Buktikan pengajuan refund yang diperlukan dapat diteruskan ke M5 sebagai kasus tercatat.
  - Uji transaksi sandbox/live nominal kecil di HP yang sama dengan aplikasi pembayaran (`AC-004`, `AC-035`, `AC-065`).
- **Definition of Done:**
  - Bukti uji 1 HP (`BL-034`) terdokumentasi dan disetujui PO.
  - Tiga alur pembayaran lulus AC-054. Cabang AC-055 untuk terminal membuktikan dana tercatat dan tiket tidak terbit. Penyelesaian refund AC-055 diuji di M5.
  - `composer ci:check` lulus 100%.

---

## Milestone 5 (M5) — Pengecualian Transaksi, Remote Approval Manajer, Racik Ulang & Laporan Pilot

- **Objective:** Menutup seluruh alur pengecualian operasional harian (koreksi, pembatalan, refund, racik ulang, kerugian tidak tertagih) melalui **Remote Approval** manajer (`OQ-P1-04`), sekaligus menyediakan laporan keuangan shift dan metrik evaluasi pilot.
- **Scope:** Koreksi opsi harga sama sebelum `BREWING` & approval koreksi/beda harga (`BLG-06` batal/refund + order baru), pembatalan penuh/sebagian, pencairan refund tunai pada laci shift aktual / nontunai berbukti (`R-042`), penutupan tagihan tidak tertagih (`D-015`), racik ulang pasca-penyerahan (`R-050`), halaman Laporan Shift & Audit Log Manajer, serta dashboard Metrik Evaluasi Pilot (`R-005`, `R-049`). C-01 mensyaratkan refund penuh selesai sebelum pengganti. C-06 mensyaratkan konfirmasi pengantar. C-02/C-04 mencakup kuota refund, pencairan idempoten dan penyelesaian dana QRIS terminal.
- **Tasks:** `TASK-029`, `TASK-030`, `TASK-031`, `TASK-032`, `TASK-033` (`P0`); `TASK-035`, `TASK-036` (`P1`) *(7 tasks)*.
- **Dependencies:** `M3`, `M4` selesai.
- **Expected Result:** Kasir dan Manajer menangani seluruh pengecualian operasional di kedai tanpa intervensi database manual, laporan shift dapat ditelusuri ke transaksi sumber (`R-035`), dan metrik SLA pilot terekam otomatis.
- **Bukti slice pertama:** Bagian tagihan Bayar Belakangan belum lunas dari TASK-030 mencakup pembatalan penuh dan sebagian, persetujuan manajer, penahanan pembayaran selama penarikan, serta hasil penarikan atau penyerahan yang dikonfirmasi pengantar aktif.
- **Bukti M5 lokal:** Pembatalan pesanan lunas dan refund terintegrasi lewat TASK-031. Laporan shift menelusuri transaksi sumber, dan metrik KDS memakai pengamatan browser. QRIS di M5 menggunakan simulator Laravel. Verifikasi shift aktual, pengukuran perangkat outlet, dan BL-034 masih terbuka. [Bukti M5](mvp-backlog.md#bukti-regresi-m5)
- **Testing Strategy:**
  - Feature tests PostgreSQL mencakup `BLG-06`, pembatalan sebelum vs sesudah `DELIVERED` (`AC-057`), refund tunai lintas shift (`AC-059`), race pelunasan vs *write-off* (`AC-014`), `REMAKE` sebagian item & idempotensi approval (`AC-067`), serta keakuratan agregasi laporan & metrik (`AC-046`).
- **Definition of Done:**
  - Seluruh skenario pengecualian & *Remote Approval* teruji lintas peran Kasir–Manajer–Barista–Pengantar. Uji dan tutup bagian refund AC-055 di M5, termasuk dua approval bersamaan dan tutup laci vs pencairan.
  - Laporan shift cocok 100% dengan total transaksi uji, dan `composer ci:check` lulus.

---

## Milestone 6 (M6) — Aksesibilitas, Latihan Pemulihan Data & Uji Operasional 1 Shift Penuh

- **Objective:** Memvalidasi kesiapan produksi sebelum layanan pilot resmi dibuka: aksesibilitas HP/POS (`R-053`), ketahanan backup & pemulihan data (`R-052`), dan simulasi operasional penuh satu shift dari buka hingga tutup kedai (`R-036`).
- **Scope:** Audit & penyempurnaan aksesibilitas (label teks status, zoom 200% HP, keyboard-only POS), penyusunan runbook backup PostgreSQL harian/PITR + **Restore Drill di staging**, dan **Uji Operasional 1 Shift Penuh** mengukur SLA $\le 3$ detik & seluruh kasus uji `AC-047`.
- **Tasks:** `TASK-038`, `TASK-039` (`P0`); `TASK-037` (`P1`) *(3 tasks)*.
- **Dependencies:** `M1`–`M5` selesai; pengisian katalog menu aktual outlet pilot & baseline observasi antrean fisik sebelum pilot (`BL-018`, `R-005`).
- **Expected Result:** KopiHub memiliki bukti kelulusan aksesibilitas (`AC-070`), bukti *restore drill* dengan RTO dan rekonsiliasi terdokumentasi (`AC-069`), serta laporan kelulusan simulasi 1 shift penuh ($\ge 95\%$ tiket $\le 3$ detik, $0$ tiket hilang/ganda, `AC-066`).
- **Bukti aksesibilitas lokal:** TASK-037 lulus uji checkout dengan emulasi HP di Chromium pada zoom 200% dan teks 200%, serta POS hanya dengan keyboard hingga pembayaran tunai dan debit. [Bukti AC-070](mvp-backlog.md#bukti-aksesibilitas-task-037)
- **Bukti pemulihan lokal.** TASK-038 lulus restore logis terenkripsi dan PITR pada klaster staging terpisah. RTO hingga rekonsiliasi selesai 0,74 detik dan 3,72 detik, dengan selisih nol. Gerbang AC-069 sebelum pilot masih memerlukan bukti backup dan restore off-site, RPO, serta rekonsiliasi terhadap bukti outlet. [Runbook dan bukti AC-069](../technical/postgresql-recovery.md#bukti-drill-task-038)
- **Bukti shift lokal.** TASK-039 membuktikan 21 dari 21 tiket tampil dalam 3 detik pada koneksi normal lokal, tanpa tiket hilang atau ganda. Laporan TASK-035 cocok dengan transaksi sumber. Uji outlet, BL-034, pemulihan off-site dan sign-off PO masih menjadi gerbang pilot. [Bukti simulasi shift](mvp-backlog.md#bukti-simulasi-shift-task-039)
- **Testing Strategy:**
  - Uji aksesibilitas browser (mobile zoom 200% + POS *keyboard-only*).
  - **Restore Drill** PostgreSQL ke lingkungan staging terpisah & rekonsiliasi saldo/tiket (`R-052`, `AC-069`).
  - **Live Shift Simulation** melibatkan peran Pelanggan, Kasir, Barista, Staf Antar, dan Manajer dari buka hingga tutup shift (`BL-046`, `AC-047`).
- **Definition of Done:**
  - Laporan hasil Restore Drill (`AC-069`) disetujui.
  - Laporan Uji 1 Shift Penuh memenuhi target SLA (`AC-066`) dan seluruh skenario `AC-047` tanpa temuan *blocker*. Gunakan laporan TASK-035 sebagai input wajib rekonsiliasi TASK-039.
  - **Go / No-Go Sign-Off** dari Product Owner untuk membuka layanan pilot di 1 coffee shop.

---

## Bukti kelulusan per milestone

Keputusan H-01 dan H-12 disetujui Product Owner. Definition of Done tiap milestone harus mencakup bukti berikut. Catat commit, hasil CI, versi PostgreSQL, AC yang diuji, hasil verifikasi perangkat atau layanan eksternal, dan hasil uji ulang bila AC gagal. [Strategi testing](../technical/testing-strategy.md#validasi-postgresql-dan-bukti-ci-h-12)

| Milestone | Requirement dan acceptance criteria | Task dan bukti minimum |
| --- | --- | --- |
| M1 · Fondasi | FR-035, FR-043, FR-062, FR-066 · AC-037, AC-045, AC-063, AC-064, AC-068 | TASK-001/002 membuktikan migrasi PostgreSQL dari DB uji kosong, guard lingkungan, indeks/constraint dan rollback. TASK-003/004/005/006 membuktikan akun, RBAC, pencabutan sesi, rotasi QR, jeda server dan audit. |
| M2 · Meja, KDS, antar | FR-009, FR-019–024, FR-035, FR-042, FR-059–060, FR-066 · AC-009, AC-021–026, AC-037, AC-042, AC-044, AC-060–062, AC-066, AC-068 | TASK-009/010–013/023–027 membuktikan isolasi dua HP, satu tiket untuk Bayar belakangan, klaim tunggal, alih tugas staf dan sinyal jeda melalui push/fallback. Ukur waktu tampil pertama di KDS pada perangkat aktual untuk jalur ini. |
| M3 · POS, laci, bayar di outlet | FR-006–011, FR-018, FR-025, FR-028–030, FR-034, FR-038, FR-053, FR-057 · AC-003, AC-008, AC-010–011, AC-020, AC-027, AC-030–032, AC-036, AC-040–041, AC-055, AC-059 | TASK-014/015/018–022/034 membuktikan walk-in, race start/confirm dengan expiry/perpanjangan, dua terminal, hasil dana belum pasti, batal/pesan ulang, pemicu KDS untuk POS, struk dan rekonsiliasi laci. |
| M4 · QRIS | FR-003–004, FR-033, FR-052–053, FR-063 · AC-004, AC-035, AC-054, AC-055, AC-065 | BL-034 dan TASK-016/017 membuktikan uji satu HP, timeout dan pencarian referensi asal, webhook/query paralel serta dana terminal tanpa tiket. Tutup AC-054 dengan bukti pemicu ketiga jalur. Kasus refund terminal diteruskan ke M5. |
| M5 · Pengecualian dan laporan | FR-013, FR-026–027, FR-044, FR-053–055, FR-057, FR-065 · AC-014, AC-029, AC-046, AC-055–057, AC-059, AC-067 | TASK-029–036 membuktikan koreksi dan pengganti pascarefund, refund QRIS terminal, race refund kumulatif/pelunasan vs kerugian/tutup laci vs pencairan/pembatalan vs penyerahan, dan racik ulang. Laporan TASK-035 cocok dengan transaksi sumber. |
| M6 · Kesiapan pilot | FR-045, FR-064, FR-066–068 · AC-047, AC-066, AC-068–070 | TASK-037–039 membuktikan uji satu shift, laporan cocok dengan transaksi sumber TASK-035, tiga jalur, pergantian staf, aksesibilitas dan restore. Catat jumlah sampel, kondisi koneksi, minimal 95% tiket tampil dalam ≤3 detik, dan nol tiket hilang/ganda pada sampel. Sertakan keputusan go/no-go pilot dari PO. |

## Ringkasan Cakupan & Urutan Pasca-Pilot

### Verifikasi Cakupan Task MVP (`39 / 39 Tasks`)
| Milestone | Fokus Vertical Slice | Daftar Task | Jumlah |
| --- | --- | --- | :---: |
| **M1** | Fondasi, RBAC, Master Data & Katalog Manual | `TASK-001`–`TASK-008` | 8 |
| **M2** | QR Order, KDS, Delivery (`Bayar Belakangan`) & Real-Time | `TASK-009`–`TASK-013`, `TASK-023`–`TASK-028` | 11 |
| **M3** | POS Kasir, Shift Laci & `Bayar di Outlet` | `TASK-014`–`TASK-015`, `TASK-018`–`TASK-022`, `TASK-034` | 8 |
| **M4** | QRIS Mandiri (`BL-034`) & Rekonsiliasi `Perlu Diperiksa` | `TASK-016`–`TASK-017` | 2 |
| **M5** | Pengecualian, Remote Approval, Racik Ulang & Laporan | `TASK-029`–`TASK-033`, `TASK-035`–`TASK-036` | 7 |
| **M6** | Aksesibilitas, Restore Drill & Uji 1 Shift Penuh | `TASK-037`–`TASK-039` | 3 |
| **Total** | | **`TASK-001`–`TASK-039`** | **39** |

### Urutan Pasca-Pilot (Setelah Evaluasi Pilot MVP Sukses)
1. **Gelombang Post-MVP 1 (Fitur Pelanggan & POS 1 Outlet):** Transfer VA (`BL-005`), Ambil di Bar (`BL-015`), Takeaway (`BL-048`), Gabung/Bagi Tagihan (`BL-050`–`BL-051`), ESC/POS Thermal Bridge.
2. **Gelombang Post-MVP 2 (Inventory & HPP 1 Outlet):** Selesaikan kebijakan terbuka `R-092`–`R-095`, aktifkan domain Inventory bertahap mulai dari *shadow-mode* hingga ketersediaan otomatis per kelompok menu (`BL-017`, `BL-057`–`BL-094`).
3. **Gelombang Future Scale-up:** Multi-Outlet + aktivasi Redis multi-node (`BL-052`, `ADR-003`), Mode Offline Penuh (`BL-047`), Delivery Eksternal (`BL-049`), dan Loyalitas/Promo.
