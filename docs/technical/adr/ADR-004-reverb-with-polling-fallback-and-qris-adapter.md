# ADR-004: Laravel Reverb dengan Fallback Polling dan Adapter QRIS

- **Status:** Accepted
- **Tanggal:** 6 Desember 2026
- **Konteks Fase:** Phase 2E — Infrastructure & Integration (MVP Pilot 1 Outlet)

## Context

KopiHub memiliki target SLA pilot `AC-066` ($\ge 95\%$ tiket tampil di KDS dalam $\le 3$ detik pada koneksi normal) dan syarat ketahanan pemulihan saat jaringan terputus (`R-033`). Selain itu, penyedia pembayaran QRIS belum ditentukan karena masih menunggu hasil uji checkout di satu HP (`BL-034`, `R-024`, `R-048`).

## Decision

1. Menggunakan **Laravel Reverb + Laravel Echo** sebagai jalur push real-time utama lintas layar (KDS, POS, Delivery, Manager, Guest Tracker), **disertai mekanisme fallback polling & full state resync otomatis** (`router.reload()`) ketika koneksi WebSocket terputus atau baru pulih (`R-033`).
2. Mengisolasi seluruh integrasi payment gateway di balik antarmuka **`QrisGatewayContract`** (Adapter Pattern) dengan timeout ketat dan fungsi `queryTransactionStatus()` untuk rekonsiliasi aktif kasus meragukan (`R-038`).

Keputusan review C-04 dan C-05 mengikat satu percobaan QRIS pada referensi merchant yang disimpan sebelum request. Webhook dan query status menggunakan aksi rekonsiliasi yang sama. Timeout menahan percobaan pengganti sampai hasil asal diketahui. Uji vendor mencakup satu HP, pemulihan referensi, waktu pembayaran serta jalur refund/rekonsiliasi.

## Alternatives Considered

1. **Polling Inertia murni tanpa WebSocket (`usePoll` tiap 2–3 detik):**
   - Ditolak sebagai mekanisme utama karena rata-rata latensi lebih dekat ke batas 3 detik (`AC-066`) dan menimbulkan query berkala konstan ke PostgreSQL selama jam sibuk.
2. **Mengunci langsung SDK satu vendor QRIS ke dalam controller/service Order:**
   - Ditolak karena melanggar urutan verifikasi `BL-034`/`R-048` yang mewajibkan uji kelayakan satu HP sebelum memilih penyedia final.

## Consequences

### Positif
- Pengiriman tiket KDS dan notifikasi status berlangsung sub-detik pada kondisi normal, namun sistem tetap beroperasi aman jika WebSocket mengalami gangguan sementara.
- Pergantian penyedia QRIS setelah hasil uji `BL-034` hanya memerlukan implementasi satu class adapter baru tanpa mengubah logika order, kasir, maupun KDS.

### Negatif / Trade-off
- Membutuhkan satu proses daemon tambahan (`php artisan reverb:start`) dan konfigurasi reverse-proxy `wss://`, serta implementasi logika *reconnection resync* di frontend Vue/Inertia.
