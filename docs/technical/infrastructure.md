# KopiHub — Infrastructure & Integration Design (Phase 2E)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Cakupan:** MVP Pilot — 1 Outlet Coffee Shop, Dine-In Only
- **Keputusan Arsitektur Terkait:**
  - [ADR-003 — PostgreSQL sebagai Single Stateful Datastore Tanpa Redis untuk Pilot](adr/ADR-003-postgresql-single-datastore-without-redis-for-pilot.md)
  - [ADR-004 — Laravel Reverb dengan Fallback Polling dan Adapter QRIS](adr/ADR-004-reverb-with-polling-fallback-and-qris-adapter.md)

---

## 1. PostgreSQL (Single Stateful Datastore — MVP)

- **Peran:** Penyimpanan utama data master dan transaksi (`orders`, `payments`, `production_tickets`, `cash_drawer_shifts`, `audit_logs`), sekaligus driver `database` untuk Laravel `sessions`, `cache`, `rate_limiter`, dan `queue`.
- **Justifikasi Teknis:**
  - Mendukung **Partial Unique Indexes** secara native (`ADR-002`), `JSONB` untuk snapshot harga/opsi (`R-047`) dan audit log, serta `SELECT ... FOR UPDATE` (`lockForUpdate()`) yang kuat untuk mencegah pelunasan ganda dan bentrok status.
  - Mendukung backup konsisten (`pg_dump`) dan *Point-in-Time Recovery (PITR)* untuk memenuhi latihan pemulihan data sebelum pilot (`R-052`).

---

## 2. Redis (`Final Decision`: Ditunda ke Post-MVP / Multi-Node)

- **Keputusan:** **Tanpa Redis di MVP (Opsi 1).** Menantang asumsi PDF referensi karena pilot 1 outlet hanya berjalan di satu node server.
- **Alasan:**
  - Sesi tamu (`guest_sessions`) dan sesi staf (`sessions`) di PostgreSQL bersifat deterministik, tidak hilang saat restart cache, dan mendukung pencabutan instan sesi perangkat (`R-051`) serta penutupan meja manual (`OQ-P1-03`).
  - Driver `database` di PostgreSQL memadai untuk beban trafik 1 coffee shop dan menyederhanakan prosedur backup/restore (`R-052`) karena hanya ada satu *stateful datastore*.
- **Jalur Ekspansi:** Saat memasuki fase multi-outlet (`BL-052`) atau horizontal scaling multi-server, Redis dapat diaktifkan melalui konfigurasi `.env` tanpa merombak kode domain.

---

## 3. Laravel Queue & Scheduler

- **Queue (`php artisan queue:work` dengan driver `database`):**
  - Memproses pekerjaan asinkron pasca-transaksi (`ShouldDispatchAfterCommit`), seperti siaran WebSocket Reverb, pencatatan lanjutan, dan pengiriman notifikasi error.
  - Kegagalan tercatat di `failed_jobs` dengan retry otomatis yang terpantau.
- **Scheduler (`php artisan schedule:run` per menit):**
  1. Menutup pesanan prabayar (`PAY_AT_OUTLET_PREPAID` / `QRIS_PREPAID`) yang mencapai tenggat tanpa pembayaran atau percobaan meragukan. Percobaan yang belum pasti beralih ke `NEEDS_REVIEW` dan direkonsiliasi.
  2. Memulihkan durasi default Bayar di outlet ke `15 menit` saat `pay_at_outlet_extended_until` berakhir (`D-011`).
  3. Mengakhiri `guest_sessions` yang melewati TTL idle (`OQ-P1-03`).

Untuk pengujian lokal, jalankan `php artisan schedule:work` di terminal tersendiri. `orders:expire-outlet-payments` berjalan tiap menit dan memproses Bayar di outlet. Penolakan mulai bayar pada tenggat dan pemulihan durasi untuk pesanan baru tetap diperiksa setiap permintaan. Kedaluwarsa QRIS mengikuti integrasi M4.

---

## 4. Laravel Reverb & Laravel Echo (+ Wajib Fallback Polling)

- **Real-Time Channels (`routes/channels.php`):**
  - `private-outlet.{outletId}.kds` — antrean tiket masuk, koreksi, pembatalan, dan pindah meja.
  - `private-outlet.{outletId}.pos` — order baru, pembayaran QRIS masuk, item bermasalah bar, dan status *Remote Approval*.
  - `private-outlet.{outletId}.delivery` — tiket siap antar dan serah terima pengantar.
  - `private-outlet.{outletId}.manager` — pengajuan *Remote Approval* baru.
  - `private-guest-order.{orderPublicId}` — pemicu muat ulang tracker untuk browser pemilik kunjungan, termasuk setelah kunjungan berakhir.
  - `outlet.{outletId}.catalog` — pemicu muat ulang katalog, status layanan, dan hak pemesanan; channel publik ini hanya mengirim sinyal kosong.
- Semua channel M2 menerima `screen.changed` setelah transaksi berhasil commit. Pesan tidak membawa rincian pesanan, staf, katalog, atau pembayaran. Aplikasi membaca ulang data lewat rute HTTP yang tetap memeriksa sesi dan kewenangan.
- **Konfigurasi:** Atur `BROADCAST_CONNECTION=reverb`, isi `REVERB_APP_ID`, `REVERB_APP_KEY`, dan `REVERB_APP_SECRET`, lalu tentukan host internal `REVERB_HOST` serta host browser `REVERB_PUBLIC_HOST`. `REVERB_ALLOWED_ORIGINS` berisi daftar hostname frontend yang dipisahkan koma. Browser menerima key publik dan alamat socket. ID dan secret server tidak dikirim ke browser. Skalabilitas Redis tetap nonaktif untuk pilot.
- **Wajib Fallback (`R-033`):**
  - Jalankan `php artisan reverb:start` dalam proses persisten dan `php artisan queue:work database --sleep=1 --tries=3 --backoff=2` untuk mengirim event. Pada pilot, proxy WSS meneruskan WebSocket dari browser ke Reverb. Gunakan konfigurasi HTTPS/WSS eksternal dan batasi origin ke hostname pilot.
  - Bila langganan Echo terputus, layar aktif memeriksa server setiap 2,5 detik saat HTTP masih tersedia. Layar memperlihatkan status koneksi dan waktu sinkronisasi terakhir. Saat langganan kembali aktif, `router.reload()` mengambil seluruh state. Pemeriksaan ringan setiap sekitar 20 detik saat push sehat membantu menangkap event yang tertinggal ketika worker bermasalah.
  - Refresh otomatis membawa `X-KopiHub-Refresh` agar polling menu tidak memperpanjang masa idle kunjungan tamu.

---

## 5. Payment Gateway QRIS (`QrisGatewayContract`)

- **Pemilihan Vendor (`R-024`, `R-048`, `BL-034`):** Vendor gateway belum dikunci dalam desain dan wajib melewati **uji checkout satu HP** terlebih dahulu untuk memastikan alur bayar di HP yang sama dengan aplikasi bank/e-wallet berjalan mulus.
- **Adapter Pattern (`QrisGatewayContract`):**
  - Operasi standar: `createDynamicQris()`, `queryTransactionStatus()`, `verifyWebhookSignature()`, `requestRefund()` (opsional sesuai kapabilitas penyedia).
  - **HTTP Timeout Ketat:** Connect timeout $\le 3\text{ detik}$, request timeout $\le 10\text{ detik}$.
  - **Active Reconciliation (C-04/C-05):** Simpan merchant reference dan nominal sebelum request keluar. Jika timeout, cari percobaan asal lewat referensi tersebut. Uji kelayakan vendor mencakup kemampuan pencarian ini, waktu/status bayar, dan jalur refund atau rekonsiliasi. Tahan QR pengganti dan pesan ulang selagi hasil belum pasti.

---

## 6. Webhook Handling (`POST /api/webhooks/qris/{provider}`)

1. **Autentikasi:** Verifikasi format vendor terhadap request asli. Tolak request tidak sah tanpa membocorkan secret.
2. **Inbox durable:** Identifikasi event vendor secara stabil. Bedakan event selesai dari yang menunggu/gagal. Tulis hasil atau pekerjaan yang dapat dipulihkan sebelum ACK sesuai kontrak vendor.
3. **Rekonsiliasi tunggal:** Webhook dan query status mencocokkan merchant, order/percobaan, referensi, nominal, mata uang, waktu dan status bayar dari penyedia. Panggilan HTTP berjalan di luar lock DB. Event lama tidak menurunkan status yang sudah sah.
4. **Efek atomik:** Percobaan asal mengunci order saat diproses. Dana tepat waktu untuk order OPEN yang layak menghasilkan satu struk/pelunasan dan satu tiket utama. Dana terverifikasi pada order terminal, dana terlambat tanpa hak produksi dan penerimaan eksternal kedua masuk rekonsiliasi tanpa tiket. Mismatch ditahan untuk pemeriksaan. Refund nyata menunggu persetujuan manajer dan bukti penyelesaian.
5. **Pemberitahuan:** Broadcast status dijalankan setelah transaksi berhasil commit.

---

## 7. Logging & Monitoring (Proporsional Pilot)

- **Structured JSON Logging + `correlation_id`:** Menggunakan `Log::withContext(['correlation_id' => ...])` untuk merantai proses order $\to$ pembayaran/webhook $\to$ KDS, disertai *redaction* otomatis terhadap token QR, cookie sesi, password, dan signature secret.
- **Health Check & Alerting Ringan:** Endpoint `/up` memantau konektivitas DB, worker queue, dan Reverb; notifikasi ringan (email/Telegram) dikirim bila ada `failed_jobs` webhook atau lonjakan `5xx`.
- **Metrik Pilot di Database (`R-035`, `R-049`, `AC-066`):** Timestamp operasional (`placed_at`, `confirmed_at`, `queued_at`, `ready_at`, `delivered_at`) serta catatan waktu tampil tiket di KDS dipakai untuk memverifikasi SLA $\ge 95\%$ tiket tampil dalam $\le 3$ detik.
- **Ditunda ke Post-MVP:** Stack observabilitas terpisah (ELK/Prometheus/Grafana atau APM berbayar).
