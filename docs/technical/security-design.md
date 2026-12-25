# KopiHub — Security, Reliability & Backup Design (Phase 2F)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Cakupan:** MVP Pilot — 1 Outlet Coffee Shop, Dine-In Only
- **Dokumen Terkait:** [API Contract](api-contract.md), [Database Design](database-design.md), [Infrastructure](infrastructure.md)

---

## 1. Authentication

### 1.1 Staf Outlet (`R-034`, `R-051`)
- **Akun Individual (No Shared Login):** Setiap barista, kasir, staf antar, dan manajer menggunakan akun pribadi agar seluruh perubahan di `audit_logs` dan `ticket_events` terlacak ke pelaku sebenarnya.
- **Session & Kredensial:** Hashing password memakai Argon2id/Bcrypt; sesi disimpan pada tabel `sessions` di PostgreSQL (`ADR-003`) dengan cookie `HttpOnly`, `Secure` (HTTPS), `SameSite=Lax`.
- **Pencabutan Sesi Perangkat Hilang (`R-051`, `AC-068`):** Middleware `EnsureUserTokenVersionMatches` memvalidasi `token_version` di session terhadap `users.token_version`. Saat manajer mencabut sesi perangkat hilang atau menonaktifkan akun, record `sessions` terkait dihapus dan `token_version` dinaikkan sehingga perangkat lama langsung ditolak dan memaksa login ulang.

Pencabutan pada M1 berlaku untuk seluruh sesi akun yang dipilih. Perubahan peran, izin antar, status aktif, atau kata sandi memicu pencabutan dan audit. Audit log hanya menerima insert pada jalur aplikasi dan dilindungi trigger PostgreSQL terhadap update, delete, dan truncate.

### 1.2 Pelanggan Tamu (`R-010`, `R-044`, `OQ-P1-03`)
- **Tanpa Login / Tanpa Nomor HP Wajib:** Memindai `qr_token` meja (32-byte acak non-sekuensial) membuka kunjungan dengan kredensial acak di sesi server. Identitas kunjungan divalidasi terhadap SHA-256 `guest_sessions.session_token_hash` di PostgreSQL.
- **Isolasi Sesi Ketat (`AC-021`, `AC-060`):** Akses pesanan memerlukan kredensial browser untuk kunjungan pemilik, termasuk sesudah hak membuat pesanan berakhir. Mengetahui `short_code` atau `public_id` pelanggan lain tidak memberi akses baca maupun ubah.
- **Akhir Kunjungan (`OQ-P1-03` Opsi 2):** `guest_sessions` berakhir via TTL idle otomatis, rotasi QR meja oleh manajer, atau tombol manual **"Kosongkan Meja"** oleh kasir (`403 TABLE_SESSION_ENDED` untuk pesanan baru, tetap menjaga akses lacak dan pelunasan pesanan yang sudah dikirim).
- **Penyimpanan kredensial kunjungan.** Cookie sesi Laravel yang HttpOnly dan SameSite=Lax merujuk kredensial kunjungan pada sesi browser di server. PostgreSQL menyimpan hash token per kunjungan. Hak membuat order mengikuti kunjungan aktif, dengan TTL idle awal 60 menit yang dapat diatur melalui `GUEST_TABLE_IDLE_MINUTES`. Pindai ulang QR aktif saat kunjungan berakhir untuk memulai kunjungan baru. Kredensial kunjungan lama tetap tersedia selama sesi browser yang sama berlaku. Otorisasi tracking dan pelunasan harus mencocokkan kunjungan yang memiliki order, terlepas dari kunjungan aktif atau status akhir kunjungan itu.

---

## 2. Role-Based Access Control (RBAC) & Separation of Duties

Seluruh otorisasi ditegakkan di backend melalui **Laravel Policies** dan **Outlet Scoping** (`user.outlet_id === subject.outlet_id`).

| Aksi / Modul | `GUEST` | `BARISTA` | `CASHIER` | `can_deliver=true` | `MANAGER` |
| --- | :---: | :---: | :---: | :---: | :---: |
| Lihat menu & buat pesanan QR (`POST /orders`) | Ya (sesi aktif) | — | — | — | — |
| Lacak & batal mandiri sebelum bayar (`R-016`) | Ya (milik sendiri) | — | — | — | — |
| Layar KDS, klaim racik, tandai `Siap` & item bermasalah | — | Ya | — | — | Ya |
| Toggle `Tersedia`/`Habis` manual (`R-001`) | — | Ya | Ya | — | Ya |
| POS walk-in, konfirmasi bayar, buka/tutup shift (`R-019`–`R-021`) | — | — | Ya | — | Ya |
| Pindah meja, jeda layanan, perpanjang tenggat 15m (`D-010`, `R-026`–`R-027`) | — | — | Ya | — | Ya |
| Kosongkan sesi meja & ajukan Remote Approval (`OQ-P1-03`, `OQ-P1-04`) | — | — | Ya | — | Ya |
| Ambil antar (`DELIVERING`), handoff, `return-ready`, `DELIVERED` (`R-045`) | — | Jika `can_deliver` | Jika `can_deliver` | Ya | Ya |
| Setujui/Tolak **Remote Approval** (Refund, Remake, Koreksi, Kerugian) | — | — | — | — | Ya (Non-Self) |
| Kelola outlet/tarif, meja/QR, katalog/harga, staf & cabut sesi | — | — | — | — | Ya |
| Audit log, laporan shift & metrik pilot | — | — | Terbatas (shift sendiri) | — | Ya (Outlet) |

- **Larangan Self-Approval 2 Lapis (`R-046`, `AC-063`):** Ditegakkan oleh `ApprovalPolicy` **dan** constraint database `CHECK (decided_by IS NULL OR decided_by <> requested_by)`.

---

**Batas aksi C-02, C-04 dan C-06.** Kasir mencatat bukti mulai, selesai dan pemeriksaan dana. Manajer yang berbeda dari pengaju menyetujui refund dan pembatalan. Untuk tiket sedang dibawa, pengantar aktif yang berwenang mencatat penarikan atau penyerahan aktual. Backend memeriksa outlet, penugasan, revisi tiket, status persetujuan dan status laci saat tindakan terjadi. Simpan audit dan identitas aksi agar retry merujuk hasil asal.

## 3. Data Validation & Security Boundaries

1. **Otoritas Harga & Tarif di Server (`R-041`, `R-047`):** Token penawaran terenkripsi dan terautentikasi oleh Laravel, terikat pada kunjungan, metode pembayaran, keranjang dan rincian yang dihitung server. Server menghitung ulang dari katalog dan tarif terkini saat submit. `409 CATALOG_CHANGED` meminta konfirmasi harga baru atau koreksi pilihan. Nominal dari browser tidak dipakai untuk pencatatan keuangan.
2. **Proteksi Web & API:**
   - CSRF token Inertia pada `routes/web.php`, escaping Vue 3 (tanpa `v-html`), dan *parameterized queries*.
   - Verifikasi signature webhook QRIS memakai *constant-time comparison* (`hash_equals`) serta penolakan `401` bila signature tidak valid.
3. **Rate Limiting (PostgreSQL-backed):**
   - Scan QR & pembuatan `guest_sessions` dibatasi per IP.
   - `POST /orders` dibatasi per `guest_session_id` + pengaman jalur `Bayar belakangan` (`pay_later_enabled`, `pay_later_max_amount` yang diinput manajer, serta batas `3` pesanan aktif per sesi sesuai `OQ-P1-02`).
   - Login staf dilindungi throttle anti *brute-force*.
4. **Redaction Log:** Field sensitif (`password`, `qr_token`, `session_token_hash`, `qris_payload`, header `X-Signature`, cookie) difilter sebelum ditulis ke log JSON.

---

## 4. Performance, Reliability & Accessibility

- **Target Performa (`AC-066`):** $\ge 95\%$ tiket tampil di KDS dalam $\le 3$ detik sejak pemicu sah pada koneksi normal; p95 latency endpoint $< 300\text{ ms}$; `Model::preventLazyLoading(! app()->isProduction())` untuk mencegah N+1 query.
- **Reliability & Pemulihan Koneksi (`R-033`, `AC-044`):** Keranjang tamu dipertahankan di sesi/storage browser; mutasi kritis memakai `Idempotency-Key`; layar staf & HP menampilkan status koneksi dan waktu pembaruan terakhir, otomatis beralih ke *fallback polling* saat WebSocket putus, dan melakukan `router.reload()` saat pulih.
- **Otorisasi Reverb:** Permintaan langganan private memakai sesi dan CSRF. Staf diperiksa berdasarkan outlet, izin dan versi token sesi. Pesanan tamu memakai kredensial kunjungan pemilik. Semua siaran M2 hanya membawa sinyal muat ulang, sehingga langganan yang sebelumnya sah tidak menerima data operasional setelah izin akses HTTP dicabut.
- **Aksesibilitas (`R-053`, `AC-070`):** Semua status memakai label teks eksplisit (bukan warna saja), UI HP mendukung pembesaran teks tanpa memotong tombol konfirmasi, dan layar kasir mendukung navigasi penuh dengan keyboard.

---

## 5. Backup & Recovery (`R-052`, `BL-055`, `AC-069`)

- **Jadwal Backup:**
  - **Harian:** Backup terenkripsi `pg_dump` (format custom terkompresi) ke penyimpanan off-site terpisah (retensi 30 hari).
  - **Berkala / PITR:** WAL archiving / snapshot per jam dengan target **RPO $\le 15$ menit** dan **RTO $\le 30$ menit**.
- **Latihan Pemulihan Wajib Sebelum Pilot (`R-052`, `AC-069`):**
  - Simulasikan pemulihan backup ke lingkungan *staging* terpisah.
  - Rekonsiliasikan **tagihan terbuka (`Bayar belakangan`)**, **transaksi `NEEDS_REVIEW`**, dan **tiket KDS aktif** terhadap bukti kasir serta laporan gateway penyedia.
  - Dokumentasikan durasi pemulihan (*RTO aktual*), selisih, dan penyelesaiannya sebelum pilot dibuka.
