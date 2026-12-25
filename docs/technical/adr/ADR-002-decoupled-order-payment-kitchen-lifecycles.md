# ADR-002: Pemisahan Lifecycle Order, Payment, dan Kitchen dengan Partial Unique Indexes

- **Status:** Accepted
- **Tanggal:** 6 Desember 2026
- **Konteks Fase:** Phase 2B — Database Design (MVP Pilot 1 Outlet)

## Context

Dokumen referensi awal (PDF) menggunakan satu kolom `orders.status` (`PENDING_PAYMENT` $\to$ `PAID` $\to$ `PREPARING` $\to$ `READY` $\to$ `COMPLETED`). Namun keputusan Product Discovery memasukkan jalur **Bayar belakangan** (`D-008`, `D-012`) ke MVP, di mana minuman diracik dan bahkan diserahkan ke meja sementara tagihan masih terbuka, serta menambahkan alur pengantaran ke meja (`R-015`, `R-045`), racik ulang sebagian item (`R-050`), dan pemisahan pembayaran meragukan (`R-038`).

## Decision

1. Memisahkan status ke dalam tiga sumbu independen:
   - **`orders.order_status`** & **`orders.payment_status`** (domain `Ordering` / `Payment`)
   - **`production_tickets.production_status`** & **`production_tickets.delivery_status`** (domain `Kitchen`)
2. Menegakkan invarian bisnis kritis di level PostgreSQL melalui **Partial Unique Indexes** (antara lain maksimal 1 `CONFIRMED` payment per order, maksimal 1 `PRIMARY` production ticket per order, maksimal 1 shift `OPEN` per laci, dan keunikan `short_code` untuk order aktif lintas shift).

Keputusan review C-01 sampai C-06 menambah pemisahan antara pelunasan order, dana untuk rekonsiliasi dan komitmen refund. Mutasi yang saling bersaing mengunci order yang sama. Bila diperlukan, lock shift diambil setelah order dan lock tiket mengikuti order untuk aksi pengantaran. Dana eksternal pada order terminal tidak membuka order kembali. Pembatalan saat sedang diantar menunggu hasil dari pengantar aktif.

## Alternatives Considered

1. **Menggunakan FSM Tunggal `orders.status` seperti PDF Referensi:**
   - Ditolak karena tidak dapat merepresentasikan pesanan Bayar belakangan yang sudah selesai diantar namun belum dibayar, maupun kondisi racik ulang dan pembayaran tertunda (`NEEDS_REVIEW`).
2. **Validasi Konkurensi Hanya di Level Aplikasi PHP (tanpa Partial Unique Index):**
   - Ditolak karena tetap menyisakan celah *race condition* pada webhook paralel, ketukan ganda di dua terminal kasir, atau bentrok *short_code* lintas shift.

## Consequences

### Positif
- Mendukung ketiga alur pembayaran pilot (`QRIS`, `Bayar di outlet`, `Bayar belakangan`) secara seragam tanpa status kombinasi yang meledak.
- Pelunasan Bayar belakangan secara struktural mustahil memicu pembuatan tiket produksi baru.
- Data integrity dijamin oleh PostgreSQL meskipun terjadi retry jaringan atau eksekusi konkuren.

### Negatif / Trade-off
- Query tampilan ringkasan order/POS perlu menggabungkan state dari `orders`, `payments`, dan `production_tickets`, serta kode migrasi menjadi spesifik terhadap sintaks *partial index* PostgreSQL.
