# KopiHub — Independent Technical Review

**10 Desember 2026 · Part 1 · MVP pilot satu coffee shop, dine-in**

**Pembaruan Part 2:** hasil terkini berada di [Readiness review H-01 dan H-12](#14-readiness-review-ulang--h-01-dan-h-12). Bagian 1–12 mencatat kondisi saat review awal.

## 1. Executive Summary

**NO-GO untuk memulai implementasi MVP.** Product Vision dan pendekatan modular monolith layak untuk satu outlet. Enam blocker masih memengaruhi hasil pembayaran, pembatalan, pengantaran atau refund. Sebagiannya memerlukan keputusan perilaku dari Product Owner sebelum skema dan acceptance criteria bisa dikunci.

| CRITICAL | HIGH | MEDIUM | LOW |
| ---: | ---: | ---: | ---: |
| 6 | 12 | 6 | 1 |

Review ini menilai desain dan source secara statis. Repositori masih berupa starter Laravel. Bukti operasi POS, KDS, gateway, dan PostgreSQL perlu dikumpulkan pada fase pelaksanaan yang berwenang.

## 2. Documentation Review

Review mencakup kedua dokumen produk, tujuh dokumen desain teknis beserta ADR-001 hingga ADR-004, dua dokumen planning, PDF referensi 10 halaman, AGENTS.md, serta route, bootstrap, model, migration, Vue/Inertia, manifest paket, konfigurasi, CI dan tes starter. Keputusan eksplisit PO menetapkan scope produk. Source aktual menunjukkan apa yang sudah tersedia. [Discovery](../product/product-discovery.md) · [Review Gemini](../product/product-discovery-review.md) · [AGENTS.md](../../AGENTS.md)

| Rancangan awal dalam PDF | Baseline pilot yang berlaku |
| --- | --- |
| Hlm. 4, 6, 8 · Pemotongan stok berbasis BOM saat pembayaran | Ketersediaan menu dan opsi diubah manual. Cadangan, konsumsi, BOM dan HPP masuk setelah MVP. |
| Hlm. 6 · Satu status order dengan pembayaran sebelum racikan | Pisahkan order, pembayaran, produksi dan pengantaran. Bayar belakangan masuk produksi saat submit. |
| Hlm. 3, 7 · Open bill, split bill dan takeaway | Dine-in, satu tagihan per pesanan, dan antar ke meja. Gabung/bagi tagihan dan takeaway masuk fase lanjutan. |
| Hlm. 2, 9 · Redis untuk sesi dan queue | PostgreSQL untuk data operasional, sesi dan queue, serta Reverb satu node dengan fallback polling. |

[PDF awal](<../reference/KopiHub — Dokumen Arsitektur, Spesifikasi Teknis & PRD (1).pdf>) · [Resolusi konflik Gemini](../product/product-discovery-review.md#L26) · [ADR-003](../technical/adr/ADR-003-postgresql-single-datastore-without-redis-for-pilot.md)

### H-01 · HIGH · Daftar task lengkap secara jumlah, tetapi milestone belum dapat ditutup sesuai urutannya

**Masalah dan dampak.** M1 memasukkan TASK-006 yang sudah menjanjikan siaran status, sedangkan Reverb TASK-026 ada di M2. TASK-023 di M2 meminta bukti tiga pemicu tiket, sementara pembayaran baru lengkap di M4. M4 mewajibkan tiga resolusi pemeriksaan, sementara refund lengkap baru ada di M5. TASK-039 melewatkan TASK-035 dari dependensi eksplisit. Pengambilalihan tiket saat akun/perangkat hilang (FR-066/AC-068) belum terpetakan sebagai aksi tuntas pada TASK-003/025. Slice dapat dinyatakan selesai tanpa memenuhi ketergantungan atau acceptance operasional. [Backlog](../planning/mvp-backlog.md#L24) · [Gerbang TASK-039](../planning/mvp-backlog.md#L149) · [Roadmap](../planning/implementation-roadmap.md#L22) · [AC-068](../product/product-discovery.md#L699)

**Rekomendasi.** Petakan FR/AC ke task, milestone dan bukti. Pisahkan uji action M2 dari penerimaan tiga alur terintegrasi M4. Beri pemilik dan gerbang yang benar untuk resolusi refund, takeover dan laporan. **Perubahan** Technical design dan planning.

### M-01 · MEDIUM · Persetujuan inventory terbaru belum tercatat

**Masalah dan dampak.** R-092–R-095 masih berstatus usulan di discovery, review Gemini, backlog dan roadmap, setelah PO menyetujuinya untuk setelah MVP. Fase lanjutan dapat melewatkan perlindungan cadangan batch, batas efektif wadah untuk FEFO, nota kredit pemasok dan syarat pengesahan aktivasi otomatis. [Discovery](../product/product-discovery.md#L135) · [Review Gemini](../product/product-discovery-review.md#L51) · [Backlog](../planning/mvp-backlog.md#L156) · [Roadmap](../planning/implementation-roadmap.md#L136)

**Rekomendasi.** Setelah persetujuan perubahan dokumen, catat keputusan yang sudah diambil, turunkan empat item dan AC setelah MVP, lalu sinkronkan status review. **Perubahan** Dokumentasi produk dan planning.

## 3. Product Requirement Review

Visi mengurangi antrean kasir selaras dengan QR di meja, QRIS dari HP dan tiket otomatis. Story pelanggan dan kasir mencakup tujuan utama, pelunasan per pesanan, serta Bayar belakangan. FR-052/AC-054 mengikat tiga pemicu. Ketersediaan manual, pengantaran ke meja, dan pemisahan perubahan finansial dari progres racikan mendukung pilot satu outlet. [Vision](../product/product-discovery.md#L190) · [Scope](../product/product-discovery.md#L260) · [Stories](../product/product-discovery.md#L423)

### C-01 · CRITICAL · Koreksi pesanan lunas punya dua hasil finansial

**Masalah dan dampak.** FR-054 meminta tambahan pembayaran untuk pengganti lebih mahal. Keputusan BLG-06 menetapkan batal/refund pesanan asal dan buat order baru. Desain hanya mengizinkan satu pembayaran terkonfirmasi. AC-056 menguji pengurangan harga, sehingga konflik kenaikan tetap terbuka. POS, KDS, struk dan laporan bisa mengikuti aturan berbeda. [FR-054](../product/product-discovery.md#L367) · [BLG-06](../product/product-discovery-review.md#L50) · [Proses](../technical/business-process-design.md#L76) · [AC-056](../product/product-discovery.md#L675)

**Rekomendasi.** Selaraskan SRS, story, backlog dan AC dengan BLG-06. Putuskan kapan order pengganti dapat dibuat, termasuk saat refund masih tertunda atau pembelian pengganti gagal. Uji tautan dan hasil finansial kedua order. **Perubahan** Requirement dan technical design.

### H-02 · HIGH · Checkout belum membawa pembanding harga yang disetujui

**Masalah dan dampak.** POST /orders hanya berisi produk, opsi dan jumlah. Server bisa menghitung harga terbaru tetapi tidak punya pembanding yang menunjukkan apa yang pelanggan lihat. AC-034/058 mewajibkan konfirmasi ulang bila terjadi perubahan. [Checkout API](../technical/api-contract.md#L105) · [AC-034](../product/product-discovery.md#L631) · [AC-058](../product/product-discovery.md#L679)

**Rekomendasi.** Bawa versi penawaran yang terikat pada isi keranjang dan tarif. Hitung ulang di server, validasi saat penerimaan, tampilkan perubahan dan minta persetujuan ulang. POS dan HP berbagi guard meja, produk aktif, keanggotaan opsi, pilihan wajib, batas kuantitas dan catatan. **Perubahan** Technical design dan AC.

### H-03 · HIGH · Batas Bayar belakangan belum punya definisi konsisten

**Masalah dan dampak.** Batas nominal dan jumlah per sesi belum mendefinisikan order mana yang dihitung, arti max amount kosong, efek rescan, atau serialisasi submit. Dua request bisa lolos batas yang sama. Sesi per perangkat juga berbeda dari batas kolektif per meja. [OQ-P1-02](../product/product-discovery-review.md#L45) · [Proses order](../technical/business-process-design.md#L26) · [Sesi](../technical/database-design.md#L98)

**Rekomendasi.** Definisikan limit per sesi sesuai keputusan, kondisi tagihan yang dihitung, default dan efek rescan. Cek dan buat order dalam transaksi yang mengunci sesi. Tampilkan paparan tagihan terbuka per meja untuk tindak lanjut kasir. **Perubahan** Klarifikasi requirement dan technical design.

### M-02 · MEDIUM · Ukuran dampak bisnis belum bisa dibandingkan konsisten

**Masalah dan dampak.** Baseline dan median antrean disebut, tetapi definisi sampel, jam pembanding, pembayaran ketika pelanggan hendak pulang, dan penyebut proporsi pembayaran dari meja belum operasional. Perbaikan dapat terlihat meski antrean hanya berpindah waktu. [FR-064](../product/product-discovery.md#L377) · [AC-066](../product/product-discovery.md#L695) · [TASK-036](../planning/mvp-backlog.md#L135)

**Rekomendasi.** Catat pengamatan per periode sebanding, jumlah sampel dan pembayaran per jalur. Tetapkan target bisnis bersama PO setelah baseline tersedia. **Perubahan** AC dan planning.

### L-01 · LOW · Story QRIS dan persona staf perlu dipertegas

**Masalah dan dampak.** US-003 mencampur QRIS pilot dengan VA lanjutan. Tugas manajer dan staf antar lebih lengkap di SRS dan RBAC daripada persona. Pemetaan story dan skenario latihan dapat memakai batas fase yang berbeda. [Persona](../product/product-discovery.md#L300) · [US-003](../product/product-discovery.md#L427)

**Rekomendasi.** Pisahkan story QRIS dan VA sesuai fase dan ringkas tanggung jawab operasional manajer dan pengantar. **Perubahan** Dokumentasi requirement.

## 4. Architecture Review

Satu aplikasi Laravel/Inertia dan satu PostgreSQL mendukung transaksi lintas domain. Reverb satu node menjaga jalur push dengan fallback. Simpan aksi bisnis secara sinkron, lalu gunakan event setelah commit untuk memberi tahu layar. Redis multi-node, microservices, platform integrasi banyak gateway, dan framework workflow generik menambah beban di luar kebutuhan pilot. [Arsitektur](../technical/architecture.md#L10) · [ADR-001](../technical/adr/ADR-001-modular-monolith-laravel-inertia.md) · [ADR-004](../technical/adr/ADR-004-reverb-with-polling-fallback-and-qris-adapter.md)

### H-04 · HIGH · Pemilik transaksi lintas modul belum eksplisit

**Masalah dan dampak.** Ordering menyimpan ringkasan, Payment memicu Kitchen, Kitchen mengantar dan menutup order, Shift menangani write-off, dan Identity menjalankan keputusan approval. Belum ada satu boundary dan urutan lock untuk aksi gabungan. Ini membuka jalan bagi deadlock dan ringkasan status yang tertinggal. [Batas modul](../technical/architecture.md#L61) · [Transaksi](../technical/database-design.md#L174)

**Rekomendasi.** Tetapkan action aplikasi untuk place, confirm, deliver, approve dan close. Gunakan action domain pemilik dalam satu transaksi, urutan lock yang konsisten dan retry terbatas. Panggilan HTTP gateway berada di luar lock DB. Reporting membaca data tanpa memutasi state operasional. **Perubahan** Technical design.

### H-05 · HIGH · Respons mutasi Inertia dan JSON bercampur

**Masalah dan dampak.** Submit sukses memakai redirect Inertia. Konflik didefinisikan sebagai JSON 409 atau error bag dan validasi sebagai 422, tanpa pilihan transport per operasi. Klien dapat menampilkan error generik ketika perlu meminta konfirmasi ulang. [API `3–5](../technical/api-contract.md#L103) · [Validasi Inertia v3](https://laravel.com/inertia/docs/validation)

**Rekomendasi.** Tetapkan request, response, redirect, bentuk error, retry dan pemilik izin per endpoint. Gunakan redirect/flash atau error bag untuk form Inertia. Pakai request JSON eksplisit untuk operasi yang memakai 409/422 JSON. Sertakan bentuk payload tindakan finance, approval dan pengantaran. **Perubahan** Technical design.

### M-03 · MEDIUM · Layar bisa terlihat tersambung ketika tiket tertahan

**Masalah dan dampak.** Fallback dipicu status socket, padahal worker dapat gagal atau tertunda saat koneksi Reverb masih aktif. Endpoint /up saat ini adalah rute health starter yang belum menunjukkan kesiapan worker, scheduler atau Reverb. [Infrastruktur](../technical/infrastructure.md#L30) · [Monitoring](../technical/infrastructure.md#L77) · [Bootstrap](../../bootstrap/app.php#L10)

**Rekomendasi.** Muat state dari DB saat reconnect, dan lakukan refresh berkala ringan saat socket sehat. Pantau umur job, scheduler dan koneksi Reverb. Uji event yang hilang pada socket aktif dan backoff saat layanan putus. **Perubahan** Technical design.

## 5. Database Review

### C-02 · CRITICAL · Mutasi uang belum dilindungi dari race lintas operasi

**Masalah dan dampak.** Row lock order ditetapkan untuk confirm. Belum ada protokol bersama untuk dua approval refund, pencairan ulang, pelunasan melawan write-off, atau penutupan laci saat ada mutasi. Dua refund yang masing-masing sah dapat melebihi dana asal. Kas dapat tercatat pada shift yang sudah ditutup atau tagihan lunas ikut ditutup sebagai rugi. [Refund](../technical/business-process-design.md#L90) · [Invarian](../technical/business-process-design.md#L111) · [Locking](../technical/database-design.md#L174)

**Rekomendasi.** Validasi semua operasi yang bersaing di bawah lock order yang sama. Kuota refund memperhitungkan yang sudah cair dan yang disetujui menunggu cair. Tutup laci, pembayaran/refund tunai dan mutasi kas harus membaca dan mengunci shift yang sama sesuai urutan lock. Jadikan pencairan idempoten dengan identitas aksi dan bukti aktual. **Perubahan** Technical design, constraint dan AC.

### H-06 · HIGH · FK individual tidak mengikat konsistensi relasi finansial

**Masalah dan dampak.** Refund dan receipt membawa FK order/payment terpisah. Ticket item merujuk tiket dan order item secara terpisah. Approval dan shift juga belum mengikat kesamaan outlet, order atau tipe aksi. ERD menyebut satu receipt per order, tetapi constraint yang didokumentasikan hanya mencakup nomor struk. Record yang salah pasang bisa tetap memenuhi FK individual. [ERD](../technical/database-design.md#L21) · [Payment dan Kitchen](../technical/database-design.md#L115) · [Constraint](../technical/database-design.md#L151)

**Rekomendasi.** Turunkan identifier dari relasi sumber bila memungkinkan atau tambahkan FK yang menjamin kesamaan. Tegakkan unique receipt per order, satu efek per approval yang relevan, check jumlah/status/kolom kondisional, dan penghapusan yang melindungi riwayat. Selaraskan kardinalitas opsional untuk POS walk-in dan pembayaran nontunai. Terapkan invarian lintas baris dengan transaksi atau constraint yang sesuai. **Perubahan** Technical design. [PostgreSQL Constraints](https://www.postgresql.org/docs/current/ddl-constraints.html)

### H-07 · HIGH · Scope idempotensi dan kode singkat belum mencakup semua pemilik aksi

**Masalah dan dampak.** Key DB order dicakup per outlet, butuh pemilik dan isi request untuk membedakan retry dari payload baru. Reorder dari kasir dan HP punya rute berbeda. Kode singkat unik saat OPEN, padahal kasus terlambat pada order terminal masih bisa dicari di POS. Ini berisiko membuat pengganti ganda atau menampilkan transaksi yang salah. [API headers](../technical/api-contract.md#L15) · [Index](../technical/database-design.md#L153) · [AC-060](../product/product-discovery.md#L683)

**Rekomendasi.** Lingkupi key pada aktor/sesi dan operasi. Ikat fingerprint payload dan hasil dalam commit yang sama. Terapkan invarian satu order pengganti asal terlepas dari key. Tetapkan penanda pembeda wajib untuk rekonsiliasi kode historis dan kode aktif. **Perubahan** Technical design.

### M-04 · MEDIUM · Rumus uang dan indeks kerja perlu dirinci

**Masalah dan dampak.** Kolom bps/mode pembulatan belum menentukan dasar pajak, urutan pembulatan dan alokasi refund parsial. Kolom nomor struk muncul di order dan receipt. Indeks utama belum dipetakan terhadap query delivery, review dan rekonsiliasi shift yang akan sering dibaca. [Uang](../technical/database-design.md#L10) · [Indeks](../technical/database-design.md#L166) · [AC-064](../product/product-discovery.md#L691)

**Rekomendasi.** Kunci contoh angka outlet untuk dasar pajak, biaya, pembulatan, total nol dan refund parsial. Tetapkan satu sumber nomor struk dan alokasikan atomik. Gunakan urutan FIFO stabil dan pilih indeks setelah memeriksa query aktual. **Perubahan** Klarifikasi requirement harga dan technical design.

## 6. Business Logic Review

### C-03 · CRITICAL · POS tidak punya aksi untuk mulai menerima pembayaran sebelum tenggat

**Masalah dan dampak.** FR-053 mengharuskan pencatatan IN_PROGRESS saat kasir mulai menerima. API hanya mendefinisikan confirm sesudah penerimaan. Job expiry melewati attempt aktif tanpa transisi yang jelas jika terminal berhenti sebelum konfirmasi. Kasir dapat menerima pukul 12.14.59, order kedaluwarsa, dan pelanggan ditagih lagi. [FR-053](../product/product-discovery.md#L366) · [AC-055](../product/product-discovery.md#L673) · [POS API](../technical/api-contract.md#L37) · [Expiry](../technical/database-design.md#L181)

**Rekomendasi.** Definisikan start sebelum kasir menerima uang/menjalankan EDC, identitas attempt, timeout dan jalur pemeriksaan. Lock order untuk start, confirm, extend, expiry, cancel dan reorder. Hitung perpanjangan dari terbit kode untuk jalur Bayar di outlet yang masih memenuhi syarat. Evaluasi durasi default pada saat pembuatan order baru dan pertahankan tenggat yang sudah ditampilkan. **Perubahan** Technical design dan AC.

### C-04 · CRITICAL · Dana QRIS terlambat tidak punya hasil deterministis pada order terminal

**Masalah dan dampak.** EXPIRED/CANCELLED final, sementara settlement terlambat masuk NEEDS_REVIEW. Resolusi CONFIRMED_PAID boleh membuat tiket jika “layak disiapkan” tanpa aturan ketika order terminal sudah punya pengganti atau pelanggan pergi. Dana dapat hilang dari rekap atau produksi berlangsung dua kali. [Lifecycle](../technical/business-process-design.md#L26) · [Webhook](../technical/infrastructure.md#L67) · [AC-055](../product/product-discovery.md#L673)

**Rekomendasi.** Sepakati hasil berdasarkan state order/attempt, waktu bayar penyedia, dana aktual dan order pengganti. Usulan review adalah mencatat penerimaan pada transaksi asal sambil mempertahankan finalitas order. Kasus terminal diarahkan ke penyelesaian dana terkontrol. Produksi hanya dari order operasional yang sah. Tentukan status pelanggan, bukti keuangan, pembatasan reorder, dan kapan refund dapat diselesaikan. **Perubahan** Requirement dan technical design.

### C-05 · CRITICAL · QRIS belum mengunci identitas attempt dan pemulihan saat timeout

**Masalah dan dampak.** Kontrak menyebut signature dan inbox, tetapi belum menetapkan referensi merchant persisten sebelum request keluar, satu QR yang masih dapat dibayar, pencocokan merchant/order/nominal/mata uang, dan urutan status query serta webhook. Dua pesan berbeda dapat membawa status transaksi yang sama. Timeout dapat menghasilkan QR kedua saat penyedia sudah menerima request pertama. [Kontrak QRIS](../technical/api-contract.md#L28) · [Payment/inbox](../technical/database-design.md#L115) · [Integrasi](../technical/infrastructure.md#L57)

**Rekomendasi.** Simpan attempt dan referensi sebelum outbound HTTP. Rekonsiliasi attempt tak pasti sebelum membuka QR baru. Satukan pemrosesan query/webhook dengan verifikasi vendor pada request asli, pencocokan atribut finansial dan aturan status monoton. Bedakan event selesai dari pending/gagal serta ACK setelah data aman sesuai kontrak provider. Dana eksternal kedua masuk rekonsiliasi tersendiri tanpa memicu pelunasan/tiket kedua. **Perubahan** Technical design dan kontrak adapter terpilih.

### C-06 · CRITICAL · Pembatalan dan pengantaran bisa saling mendahului

**Masalah dan dampak.** Pembatalan bisa disetujui sampai sebelum DELIVERED, termasuk saat minuman dibawa. Delivery, move-table, handoff dan approval bisa berjalan pada tiket yang sama. Conditional update baru dijelaskan untuk claim. Minuman dapat diserahkan saat refund sudah disetujui, atau diarahkan ke tujuan lama. [Proses KDS](../technical/business-process-design.md#L55) · [Matriks pembatalan](../technical/business-process-design.md#L76) · [AC-057](../product/product-discovery.md#L677) · [AC-062](../product/product-discovery.md#L687)

**Rekomendasi.** Tetapkan aturan operasional ketika minuman sedang dibawa, termasuk pengakuan instruksi berhenti dan dampak pembatalan parsial. Validasi ulang state, versi, pengantar dan tujuan saat aksi dieksekusi. Kunci perubahan yang bersaing dalam boundary sama dan uji kedua urutan race. **Perubahan** Requirement dan technical design.

### H-08 · HIGH · Koreksi item dan REMAKE belum tegas terhadap penutupan order

**Masalah dan dampak.** Order menunggu semua tiket aktif diantar, sedangkan REMAKE dapat dibuat setelah penyerahan. Belum ada aturan jika Bayar belakangan dilunasi selama remake berjalan. Flag PROBLEM juga belum punya transisi resolusi yang eksplisit ketika item direvisi/dibatalkan. Order dapat macet atau tiket menjadi READY terlalu cepat. [Order completion](../technical/business-process-design.md#L26) · [KDS/remake](../technical/business-process-design.md#L55) · [AC-067](../product/product-discovery.md#L697)

**Rekomendasi.** Tetapkan penutupan berdasarkan pembayaran dan penyerahan tiket utama, serta tampilkan remake sebagai tugas layanan tersendiri. Definisikan resolusi flag per item, kapan tiket parsial kembali siap dan siapa yang boleh mengubahnya. Uji remake sebelum dan sesudah pelunasan Bayar belakangan. **Perubahan** Klarifikasi requirement dan technical design.

### H-09 · HIGH · Atribusi pembayaran nontunai per shift belum ditetapkan

**Masalah dan dampak.** AC-059 meminta QRIS terlambat tercatat sekali, sementara cash_shift_id menjelaskan laci tunai aktual. EDC, QRIS statis dan gateway saat pergantian shift belum punya aturan atribusi tunggal. Penyesuaian pasca-tutup belum mendapat aksi API eksplisit. Laporan bisa melewatkan atau menggandakan penerimaan. [AC-059](../product/product-discovery.md#L681) · [Shift dan payment](../technical/database-design.md#L115) · [API shift](../technical/api-contract.md#L53)

**Rekomendasi.** Pisahkan shift fisik, tanggal bisnis dan waktu konfirmasi. Tetapkan aturan atribusi nontunai, penyesuaian pasca-tutup berbukti, serta serah terima kasus yang belum terselesaikan. Uji laporan pada batas shift dan hari bisnis. **Perubahan** Klarifikasi requirement dan technical design.

**Inventory deduction dan BOM.** Pada MVP, checkout memvalidasi toggle manual produk dan pilihan bahan. Payment dan KDS tidak punya mutasi stok. Setelah MVP, simpan kebutuhan dari resep dan modifier berversi, cadangkan atomik saat checkout, dan konversi cadangan menjadi konsumsi sekali saat mulai racik. Hook pembacaan ketersediaan belum cukup untuk mutasi. Event asinkron saja tidak menjamin bahwa tiket mulai dan pemakaian stok berhasil bersama. Aspek itu perlu desain transaksi inventory saat fase pasca-MVP. [Batas proses](../technical/business-process-design.md#L104) · [AC inventory](../product/product-discovery.md#L705)

## 7. Security Review

### H-10 · HIGH · Sesi lama dan otorisasi channel tamu belum punya kontrak utuh

**Masalah dan dampak.** Cookie dikaitkan ke sesi meja, sedangkan sesi lama harus dapat membuka tagihan setelah clear/TTL/rotasi atau scan baru. Perubahan cookie saat rescan belum ditentukan. Guest tracker disebut terotorisasi tanpa kontrak channel private yang menautkan akses ke sesi pemilik. Akses lama yang sah dapat hilang atau status tersebar kepada sesi lain. [API guest](../technical/api-contract.md#L23) · [Sesi tamu](../technical/security-design.md#L16) · [Channel](../technical/infrastructure.md#L42)

**Rekomendasi.** Pisahkan berakhirnya hak membuat order dari hak tracking/struk. Definisikan rescan pada browser yang sama, TTL dan rotasi akses. Terapkan private channel dan authorizer sesi tamu atau polling terotorisasi, payload minimal, dan pemeriksaan hak pada setiap mutasi. **Perubahan** Klarifikasi requirement dan technical design. [Laravel Broadcasting](https://laravel.com/docs/13.x/broadcasting#authorizing-channels)

### H-11 · HIGH · Peran belum cukup menentukan hak atas tindakan pada objek tertentu

**Masalah dan dampak.** Matriks peran belum menetapkan semua hak terhadap tiket yang sudah diambil, perpindahan tugas saat pencabutan, struk, penanggung jawab buka/tutup dan resolusi finansial. Token version menginvalidasi akses akun, tetapi cakupan sesi per perangkat dan subscription yang sudah aktif belum dibahas. Akun aktif berperan sama belum tentu berhak terhadap objek yang sama. [API](../technical/api-contract.md#L35) · [RBAC](../technical/security-design.md#L23) · [AC-063/068](../product/product-discovery.md#L689)

**Rekomendasi.** Petakan aksi terhadap RBAC, outlet, penugasan, akun aktif dan state objek. Terapkan larangan self-approval dengan identitas yang sedang bertindak dan validasi ulang approval terhadap state terkini. Rancang pemulihan, revoke dan takeover dengan audit. Batasi informasi channel dan uji akses lintas objek, outlet, akun yang dicabut dan scope struk. **Perubahan** Technical design dan AC.

### M-05 · MEDIUM · Redaksi log belum mencakup penyimpanan dan perangkat bersama

**Masalah dan dampak.** Inbox menyimpan payload dan audit menyimpan metadata JSON. Referensi bukti bayar, token dalam URL dan shared props Inertia memerlukan kebijakan penyimpanan serta akses yang lebih rinci. Source starter membagikan objek user saat terautentikasi. [Redaksi](../technical/security-design.md#L45) · [Database](../technical/database-design.md#L85) · [Shared props](../../app/Http/Middleware/HandleInertiaRequests.php#L36)

**Rekomendasi.** Gunakan daftar field yang diizinkan untuk log, props, payload dan bukti. Tentukan retensi dan akses. Redaksi token di access log proxy, lindungi history/cache halaman pembayaran di perangkat bersama, dan validasi format correlation ID. **Perubahan** Technical design.

## 8. Testing Review

### H-12 · HIGH · CI belum menguji PostgreSQL atau konkurensi

**Masalah dan dampak.** Strategi mengharuskan PostgreSQL. PHPUnit memakai SQLite in-memory, CI belum menyediakan PostgreSQL dan tes feature hanya memeriksa homepage dengan RefreshDatabase. Suite dapat lolos tanpa membuktikan row lock, commit paralel, webhook, otorisasi atau lifecycle domain. [Strategi testing](../technical/testing-strategy.md#L19) · [PHPUnit](../../phpunit.xml#L20) · [CI](../../.github/workflows/tests.yml#L12) · [Pest](../../tests/Pest.php#L17) · [Contoh](../../tests/Feature/ExampleTest.php#L3)

**Rekomendasi.** Masukkan PostgreSQL terisolasi dan pdo_pgsql ke gerbang TASK-001. Gunakan fixture yang sudah di-commit dan koneksi/proses berbeda untuk race. Gagalkan suite integrasi jika jatuh ke SQLite. Verifikasi gateway dan Reverb aktual selain HTTP/broadcast fakes. **Perubahan** Technical design, planning dan AC.

| Lapisan | Bukti yang diperlukan |
| --- | --- |
| Unit | Matriks transisi, kalkulasi harga/rounding, tenggat, refund kumulatif, saldo dan atribusi shift. |
| Feature | Tiga jalur checkout, harga berubah, guest isolation, role/assignment, koreksi, tidak tertagih, pemulihan perangkat, struk dan laporan sumber. |
| Integrasi PostgreSQL | Confirm vs expiry/extend, webhook vs query, dua submit Bayar belakangan, refund bersamaan, close shift vs mutasi kas, pelunasan vs write-off, cancel/move vs deliver, dan rollback sebelum retry. Cocokkan order, payment, receipt, tiket, shift dan audit. |
| Browser/gateway | Satu HP sesuai perangkat pilot, KDS tablet, POS keyboard, putus setelah submit, socket sehat ketika worker tertunda, late settlement dan fallback. |
| Operasional | Uji satu shift dengan tiga jalur, otorisasi manajer saat tidak di outlet, refund lintas shift dan pemulihan database di staging. |

Tes aplikasi dan integrasi belum dijalankan. PHP CLI tidak ditemukan di PATH sesi review. Tes feature starter juga menggunakan trait yang menyiapkan schema database.

## 9. Implementation Feasibility

| Area | Baseline aktual dan implikasi |
| --- | --- |
| Source | Web hanya membuka Welcome dan bootstrap menyediakan health route. User dan migrations masih starter. Backend domain, login staf, policy, webhook, scheduler, POS, KDS dan admin panel merupakan pekerjaan implementasi. [Routes](../../routes/web.php#L5) · [Bootstrap](../../bootstrap/app.php#L10) · [Migrasi](../../database/migrations/0001_01_01_000000_create_users_table.php#L12) |
| Toolchain | Lockfile menunjukkan Laravel 13.45.0, Inertia Laravel 3.8.0, Wayfinder 0.1.23 dan Pest 5.3.7. Vue dan Inertia tersedia di manifest JS. Reverb dan Echo/Pusher JS belum tercantum. [Composer](../../composer.json#L11) · [Lockfile](../../composer.lock) · [Paket JS](../../package.json#L13) |
| Runtime | Contoh konfigurasi memakai SQLite dan broadcast log. Pilot perlu PostgreSQL, worker DB, scheduler, WSS dan pengawasan proses. Satu node memadai sebagai asumsi awal dengan volume pilot yang diuji. [Konfigurasi](../../.env.example#L23) · [Infrastruktur](../technical/infrastructure.md#L11) |
| Gateway | Provider dan adapter aktual belum ada. Gerbang M4 adalah bukti satu HP, termasuk perilaku timeout, expiry, merchant reference, notifikasi/status dan cara refund. [Integrasi](../technical/infrastructure.md#L57) · [Roadmap M4](../planning/implementation-roadmap.md#L71) |

### M-06 · MEDIUM · Runbook backup belum menjamin target RPO

**Masalah dan dampak.** Snapshot per jam saja dapat kehilangan hampir satu jam dan tidak memenuhi RPO 15 menit. Restore PITR membutuhkan base backup dan data WAL yang sesuai. Jika hasil restore langsung disajikan, transaksi fisik sesudah titik pemulihan bisa ditagih atau diracik ulang. [Target recovery](../technical/security-design.md#L67) · [Infrastruktur](../technical/infrastructure.md#L11)

**Rekomendasi.** Pilih mekanisme yang dapat memenuhi RPO/RTO pada hosting aktual. Buktikan restore dan rekonsiliasi tagihan, pembayaran, refund, tiket serta transaksi fisik sebelum worker dan traffic diaktifkan. **Perubahan** Technical design dan AC. [PostgreSQL PITR](https://www.postgresql.org/docs/current/continuous-archiving.html)

**Proporsionalitas.** M1 merencanakan semua tabel sejak awal. Usulan review adalah mengunci invarian dan kesepakatan skema sejak awal, lalu merealisasikan DB dan UI per vertical slice. Pertahankan action dan policy sederhana, satu adapter gateway, satu outlet dan lima permukaan web. Buktikan kesiapan perangkat kasir, barista dan manajer pada jam sibuk sebelum go-live. [M1](../planning/implementation-roadmap.md#L22) · [Deployment](../technical/architecture.md#L97)

## 10. Identified Risks

| Risiko | Bukti penutupan | Temuan |
| --- | --- | --- |
| Dana diterima dua kali atau tidak dapat dicocokkan | Race pembayaran, expiry, refund dan write-off menghasilkan satu hasil bisnis yang sah dan dapat diaudit. | C-02–C-05, H-07, H-09 |
| Salah produksi atau antar | Harga dan tujuan tervalidasi, pembatalan dan serah terima menentukan pemilik serta state akhir. | C-01, C-06, H-02, H-08, H-11 |
| Akses antar pelanggan bercampur | Isolasi sesi/device, struk dan channel setelah rescan, rotasi dan kosongkan meja. | H-10, M-05 |
| KDS tidak mencerminkan DB saat jam ramai | Ukur pemicu sah hingga tampil pertama di KDS untuk tiga jalur. Tentukan jam dan jumlah sampel. Uji worker tertunda serta reconnect. | M-02, M-03, H-12 |
| Kelulusan pilot berbasis checklist tanpa implementasi teruji | Traceability FR ke AC dan milestone, bukti vendor, restore dan uji shift penuh. | H-01, H-12, M-06 |

## 11. Recommended Changes

| Urutan setelah persetujuan PO | Dokumen terdampak | Hasil |
| --- | --- | --- |
| Putuskan C-01, C-04 dan C-06 | Product Discovery, review Gemini, business process | Aturan tunggal untuk koreksi, dana terlambat dan pembatalan dalam pengantaran. |
| Tutup C-02, C-03 dan C-05 | Process, API, database, security, infrastructure, ADR-002/004 | State matrix, constraint, boundary transaksi dan acceptance pembayaran/refund yang dapat diuji. |
| Tindak lanjuti HIGH | Desain, SRS, testing strategy, backlog dan roadmap | Kontrak platform, kontrol akses, tes dan gerbang milestone yang konsisten. |
| Rekam temuan lain serta keputusan inventory | Discovery, backlog/roadmap, infrastructure, testing strategy | Penutupan inventory pasca-MVP dan bukti operasional sebelum pilot. |

## 12. Final Implementation Readiness Assessment

| Gerbang | Status | Bukti berikutnya |
| --- | --- | --- |
| Tujuan bisnis dan scope pilot | Layak sebagai dasar | Pertahankan tiga jalur dan dine-in satu outlet. Kunci detail perilaku yang memerlukan keputusan PO. |
| Aturan transaksi dan pengecualian | **Belum siap** | C-01–C-06 ditutup dengan satu sumber aturan, kontrak dan AC. |
| Vertical slice dan pengujian | **Belum siap** | Dependensi dan bukti per milestone jelas, termasuk CI PostgreSQL dari M1. |
| Integrasi dan go-live | Belum terbukti | Lulus uji QRIS satu HP untuk M4. Sebelum pilot, buktikan restore, SLA KDS dan uji satu shift dengan tiga jalur. |

**Keputusan review: NO-GO implementasi.** Lakukan readiness review ulang setelah blocker diselesaikan dalam dokumen yang disetujui. Persetujuan hasil review, perubahan dokumen, mulai implementasi dan pembukaan pilot merupakan keputusan terpisah.

## 13. Readiness review ulang · Part 2

**Hasil:** C-01 sampai C-06 ditutup pada tingkat keputusan dan dokumen. MVP **belum siap dimulai**. Rencana validasi fondasi PostgreSQL dan bukti per milestone masih perlu diselaraskan. Persetujuan implementasi tetap menjadi keputusan PO tersendiri.

| Temuan awal | Setelah revisi | Jejak penerimaan |
| --- | --- | --- |
| C-01 | **Spesifikasi ditutup.** Satu alur refund penuh selesai, kemudian pelanggan mengonfirmasi pengganti tertaut. | AC-056 · TASK-029–031 |
| C-02 | **Spesifikasi ditutup.** Lock order/shift, kuota refund kumulatif, pencairan berbukti dan penahanan tutup laci. | AC-014, 029, 040, 059 · TASK-019/031/032/034 |
| C-03 | **Spesifikasi ditutup.** Aksi Mulai, satu percobaan, expiry/perpanjangan, resolusi POS di M3. | AC-008, 010, 011, 055 · TASK-019–021 |
| C-04 | **Spesifikasi ditutup.** Dana terminal dicatat untuk refund tanpa tiket atau membuka kembali order. M4 memeriksa dana, M5 menyelesaikan refund. | AC-055 · TASK-017/020/031 |
| C-05 | **Spesifikasi ditutup.** Percobaan persisten, rekonsiliasi timeout dan validasi webhook/query. Vendor aktual masih harus dibuktikan. | AC-035, 054, 055, 065 · TASK-016/017 |
| C-06 | **Spesifikasi ditutup.** Hasil pengantar aktif menentukan penyerahan atau penarikan sebelum refund. | AC-057, 062 · TASK-025/030/031 |

[Sumber keputusan D-035 dan AC](../product/product-discovery.md#keputusan-pilot-setelah-technical-review) · [Matriks regresi](../technical/testing-strategy.md#matriks-regresi-persetujuan-c-01-sampai-c-06) · [Backlog](../planning/mvp-backlog.md) · [Roadmap](../planning/implementation-roadmap.md)

### Gerbang yang masih terbuka

| Kapan | Sisa penilaian |
| --- | --- |
| Sebelum otorisasi M1 | H-01 masih terbuka untuk ekspektasi siaran M1, integrasi tiga pemicu lintas milestone, takeover perangkat dan coverage laporan pada gerbang uji shift. H-12 masih terbuka pada baseline test. Tentukan bukti M1 untuk CI PostgreSQL, suite konkurensi dengan koneksi independen, dan cara memastikan suite tidak jatuh ke SQLite. Runtime dan CI starter masih memakai konfigurasi testing SQLite. |
| Sebelum slice yang memakainya | H-02/H-03/H-05/H-10 untuk kontrak harga, batas Bayar belakangan, transport UI, dan sesi/channel tamu. H-04/H-06/H-07/H-11 ditangani sebagian oleh enam keputusan, dengan sisa review pada tanggung jawab lintas modul, integritas relasi, idempotensi, dan hak atas objek di luar aksi tersebut. H-08/H-09 tetap terbuka untuk penutupan REMAKE dan atribusi nontunai lintas shift. |
| Sebelum gerbang M4 | BL-034 membutuhkan bukti pada vendor dan perangkat yang dipakai pilot. Validasi timeout, identitas, waktu pembayaran dan cara refund/rekonsiliasi sebelum mengunci adapter. |
| Sebelum pilot | Siapkan bukti integrasi PostgreSQL/QRIS/Reverb, uji satu shift penuh, SLA KDS dan pemulihan data. Temuan medium dan low dari Part 1 tetap tercatat, termasuk sinkronisasi inventory setelah MVP. |

Verifikasi Part 2 bersifat dokumenter. Tidak ada uji aplikasi, gateway, migration atau perubahan konfigurasi runtime pada tahap ini.

## 14. Readiness review ulang · H-01 dan H-12

**Hasil.** Rencana M1 siap diajukan untuk otorisasi implementasi terbatas pada fondasi. H-01 dan H-12 selesai pada tingkat spesifikasi. Implementasi, kelulusan M1 dan pembukaan pilot memiliki gerbang masing-masing.

| Temuan | Hasil review ulang | Bukti yang masih harus dihasilkan |
| --- | --- | --- |
| H-01 | **Perencanaan ditutup.** Jeda server di M1 dan push/fallback di M2, pemicu tiket diuji sesuai slice, takeover di M2, serta TASK-035 menjadi dependensi TASK-039. Matriks roadmap menetapkan bukti untuk seluruh milestone. | Hasil per milestone dan bukti transaksi sumber; AC-054 ditutup di M4, refund terminal AC-055 ditutup di M5. |
| H-12 | **Spesifikasi ditutup.** TASK-001/002 dan Testing Strategy menetapkan PostgreSQL terisolasi, guard koneksi, migrasi awal, dua koneksi untuk race, serta artefak CI. | Baseline pengujian aktual masih SQLite. M1 lulus setelah CI benar-benar menjalankan suite pada PostgreSQL dengan guard dan bukti yang disyaratkan. |

[Backlog](../planning/mvp-backlog.md) · [Bukti per milestone](../planning/implementation-roadmap.md#bukti-kelulusan-per-milestone) · [Strategi PostgreSQL](../technical/testing-strategy.md#validasi-postgresql-dan-bukti-ci-h-12)

C-01–C-06 tetap berstatus ditutup pada tingkat spesifikasi. Temuan lain di bagian 13 tetap terbuka. Sebelum mengerjakan bagian M1 yang tersentuh temuan tersebut, pastikan hak aksi staf dan pemeriksaan otorisasi, invarian relasi skema inti, dan contoh perhitungan harga yang dipakai TASK-001 sudah cukup jelas. Kontrak harga checkout, limit Bayar belakangan, sesi tamu dan kontrak UI perlu ditutup sebelum slice yang memakainya. Pemilihan vendor tetap gerbang M4. Bukti shift penuh, SLA, aksesibilitas dan pemulihan data tetap gerbang M6.

Verifikasi ini mencocokkan spesifikasi, dependensi, dan definisi bukti. Suite aplikasi, CI PostgreSQL, gateway, dan Reverb belum dijalankan dalam Part 2.
