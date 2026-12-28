# KopiHub — Business Process Design (Phase 2D)

- **Status:** Disetujui oleh Product Owner (6 Desember 2026)
- **Cakupan:** MVP Pilot — 1 Outlet Coffee Shop, Dine-In Only
- **Keputusan Arsitektur Terkait:** [ADR-002 — Pemisahan Lifecycle Order, Payment, dan Kitchen dengan Partial Unique Indexes](adr/ADR-002-decoupled-order-payment-kitchen-lifecycles.md)

Sesuai `ADR-002`, KopiHub memisahkan **Order**, **Payment**, dan **Production/Delivery Ticket** agar ketiga jalur pembayaran (`QRIS_PREPAID`, `PAY_AT_OUTLET_PREPAID`, `PAY_LATER_POSTPAID`), penanganan kasus meragukan, pembatalan, refund, dan racik ulang berjalan konsisten tanpa menimbulkan *data corruption*.

---

## 1. Order Lifecycle (`orders.order_status`)

```mermaid
stateDiagram-v2
    [*] --> OPEN : Pesanan dibuat (QR / POS)
    OPEN --> COMPLETED : payment_status PAID & tiket DELIVERED
    OPEN --> EXPIRED : Tenggat Bayar di outlet/QRIS lewat tanpa bayar
    OPEN --> CANCELLED : Batal mandiri / pembatalan disetujui
    OPEN --> WRITTEN_OFF : Bad debt disetujui manajer (Bayar belakangan)
    COMPLETED --> [*]
    EXPIRED --> [*]
    CANCELLED --> [*]
    WRITTEN_OFF --> [*]
```

### Aturan Transisi & Invarian Order
- **`OPEN` $\to$ `COMPLETED`:** Terjadi otomatis ketika **kedua** syarat terpenuhi: `orders.payment_status = 'PAID'` **DAN** semua `production_tickets` aktif berstatus `delivery_status = 'DELIVERED'` (pesanan `Bayar belakangan` yang sudah selesai diantar tetap berstatus `OPEN` sampai kasir mengonfirmasi pelunasan).
- **`OPEN` $\to$ `EXPIRED`:** Khusus jalur prabayar (`PAY_AT_OUTLET_PREPAID` dan `QRIS_PREPAID`) apabila tenggat tercapai dan **tidak ada** pembayaran berstatus `IN_PROGRESS`, `NEEDS_REVIEW`, atau `CONFIRMED` (`R-038`).
- **Terminal State Bersifat Final:** `COMPLETED`, `EXPIRED`, `CANCELLED`, dan `WRITTEN_OFF` tidak pernah dibuka kembali. Aksi pesan ulang (`R-009`), batal-dan-perbaiki (`R-016`), maupun penggantian pasca-refund untuk item lebih mahal (`BLG-06`) selalu menerbitkan baris `orders` baru dengan tautan `replaced_from_order_id`.
- **Pengaman `Bayar belakangan` (`OQ-P1-02`):** Pengiriman pesanan tamu jalur `PAY_LATER_POSTPAID` memeriksa `outlets.pay_later_enabled`, `outlets.pay_later_max_amount` (dikonfigurasi manajer), serta jumlah pesanan aktif pada `guest_sessions` terkait ($\le$ `pay_later_max_active_per_session`, default `3`).

---

## 2. Payment Lifecycle (`payments.status` & `orders.payment_status`)

### Pemicu Produksi Lintas 3 Jalur (`R-037`)

| Jalur Pembayaran (`payment_flow`) | Status Awal `payments` | Pemicu Terbit Tiket KDS (`PRIMARY`) | Efek Saat Pelunasan |
| --- | --- | --- | --- |
| `QRIS_PREPAID` | `PENDING` $\to$ `IN_PROGRESS` | Webhook QRIS valid / rekonsiliasi status sukses (`CONFIRMED`). | Catat `payments`, terbit `receipts`, **buat tiket KDS** dalam 1 transaksi. |
| `PAY_AT_OUTLET_PREPAID` | `PENDING` $\to$ `IN_PROGRESS` | Konfirmasi pembayaran kasir di POS (`CONFIRMED`). | Catat `payments` (+ `cash_shift_id` jika tunai), terbit `receipts`, **buat tiket KDS**. |
| `PAY_LATER_POSTPAID` | Belum ada `CONFIRMED` (`orders.payment_status = UNPAID`) | **Langsung saat pesanan dikirim (`OPEN`)** (`D-008`). | Pelunasan sebelum pulang **hanya** mencatat `payments`, `receipts`, dan menutup order jika sudah `DELIVERED` (**tidak** membuat tiket baru). |

### Percobaan bayar, expiry, dan rekonsiliasi (C-03 sampai C-05)

Kasir menjalankan `start-payment` sebelum menerima dana. Di bawah lock pesanan, sistem memeriksa waktu server terhadap tenggat tersimpan dan menyimpan satu percobaan `IN_PROGRESS`. Percobaan baru pada atau sesudah tenggat ditolak. Bila waktu habis ketika hasil percobaan belum pasti, ubah ke `NEEDS_REVIEW` dan tahan penagihan berikutnya, pesan ulang dan penerbitan tiket prabayar. Hanya sesi POS yang membuka percobaan menerima instruksi untuk mengambil dana. Terminal lain membaca status yang sama dan dapat merekonsiliasi hasil berdasarkan bukti tanpa menerima dana kedua. Jika pemilik percobaan kehilangan akses, tunggu hasil pemeriksaan sebelum percobaan dapat dilepas atau diambil alih. Untuk tunai, catat laci ketika penerimaan dimulai dan selesaikan atau cocokkan perpindahan uang pada laci tersebut.

Untuk QRIS, simpan percobaan dan referensi merchant sebelum menghubungi penyedia. Webhook dan query masuk ke aksi keputusan yang sama. Tanggal dana dari penyedia dipakai untuk uji tenggat. Selisih identitas atau nominal tercatat untuk pemeriksaan tanpa memicu produksi.

| Kondisi terverifikasi | Hasil |
| --- | --- |
| Order `OPEN`, dana tepat waktu, identitas dan nominal cocok | Konfirmasi percobaan asal, terbitkan satu struk dan satu tiket prabayar. Kasir menyelesaikan kasus POS berdasarkan bukti penerimaan yang sudah dimulai tepat waktu. |
| Order `EXPIRED` atau `CANCELLED` menerima dana yang cocok | Catat dana di percobaan asal dan buka pemeriksaan untuk pengajuan refund dengan persetujuan manajer. Order tetap terminal, tiket tidak terbit dan pengganti tidak berubah. |
| Dana terverifikasi masuk setelah tenggat pada order `OPEN`, atau penerimaan eksternal kedua terverifikasi | Catat dana dan arahkan ke rekonsiliasi/refund. Setelah expiry pada order prabayar yang belum lunas, selesaikan status order sebagai `EXPIRED` tanpa tiket. Penerimaan kedua tidak mengganti pelunasan atau struk yang sudah ada. |
| Dana nihil terverifikasi | Resolusi `RELEASED_UNPAID` menutup percobaan. Bila tenggat sudah habis, jadikan pesanan prabayar `EXPIRED` dan izinkan pesan ulang sesuai aturan kanal. |
| Hasil masih tidak pasti | Pertahankan `NEEDS_REVIEW` hingga bukti cocok. `REFUND_REQUIRED` menandai hasil review yang menunggu jalur refund. `REFUNDED` mencatat penyelesaian dana, dengan bukti aktual. |

Pemeriksaan mencatat percobaan, bukti, keputusan, pelaku, waktu, dan referensi order asal. Bukti penerimaan dana untuk rekonsiliasi dipisahkan dari status pembayaran yang melunasi order.

Untuk POS, keputusan `REFUND_REQUIRED` menyimpan dana bersih yang terverifikasi di percobaan asal dan membuat pengajuan refund yang merujuk percobaan tersebut. Dana tunai ini masuk rekonsiliasi laci asal sebagai dana terverifikasi tanpa menambah omzet. Penutupan menunggu bila dana masih belum pasti. Persetujuan dan pencairan refund mengikuti alur TASK-031.

## 3. Kitchen Display System (KDS), Delivery & Remake Lifecycle (`production_tickets`)

Tiket produksi berjalan di dua sumbu paralel:

1. **Sumbu Produksi (`production_status`):**
   - `QUEUED` (urut FIFO berdasarkan `queued_at` `R-013`) $\to$ `BREWING` (klaim atomik oleh 1 barista `R-031`) $\to$ `READY` (seluruh item selesai diracik `R-014`).
   - **Item Bermasalah (`R-032`):** Barista menandai `ticket_items.item_issue_status = 'PROBLEM'` dengan alasan wajib. Selama masih ada item berstatus `PROBLEM`, tiket **diblokir** dari transisi ke `READY` (`409 TICKET_HAS_UNRESOLVED_ISSUE`) hingga diselesaikan melalui koreksi atau pembatalan item.
   - `QUEUED` / `BREWING` / `READY` $\to$ `CANCELLED`: Hanya lewat pembatalan yang disetujui sebelum `DELIVERED` (`R-040`).
2. **Sumbu Pengantaran (`delivery_status`):**
   - `NOT_READY` (selama produksi belum `READY`) $\to$ `WAITING_PICKUP` (otomatis saat `production_status = READY`).
   - `WAITING_PICKUP` $\to$ `DELIVERING` (klaim atomik oleh 1 staf dengan `can_deliver = true`, `R-045`).
   - `DELIVERING` $\to$ `DELIVERING` (*Handoff* ke staf pengantar lain dengan catatan di `ticket_events`, `R-045`).
   - `DELIVERING` $\to$ `WAITING_PICKUP` (*Return to Ready* dengan alasan wajib bila pelanggan belum ditemukan di meja, `R-045`).
   - `DELIVERING` $\to$ `DELIVERED` (penyerahan aktual di meja `R-015`).
3. **Racik Ulang Setelah Penyerahan (`ticket_type = 'REMAKE'`, `R-050`, `AC-067`):**
   - Kasir mengajukan `approval_requests (REMAKE)` dengan item dan alasan.
   - Setelah Manajer menyetujui lewat **Remote Approval** (`OQ-P1-04`), sistem membuat tiket baru bertipe `REMAKE` tertaut ke `parent_ticket_id` (mendukung sebagian item).
   - Tagihan dan `payments` pesanan asal **tidak berubah**.

---

## 4. Matriks Pembatalan, Koreksi & Penutupan Kerugian (`R-016`–`R-018`, `R-039`–`R-040`, `BLG-06`)

| Kondisi Pesanan | Mekanisme yang Diizinkan | Efek ke Tiket & Finansial |
| --- | --- | --- |
| **Bayar di outlet, belum bayar, tanpa `IN_PROGRESS`/`NEEDS_REVIEW`** | Batal mandiri oleh tamu di HP (`R-016`) | `orders.order_status = 'CANCELLED'`; keranjang disalin agar tamu bisa perbaiki & kirim ulang. |
| **Tiket di bar, sebelum `BREWING`, harga SAMA** | Koreksi langsung oleh staf atas persetujuan pelanggan (`R-017`) | Tiket yang sama diperbarui (`order_revisions`); tanpa perubahan nominal tagihan. |
| **Tiket di bar, sudah `BREWING` ATAU beda harga (`Bayar belakangan` / belum lunas)** | Wajib **Remote Approval** Manajer (`R-017`, `R-039`, `OQ-P1-04`) | Hitung ulang subtotal/pajak/pembulatan pada tagihan terbuka; update tiket KDS. |
| **Pesanan lunas, koreksi ke item lebih mahal sebelum penyerahan (BLG-06, C-01)** | Pembatalan dan refund penuh dengan persetujuan manajer. Jika sedang diantar, tunggu konfirmasi penarikan (C-06). | Setelah refund selesai, pelanggan meninjau harga dan ketersediaan serta mengonfirmasi satu pengganti tertaut `replaced_from_order_id`. Pengganti memiliki kode, pembayaran dan tiket sendiri. |
| **Pesanan lunas, koreksi ke opsi lebih murah sebelum penyerahan** | Manajer menyetujui perubahan dan nominal refund selisih sesuai keputusan PO. Pencairan menunggu konfirmasi penarikan jika tiket sedang diantar. | Pesanan, tiket dan pelunasan asal dipertahankan. Perubahan tercatat di revisi dan refund tertaut ke pembayaran asal. |
| **Pembatalan penuh/sebagian sebelum penyerahan, sudah lunas atau tagihan terbuka** | Persetujuan manajer. Saat `DELIVERING`, pembatalan efektif setelah pengantar mengonfirmasi penarikan. | Revisi tiket dan tagihan. Untuk order lunas, refund mengikuti item tertarik. Pembatalan seluruh item menghentikan tiket dan menutup order asal. |
| **Pesanan `Bayar belakangan` dibatalkan sebelum `DELIVERED`** | Wajib **Remote Approval** Manajer (`R-018`) | Tiket dihentikan; tagihan ditutup sebagai `CANCELLED` dengan refund `Rp0`. |
| **Pelanggan pergi setelah pesanan `DELIVERED` & tagihan belum lunas (`D-015`, `R-040`)** | Kasir ajukan **Kerugian** (*Bad Debt Write-Off*) dengan alasan wajib $\to$ **Remote Approval** Manajer | Tagihan ditutup sebagai `WRITTEN_OFF`, dicatat di `bad_debt_write_offs` (`Rp0` penerimaan kas). **Dilarang** lewat jalur pembatalan/refund. |

### Pembatalan dalam pengantaran (C-06)

Saat persetujuan tercatat untuk tiket `DELIVERING`, tandai pembatalan menunggu konfirmasi pengantar dan tampilkan perintah hentikan penyerahan. Pengantar aktif memilih **Item ditarik** bila belum diserahkan, atau **Sudah diserahkan** bila penyerahan fisik terjadi lebih dahulu. Keputusan menggunakan lock pesanan/tiket, pengantar aktif dan versi tujuan/tiket. Perubahan pengantar atau tujuan wajib dimuat ulang.

- **Item ditarik:** catat bukti dan waktu, batalkan/revisi item, lalu buka pencairan yang disetujui. Pembatalan sebagian menghapus item yang ditarik dari tiket aktif dan mengembalikan sisa tiket ke `WAITING_PICKUP`. Pembatalan penuh menghentikan tiket.
- **Sudah diserahkan:** catat penyerahan aktual melalui aksi penyelesaian. Tutup jalur pembatalan prapenyerahan dan lepaskan kuota refund yang terkait dengan pembatalan tersebut. Selama penarikan tertunda, aksi penyerahan biasa tidak menggantikan aksi penyelesaian ini.

---

## 5. Refund Lifecycle (C-01, C-02, C-04, C-06)

1. Kasir mengajukan refund dengan alasan, nominal, percobaan sumber dan bukti dana. Untuk pembatalan item, target item dan versi pesanan ikut disimpan. Manajer yang berbeda dari pengaju menyetujui atau menolak.
2. Persetujuan mengunci order dan memeriksa ulang bukti dana, status, harga dan item. Kuota tersedia adalah dana terverifikasi pada pembayaran sumber dikurangi komitmen refund aktif dan refund selesai. Persetujuan menyimpan komitmen sekali. Jika menunggu penarikan, status `WAITING_WITHDRAWAL` menahan pencairan. Saat penarikan berhasil, pindah ke `APPROVED_PENDING_DISBURSEMENT`. Jika sudah diserahkan, batalkan komitmen dengan `VOIDED`. Perubahan nilai/material setelah persetujuan memerlukan pemeriksaan dan persetujuan ulang.
3. Sebelum perpindahan dana, kasir mencatat mulai pencairan dengan identitas aksi. Pencairan tunai mengikat shift `OPEN` aktual. Percobaan masuk `DISBURSEMENT_IN_PROGRESS`. Setelah bukti penyerahan tunai atau bukti reversal/transfer cocok, catat `COMPLETED` sekali. Jika hasil tidak pasti, pindah ke `DISBURSEMENT_NEEDS_REVIEW` dan tahan pencairan ulang sampai bukti dicocokkan. Bila dana terbukti belum berpindah, kasus kembali siap dicairkan.
4. Untuk refund penuh atas pelunasan asal, ringkasan pembayaran menjadi `REFUND_PENDING` hingga `REFUNDED` setelah selesai. Refund atas penerimaan eksternal yang terpisah tidak mengganti status pelunasan order. Refund yang belum mulai cair masuk serah terima. Ketidakpastian tunai yang terikat pada laci aktif menahan penutupan laci.
5. Refund penuh yang selesai untuk koreksi kenaikan harga membuka satu pengganti C-01. Kode, pembayaran dan tiket baru mengikuti checkout setelah pelanggan mengonfirmasi harga dan ketersediaan terkini.

## 6. Inventory Lifecycle — Batas MVP vs Post-MVP Hook (`K-01`, `D-018`, `D-019`)

- **MVP Pilot:** Ketersediaan menggunakan siklus manual 2-status (`AVAILABLE` $\leftrightarrow$ `OUT_OF_STOCK`) pada `products.is_available` dan `modifier_options.is_available` (`D-018`, `R-001`–`R-002`). Jika seluruh opsi pada sebuah `modifier_group` wajib berstatus habis, sistem otomatis memblokir pemesanan produk terkait hingga minimal satu opsi dibuka kembali (`R-002`).
- **Post-MVP Hook (Tidak Diimplementasikan di MVP):** Fase pasca-MVP (`R-056`–`R-057`) akan memasang siklus stok `RESERVED` (checkout) $\to$ `CONSUMED` (saat `BREWING`) atau `RELEASED` (batal/kedaluwarsa sebelum racik) melalui `ItemAvailabilityChecker` dan event `TicketBrewingStarted`.

---

## 7. Invarian Anti-Data-Corruption

1. **Tepat Satu Tiket Utama:** Pembayaran ulang, reload KDS, maupun pelunasan Bayar belakangan tidak pernah menciptakan tiket `PRIMARY` kedua.
2. **Tepat Satu Pembayaran Lunas:** Partial unique index + `lockForUpdate()` menjamin dua terminal atau retry webhook selalu menghasilkan satu `CONFIRMED` payment dan satu `receipts`.
3. **Konservasi Nilai Finansial:** Total `refunds` untuk satu `order` tidak boleh melebihi nominal `payments` yang `CONFIRMED`; satu `order` tidak pernah sekaligus memiliki `CONFIRMED` payment dan `bad_debt_write_offs`.
4. **Larangan Self-Approval:** Pengaju dan penyetuju pada `approval_requests` wajib akun staf berbeda di aplikasi dan constraint DB (`R-046`).
5. **Keterlacakan Shift Laci Aktual:** Pemasukan tunai dan pengeluaran refund tunai selalu menempel pada `cash_shift_id` yang aktif pada saat uang fisik berpindah tangan (`R-042`).
