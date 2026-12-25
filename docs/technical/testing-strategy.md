# KopiHub — Testing Strategy (Phase 2F)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Toolchain Repository:** Pest 5 (`pestphp/pest`), Larastan (`larastan/larastan`), Laravel Pint (`laravel/pint`), `vue-tsc`, `vite-plus check`
- **Cakupan:** MVP Pilot — 1 Outlet Coffee Shop, Dine-In Only

---

## 1. Unit Tests (`tests/Unit`)

Menguji logika murni tanpa ketergantungan I/O jaringan:
- Kalkulasi harga item, modifier delta, `service_charge`, pajak (`tax_rate_bps`), dan mode pembulatan (`R-047`).
- Generator `short_code` *voice-friendly* (bebas karakter ambigu `0/O/1/I`).
- Guard transisi status Order, Payment, Production Ticket, Delivery, dan Refund (`business-process-design.md`).
- Validasi aturan pengaman `Bayar belakangan` (`pay_later_enabled`, `pay_later_max_amount`, batas aktif per sesi `OQ-P1-02`).

---

## 2. Feature & Integration Tests di PostgreSQL (`tests/Feature`)

> **Wajib menggunakan PostgreSQL** untuk suite Feature/Integration yang mengakses database. Unit test murni berjalan tanpa database. Tes ini membuktikan perilaku partial unique index, rollback dan row lock sesuai ADR-002.

1. **Tiga Alur Pembayaran & Pemicu Tiket (`AC-001`–`AC-013`, `AC-054`):**
   - `QRIS_PREPAID`: webhook valid menerbitkan 1 tiket `PRIMARY` dan 1 `receipts`.
   - `PAY_AT_OUTLET_PREPAID`: expiry 15 menit (`D-007`), perpanjangan tenggat kasir (`D-010`), pemulihan otomatis durasi 15 menit (`D-011`), dan pesan ulang (`AC-020`).
   - `PAY_LATER_POSTPAID`: tiket langsung terbit saat submit; pelunasan di akhir kunjungan tidak menerbitkan tiket kedua (`AC-009`).
2. **Concurrency & Idempotency:**
   - Dua terminal kasir mengonfirmasi tagihan yang sama bersamaan (`AC-040`).
   - Race condition tenggat `12:14:59` vs konfirmasi tiba `12:15:01` dan webhook terlambat $\to$ `NEEDS_REVIEW` (`AC-055`).
   - Webhook QRIS duplikat (idempoten).
   - Dua barista (`AC-042`) atau dua staf antar (`AC-062`) mengklaim tiket yang sama bersamaan.
3. **Koreksi, Pembatalan, Refund, Racik Ulang & Kerugian (`AC-014`, `AC-056`–`AC-059`, `AC-067`):**
   - Batal mandiri sebelum bayar (`AC-027`).
   - Koreksi harga sama sebelum `BREWING` (`AC-028`), koreksi butuh approval, serta aturan `BLG-06` (pesanan lunas naik harga $\to$ refund + order baru).
   - Pencairan refund tunai mencatat `cash_shift_id` laci aktif yang mengeluarkan uang (`AC-059`).
   - Racik ulang sebagian item setelah penyerahan (`AC-067`) tanpa mengubah tagihan asal.
   - Penutupan tagihan tidak tertagih sebagai kerugian (`AC-014`).
4. **Security, RBAC & Session Isolation:**
   - Isolasi sesi tamu antar HP di meja yang sama (`AC-021`, `AC-060`), tombol Kosongkan Meja (`AC-061`), pencabutan sesi perangkat hilang (`AC-068`), serta blokir *self-approval* di Policy & DB (`AC-063`).

---

### Matriks regresi persetujuan C-01 sampai C-06

| Temuan | Bukti minimum yang direncanakan |
| --- | --- |
| C-01 | Refund penuh selesai sebelum konfirmasi pengganti, dengan retry dari dua perangkat dan perubahan harga/opsi saat menunggu (AC-056). |
| C-02 | Koneksi PostgreSQL independen untuk dua approval refund, pelunasan vs write-off, dan tutup shift vs penerimaan/pencairan aktual. Uji hasil tunai tidak pasti serta retry pencairan (AC-014, AC-029, AC-040, AC-059). |
| C-03 | Jam terkontrol untuk start sebelum dan tepat pada tenggat, konfirmasi setelah tenggat, putus koneksi, perpanjangan berbarengan dan auto-reset (AC-008, AC-010, AC-011, AC-055). |
| C-04 | Dana tepat waktu pada OPEN, dana pada EXPIRED/CANCELLED dengan dan tanpa pengganti, dan penyelesaian refund berbukti pada M5 (AC-055). |
| C-05 | Timeout setelah QR dibuat di penyedia, webhook/query paralel, event duplikat dan keluar urutan, mismatch serta dana kedua. Verifikasi kemampuan yang sama pada vendor terpilih (AC-035, AC-054, AC-065). |
| C-06 | Penyerahan lebih dulu versus penarikan lebih dulu, pembatalan parsial, layar usang setelah perubahan meja atau handoff, dan refund tertahan sebelum hasil pengantar (AC-057, AC-062). |

### Validasi PostgreSQL dan bukti CI (H-12)

1. **Target tes.** TASK-001 menyiapkan PostgreSQL terisolasi untuk CI dan pengujian lokal, versi mayor sama dengan target pilot, dan driver PHP `pdo_pgsql`. Gunakan konfigurasi/kredensial khusus pengujian. Preflight memeriksa driver aktual dan identitas database tujuan sebelum migrasi atau fixture. Bila driver bukan PostgreSQL, database bukan target uji, atau PostgreSQL tidak tersedia, suite gagal tanpa fallback.
2. **Bukti M1.** Dari PostgreSQL kosong, laporkan versi server, jalankan migrasi dan verifikasi constraint TASK-002, termasuk penolakan duplikat, larangan self-approval dan rollback. Buktikan guard menolak koneksi yang tidak memenuhi syarat.
3. **Konkurensi.** Siapkan fixture yang sudah di-commit dan gunakan dua koneksi/proses independen. Koordinasikan awal aksi yang bersaing dan batasi waktu tunggu. Fixture atau perubahan transaksi yang harus terlihat lintas koneksi tidak bergantung pada transaksi pembungkus tunggal. Periksa hasil kedua aksi, lalu query state akhir dari koneksi independen dan hitung record terkait. Simpan artefak kegagalan sebelum mengulang tes.
4. **Integrasi eksternal.** HTTP fake digunakan untuk penanganan respons dan error yang terkontrol. Rekonsiliasi satu HP dilakukan pada vendor sandbox/lingkungan uji terpilih. Verifikasi reconnect, push dan latensi KDS menggunakan Reverb aktual dan perangkat sasaran.
5. **Jejak kelulusan.** Lampirkan commit, versi server PostgreSQL, hasil CI, referensi AC dan bukti manual bila berlaku. AC yang gagal menahan kelulusan milestone. Setelah perbaikan, jalankan ulang skenario gagal dan regresi terkait. Matriks per milestone tersedia pada [roadmap](../planning/implementation-roadmap.md#bukti-kelulusan-per-milestone).

Untuk tes lokal, siapkan PostgreSQL 18 terisolasi dengan database dan role `kopihub_test`. Isi host, port dan kata sandi melalui environment pengujian, lalu jalankan `php artisan test --compact`. Suite memeriksa driver, nama database dan role aktual sebelum memulai persiapan skema. GitHub Actions menjalankan PostgreSQL 18 dan menampilkan versi server serta status migrasi sebelum suite.

## 3. CI Quality Gate (`composer ci:check`)

Sebelum setiap merge ke branch utama, perintah berikut wajib lulus tanpa error:
- `pint --parallel --test` (format PHP)
- `phpstan analyse` (Larastan static analysis)
- `npm run check` (`vp check` untuk sumber frontend dan konfigurasi Vite)
- `npm run types:check` (`vue-tsc --noEmit`)
- `php artisan test` (seluruh Pest Unit & Feature tests pada PostgreSQL)

---

## 4. Pre-Pilot Operational Acceptance Tests

1. **Uji Checkout 1 HP Calon Penyedia QRIS (`BL-034`, `AC-035`, `R-048`):** Menguji pembayaran QRIS dari HP yang sama dengan aplikasi e-wallet/bank sebelum mengunci adapter vendor.
2. **Latihan Pemulihan Data di Staging (`BL-055`, `AC-069`, `R-052`):** Restorasi backup PostgreSQL dan rekonsiliasi tagihan terbuka, kasus `NEEDS_REVIEW`, serta tiket aktif.
3. **Simulasi Operasional 1 Shift Penuh (`BL-046`, `AC-047`, `AC-066`):** Uji end-to-end buka hingga tutup shift oleh pelanggan, kasir, barista, pengantar, dan manajer; verifikasi $\ge 95\%$ tiket tampil di KDS dalam $\le 3$ detik pada koneksi normal dan $0$ tiket hilang/ganda.
