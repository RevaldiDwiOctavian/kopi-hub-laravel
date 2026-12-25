# ADR-003: PostgreSQL sebagai Single Stateful Datastore Tanpa Redis untuk Pilot

- **Status:** Accepted
- **Tanggal:** 6 Desember 2026
- **Konteks Fase:** Phase 2E — Infrastructure & Integration (MVP Pilot 1 Outlet)

## Context

Dokumen referensi awal (PDF) mencantumkan Redis sebagai komponen wajib di samping PostgreSQL untuk menyimpan sesi QR meja, rate limiting, idempotency key, queue, dan broadcast driver Laravel Reverb. Untuk pilot pada 1 coffee shop yang di-deploy pada satu server/instance terkelola, setiap komponen infrastruktur tambahan menambah kompleksitas operasional, pemantauan, serta skenario backup & restore (`R-052`).

## Decision

Menggunakan **PostgreSQL** sebagai *single stateful datastore* untuk data relasional, `sessions`, `cache`, `rate_limiter`, dan `queue` Laravel (`database` driver), serta menjalankan **Laravel Reverb secara single-node tanpa Redis** selama fase MVP pilot 1 outlet.

Slice fondasi M1 memakai PostgreSQL mayor 18 sebagai baseline lokal dan CI. Suite database berjalan dengan role dan database khusus `kopihub_test`. Baseline provisioning pilot mengikuti mayor yang sama.

## Alternatives Considered

1. **Menggunakan PostgreSQL + Redis sejak MVP (sesuai PDF):**
   - Ditolak untuk pilot 1 outlet karena pencabutan sesi perangkat staf (`R-051`) dan penutupan sesi meja (`OQ-P1-03`) jauh lebih deterministik jika berada langsung di PostgreSQL bersama data relasionalnya, dan beban 1 kedai kopi tidak membutuhkan Redis in-memory pub/sub.

## Consequences

### Positif
- Hanya ada satu *stateful datastore* (PostgreSQL) untuk diamankan, dipantau, dibackup, dan diuji pemulihannya (`R-052`).
- Sesi tamu, sesi staf, dan antrean `failed_jobs` tetap persisten dan konsisten saat server restart.
- Jalur migrasi ke Redis di fase multi-outlet / multi-node (`BL-052`) tetap sederhana melalui perubahan konfigurasi `.env` Laravel.

### Negatif / Trade-off
- Tidak mendukung scaling horizontal multi-node untuk Reverb/WebSocket sebelum Redis diaktifkan kembali pada fase ekspansi.
