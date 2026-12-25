# ADR-001: Modular Monolith dengan Laravel 13 dan Inertia v3

- **Status:** Accepted
- **Tanggal:** 6 Desember 2026
- **Konteks Fase:** Phase 2A — System Architecture (MVP Pilot 1 Outlet)

## Context

KopiHub harus mengoordinasikan alur operasional real-time di satu kedai kopi pilot: pemesanan QR tamu, konfirmasi pembayaran (QRIS dan kasir), penerbitan tiket KDS barista dalam $\le 3$ detik (`AC-066`), manajemen pengantaran ke meja, rekonsiliasi shift laci kasir, serta antrean persetujuan manajer. Repository aplikasi telah tersedia dalam bentuk skeleton **Laravel 13 + Inertia.js v3 + Vue 3 + Tailwind CSS v4 + Laravel Wayfinder**.

## Decision

Membangun KopiHub sebagai **Modular Monolith** di dalam satu aplikasi Laravel 13 dengan pemisahan domain eksplisit di `app/Domains/*` (`Outlet`, `Catalog`, `Ordering`, `Payment`, `Kitchen`, `Shift`, `Identity`, `Reporting`) dan antarmuka berbasis **Inertia.js v3 + Vue 3**, serta membatasi endpoint stateless API (`routes/api.php`) hanya untuk integrasi webhook eksternal (QRIS).

Cetak QR meja M1 memakai BaconQrCode untuk menghasilkan SVG di server. Token meja tetap berada di KopiHub selama pembuatan gambar. Product Owner menyetujui penambahan dependency ini.

## Alternatives Considered

1. **Microservices (Order Service, Payment Service, KDS Service terpisah):**
   - Ditolak untuk MVP pilot karena transaksi kritis (`Payment` + `Kitchen` + `Shift`) menuntut konsistensi ACID langsung. Microservices menambah kompleksitas *distributed transaction* (Outbox/Saga), overhead jaringan internal yang berisiko terhadap SLA tiket $\le 3$ detik, serta beban deployment dan observabilitas bagi tim kecil.
2. **Backend REST API terpisah + Standalone Vue SPA:**
   - Ditolak karena menduplikasi lapisan kontrak serialisasi, autentikasi token SPA, dan proteksi CSRF yang sudah diselesaikan langsung oleh Inertia v3 + Wayfinder yang terpasang di repository.

## Consequences

### Positif
- **Transaksi Atomik Sederhana:** `DB::transaction()` menjamin pembayaran, pencatatan shift, dan penerbitan tiket KDS berhasil atau gagal bersama tanpa inkonsistensi.
- **Kecepatan Pengembangan & Latensi Rendah:** Panggilan antar-domain berjalan *in-process*; broadcast WebSocket dipicu lewat `ShouldDispatchAfterCommit` sehingga cepat dan aman dari data *rollback*.
- **Siap Diekstrak di Masa Depan:** Pemisahan `Actions/`, `Contracts/`, dan larangan *cross-domain direct writes* menjaga batas domain tetap bersih bila skala multi-outlet kelak memerlukan pemisahan layanan.

### Negatif / Trade-off
- Seluruh domain terikat pada satu siklus deployment dan satu runtime PHP/database. Disiplin kode (tidak memotong langsung ke model domain lain) harus dijaga melalui code review dan arsitektur tes.
