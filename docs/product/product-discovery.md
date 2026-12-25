# KopiHub — Product Discovery

## Review keputusan dan rekomendasi

**Keputusan Anda (D-001 hingga D-034).** Setiap entri D merekam jawaban Anda. Fase rilis terkini tercantum di Product Scope. ID FR, BL, dan AC menghubungkan keputusan ke kebutuhan, pekerjaan, dan skenario uji. Angka pada contoh uji bersifat ilustratif kecuali tercantum sebagai aturan pada entri D.

**Status review.** R-001 hingga R-091 dan batas paket inventory satu outlet telah disetujui. R-092 hingga R-095 adalah temuan review untuk keputusan lanjutan.

### Hasil review lintas alur pilot

**Disetujui untuk pilot melalui D-027.** Setiap aturan berikut memperbarui item backlog pilot yang tercantum. Skenario uji lengkap berada di AC-054 hingga AC-066.

| ID | Aturan pilot yang berlaku | Backlog pilot | Kriteria penerimaan |
| --- | --- | --- | --- |
| R-037 | Jadikan tabel alur terkini sebagai acuan SRS. QRIS memicu tiket saat dana terverifikasi, prabayar di outlet saat kasir mengonfirmasi, dan Bayar belakangan saat pelanggan mengirim. Pelunasan berikutnya hanya memperbarui tagihan dan struk. Tandai keputusan historis yang disempurnakan. | BL-003, BL-009, BL-035 | AC-054 |
| R-038 | Saat kasir mulai menerima pembayaran, periksa tenggat terbaru dan tandai proses penerimaan. Jika hasilnya tidak pasti, simpan bukti dan tahan pesan ulang, penagihan berikutnya, serta pengiriman tiket. Sediakan keputusan tercatat untuk melunasi setelah dana cocok, melepas pesanan bila dana belum diterima, atau mengembalikan dana sesuai R-018. | BL-006, BL-008, BL-019, BL-034, BL-039 | AC-055 |
| R-039 | Simpan persetujuan, rincian perubahan dan perhitungan selisih. Ikuti FR-054 dan C-01 untuk order lunas dengan koreksi lebih mahal. | BL-027, BL-028, BL-033, BL-042 | AC-056 |
| R-040 | Pelanggan pergi setelah menerima minuman diarahkan ke kerugian. Koreksi layanan yang sah, misalnya minuman salah, dicatat dengan alasan dan persetujuan terkait. Pembatalan yang disetujui sebelum penyerahan diteruskan ke bar dan staf antar agar tiket berhenti diproses. | BL-013, BL-025, BL-028, BL-045 | AC-057 |
| R-041 | Validasi meja, status layanan, harga dan opsi pada saat pesanan diterima. Jika ada perubahan, tampilkan ringkasan revisi untuk disetujui pelanggan. Setelah diterima, gunakan rincian tersebut pada tagihan, QRIS dan tiket. | BL-001, BL-004, BL-009, BL-016, BL-033, BL-036 | AC-058 |
| R-042 | Pisahkan waktu transaksi, waktu dana terkonfirmasi, dan shift tindakan kasir. Catat refund tunai di laci yang benar-benar mengeluarkan uang. Rekonsiliasikan QRIS terlambat lewat referensi penyedia. Teruskan pembayaran bermasalah dan refund tertunda dalam serah terima. Penerimaan tunai mensyaratkan laci aktif. | BL-028, BL-030, BL-031, BL-040, BL-045 | AC-059 |
| R-043 | Gunakan kode unik di antara pesanan yang bisa dilunasi, termasuk tagihan lintas shift. Batasi pencarian kode ke staf. Tampilkan penanda tambahan seperti waktu atau nomor struk sementara. Bila identitas masih ambigu, kasir menunda konfirmasi sampai pesanan dapat dicocokkan dengan pelanggan. | BL-007, BL-009, BL-020, BL-038 | AC-060 |
| R-044 | Dalam satu sesi tampilkan semua pesanan milik pelanggan berikut kode dan status per pesanan. Periksa meja aktif sebelum pesanan susulan. Saat kunjungan berakhir atau QR dicabut, minta pemindaian QR aktif untuk pemesanan baru. Pertahankan akses yang sah untuk melacak dan melunasi pesanan yang sudah diterima. | BL-012, BL-020, BL-022, BL-037 | AC-061 |
| R-045 | Tambahkan kewenangan pengantaran pada akun staf yang ditugaskan. Gunakan satu pengantar aktif per tiket, izinkan serah terima dengan riwayat, dan sediakan aksi kembali ke antrean siap beserta alasan bila penyerahan gagal. | BL-025, BL-037, BL-041, BL-044 | AC-062 |
| R-046 | Manajer mengaktifkan akun dan menetapkan kewenangan, termasuk staf antar. Kasir bertugas dapat menjeda dan melanjutkan layanan, dan sistem mencatat pelaku serta waktunya. Tetapkan penanggung jawab buka/tutup outlet dan larang persetujuan refund atau kerugian oleh pengaju yang sama. | BL-013, BL-028, BL-031, BL-036, BL-044 | AC-063 |
| R-047 | Catat konfigurasi harga outlet, dasar pengenaan, aturan pembulatan, serta versi yang berlaku pada transaksi. Tautkan bukti refund atau penyesuaian ke struk asal. Validasi angka memakai contoh transaksi milik outlet sebelum pilot. | BL-027, BL-028, BL-033, BL-035 | AC-064 |
| R-048 | Dahulukan uji kelayakan calon penyedia memakai transaksi uji, pilih penyedia, lalu integrasikan dan uji ulang alur lengkap. Definisikan katalog dasar terlebih dahulu, tambahkan ketersediaan manual, lalu uji kesamaan katalog HP dan POS. | BL-004, BL-016, BL-032, BL-034 | AC-065 |
| R-049 | Tambahkan uji waktu dari pemicu sah ke tiket pertama tampil untuk ketiga alur bayar, dengan kondisi koneksi dan jumlah sampel tercatat. Ukur antrean fisik dari pelanggan mulai mengantre hingga dilayani pada jam sebanding. Tetapkan target perbaikan bisnis setelah baseline tersedia. | BL-003, BL-009, BL-018, BL-045, BL-046 | AC-066 |

### Keputusan pemulihan layanan dan aksesibilitas

| ID | Fitur dan fase yang disepakati · D-028 | Perilaku yang dapat diperiksa |
| --- | --- | --- |
| R-050 | **Racik ulang setelah penyerahan · Pilot.** Untuk minuman salah racik, kasir mencatat item dan alasan. Setelah persetujuan manajer, barista menerima tugas pengganti yang tertaut ke tiket asal. | Satu dari dua minuman dibuat ulang dan diantar ke meja yang sama. Tagihan dan penerimaan asal tetap dapat ditelusuri, dengan satu tugas pengganti dan tanpa pungutan tambahan. |
| R-051 | **Pemulihan akses akun staf · Pilot.** Sediakan pemulihan akun individual dan pencabutan sesi perangkat yang hilang. Pengganti masuk dengan akunnya sendiri. | Saat tablet berganti tangan, akses lama dapat dicabut dan tiket aktif diambil alih dengan riwayat pelaku. |
| R-052 | **Pemulihan data outlet · Sebelum pilot.** Buat cadangan transaksi, tagihan dan riwayat tindakan. Uji pemulihan di lingkungan terpisah dan cocokkan transaksi terakhir dengan bukti kasir atau penyedia. | Setelah simulasi gangguan, daftar tagihan terbuka, transaksi yang perlu diperiksa dan tiket aktif dapat direkonstruksi. Catat selisih serta waktu pemulihan sebelum membuka kembali layanan. |
| R-053 | **Aksesibilitas checkout dan layar kerja · Pilot.** Sediakan label teks untuk status, kontrol yang dapat dipakai dengan keyboard, serta navigasi dan pembesaran teks pada HP. | Pelanggan dapat membedakan status pembayaran dari status pesanan tanpa bergantung pada warna. Kasir dapat mencari kode dan meninjau total dengan keyboard sebelum konfirmasi. |

### Discovery inventory setelah MVP

**Disepakati untuk fase setelah MVP (D-029).** Ketersediaan otomatis pada BL-017 memakai resep, saldo fisik dan cadangan. Pilot tetap menggunakan status menu dan opsi bahan secara manual sesuai D-018.

| ID | Aturan inventory setelah MVP | Contoh penerimaan |
| --- | --- | --- |
| R-054 | **Daftar bahan dan satuan.** Gunakan satu satuan dasar per bahan di outlet, misalnya gram, ml, atau buah. Simpan konversi kemasan pembelian ke satuan dasar saat penerimaan. Mulai dari bahan yang masuk resep menu terlaris. | Dua kemasan susu masing-masing 1 liter menambah saldo 2.000 ml. Barista dapat membandingkan saldo dengan takaran resep tanpa konversi manual. |
| R-055 | **Resep per porsi dan pengganti bahan.** Petakan resep dasar, pilihan pengganti dan tambahan ke takaran masing-masing. Simpan versi resep yang digunakan saat pesanan diterima. | Latte dengan oat dan extra shot memakai susu oat sebagai pengganti susu biasa serta satu takaran espresso tambahan. Perubahan resep besok tidak mengubah pemakaian pesanan hari ini. |
| R-056 | **Prioritas porsi terakhir.** Checkout valid yang diterima pertama mendapat kesempatan bayar terlebih dahulu. Untuk prabayar, alokasi dikukuhkan ketika pembayaran berhasil dalam tenggat. Bayar belakangan langsung mendapat alokasi ketika diterima untuk produksi. | Sisa oat cukup untuk satu latte. Checkout A diterima sebelum B. A mendapat cadangan sementara dan dapat membayar sampai tenggat yang berlaku. B melihat opsi oat tidak tersedia selama cadangan A aktif dan tidak diminta membayar opsi itu. Jika A membayar tepat waktu, alokasi A dikukuhkan. Jika A batal atau kedaluwarsa tanpa pembayaran tertunda, cadangan dilepas dan B dapat mencoba checkout lagi. Hasil bayar meragukan mengikuti R-038 sebelum pelepasan. Dua checkout bersamaan menghasilkan satu alokasi. Pada Bayar belakangan yang diterima lebih dahulu, tiket langsung terbit dan pelunasan sebelum pulang tidak menambah pemakaian. |
| R-057 | **Perlakuan untuk koreksi dan racik ulang.** Sebelum diracik, koreksi item menukar cadangan setelah bahan pengganti dipastikan cukup. Setelah diracik, pertahankan pemakaian aktual dan catat alasan salah racik. Tugas pengganti mengonsumsi bahan sendiri. | Salah satu dari dua minuman dibuat ulang. Riwayat menunjukkan bahan racikan awal dan pengganti. Penandaan salah racik hanya mengklasifikasikan pemakaian awal sehingga saldo tidak terpotong dua kali untuk racikan yang sama. |
| R-058 | **Buku mutasi dan hitung fisik.** Catat saldo awal, penerimaan, pemakaian produksi, bahan tumpah atau rusak di luar pemakaian yang sudah tercatat, dan penyesuaian hasil hitung fisik. Setiap mutasi memiliki waktu, pelaku atau transaksi sumber, serta alasan bila ada koreksi. | Saldo sistem 1.000 ml dan hasil hitung 900 ml. Setelah manajer meninjau, penyesuaian minus 100 ml tampil di riwayat dan dapat ditelusuri pada hitung fisik tersebut. |

### Penerimaan, lot dan pengendalian ketersediaan

| ID | Keputusan setelah MVP · D-030 | Skenario operasional |
| --- | --- | --- |
| R-059 | **Penerimaan barang sebagian.** Catat pemasok, referensi kiriman, serta jumlah yang benar-benar diterima dan layak pakai. Tandai barang ditolak atau dikembalikan berikut alasannya. | Dari 10 kemasan, 8 layak dan 2 rusak saat datang. Saldo siap pakai bertambah 8. Pencatatan ulang kiriman yang sama tidak menggandakan saldo. |
| R-060 | **Lot dan kedaluwarsa untuk bahan mudah rusak.** Simpan lot serta tanggal kedaluwarsa saat penerimaan dan arahkan pemakaian ke lot layak yang paling dekat kedaluwarsa. | Dua lot susu masih layak. Staf memakai lot yang lebih dulu kedaluwarsa. Lot yang kedaluwarsa dipisahkan dari ketersediaan dan pembuangannya dibukukan sekali. |
| R-061 | **Stock opname saat produksi berjalan.** Gunakan waktu acuan per bahan dan perhitungkan mutasi sesudah hitung. Bandingkan hasil fisik dengan saldo fisik termasuk bahan yang dicadangkan. | Staf menghitung 900 ml pada pukul 10.00. Pemakaian 120 ml pada 10.02 tetap tercatat ketika manajer menyetujui hasil hitung. Jika hasil koreksi membuat cadangan melebihi bahan layak, tahan alokasi baru dan tampilkan pesanan terdampak untuk staf. |
| R-062 | **Peringatan isi ulang per bahan.** Gunakan ambang per outlet berdasarkan jumlah layak yang masih bebas setelah cadangan. Tampilkan satu peringatan aktif sampai jumlah pulih. | Saldo layak 1.000 ml dan cadangan 700 ml menyisakan 300 ml. Jika ambang 400 ml, staf melihat satu peringatan meskipun layar dibuka beberapa kali. |
| R-063 | **Satukan kontrol manual dan hasil resep.** Staf tetap bisa menandai opsi Habis untuk alasan operasional. Saat dibuka kembali, periksa kecukupan bahan bebas dan tampilkan penyebab ketidaktersediaan di layar staf. | Oat secara fisik tersedia tetapi sedang tidak layak disajikan. Status manual menutup opsi. Ketika staf membuka opsi, checkout hanya menerima jumlah yang dapat dipenuhi setelah cadangan pesanan lain. |

### Pembelian, retur, karantina, batch dan biaya bahan

| ID | Keputusan setelah MVP · D-031 | Skenario operasional |
| --- | --- | --- |
| R-064 | **Pesanan pembelian dan sisa kiriman.** Hubungkan kebutuhan isi ulang dengan pesanan pembelian ke pemasok. Simpan jumlah dipesan, diterima layak, dan sisa terbuka. Saldo fisik bertambah saat barang diterima. | Dari pesanan 10 kemasan, 8 diterima dan 2 ditolak. Jika pemasok menjanjikan pengganti, 2 tetap terbuka. Kiriman pengganti menutup sisanya. Daftar isi ulang menampilkan barang dalam perjalanan agar staf tidak memesan dua kali. |
| R-065 | **Koreksi penerimaan dan retur setelah dibukukan.** Manajer mencatat koreksi atau retur yang merujuk ke penerimaan serta lot asal. Pertahankan catatan awal dan periksa cadangan atau pemakaian yang terdampak. | Dari 8 kemasan yang sudah diterima, 1 dikembalikan ke pemasok keesokan hari. Mutasi retur mengurangi satu kemasan dari lot terkait. Dua kemasan yang ditolak saat datang tidak dikurangi lagi. |
| R-066 | **Karantina dan penelusuran lot.** Staf dapat menahan satu lot karena masalah mutu. Keluarkan sisa lot dari jumlah layak dan tampilkan cadangan terdampak serta pesanan yang sudah memakai lot tersebut. Manajer mencatat keputusan pelepasan, retur atau pembuangan. | Saat satu lot susu ditahan, lot lain yang layak masih bisa dipakai. Pesanan dengan cadangan terdampak ditandai untuk dialokasikan ulang sebelum produksi. |
| R-067 | **Produksi bahan setengah jadi.** Catat produksi per batch untuk sirup atau cold brew yang dibuat di kedai. Rekam bahan masuk dan hasil aktual dalam satu transaksi. Kaitkan pemakaian menu dengan batch hasil. | Batch sirup yang diperkirakan menghasilkan 2.000 ml ternyata menghasilkan 1.800 ml. Saldo sirup bertambah 1.800 ml. Saat latte memakai 20 ml sirup, pemakaian mengurangi sirup dari batch itu tanpa membebankan gula untuk kedua kalinya. |
| R-068 | **Biaya bahan per racikan.** Sebagai langkah awal HPP bahan, simpan harga perolehan dalam satuan dasar pada lot penerimaan dan hitung biaya dari lot yang benar-benar dipakai. Tampilkan biaya racikan, racik ulang, dan bahan terbuang kepada manajer. | Satu liter susu seharga Rp20.000 memberi biaya susu Rp2.400 untuk takaran 120 ml. Kiriman berikut dengan harga berbeda tidak mengubah biaya racikan yang sudah tercatat. |

### Peralihan inventory, penelusuran lot dan biaya batch

| ID | Keputusan setelah MVP · D-032 | Skenario operasional |
| --- | --- | --- |
| R-069 | **Saldo awal saat mulai memakai inventory.** Catat waktu peralihan, jumlah fisik per lot, kelayakan, tanggal kedaluwarsa yang berlaku, dan sumber harga awal. Cocokkan pesanan yang masih menunggu produksi sebelum mengaktifkan ketersediaan otomatis. Tandai biaya yang belum diketahui untuk dilengkapi. | Dari 1.000 ml layak hasil hitung awal, pesanan aktif memerlukan 300 ml. Setelah peralihan, saldo fisik 1.000 ml dan saldo bebas 700 ml. Penerimaan yang sudah termasuk dalam hitungan awal tidak dimasukkan lagi. |
| R-070 | **Tutup sisa pesanan pembelian.** Bila pemasok membatalkan sisa kiriman, staf mencatat jumlah dan alasan penutupan. Hitung ulang kebutuhan isi ulang dan pertahankan riwayat komitmen pemasok. | Dari 10 kemasan, 8 sudah diterima. Pemasok batal mengirim 2 sisanya. Saldo tetap 8 dan 2 tersebut keluar dari daftar barang dalam perjalanan. |
| R-071 | **Silsilah lot untuk batch olahan.** Simpan hubungan dari setiap lot bahan masuk ke batch hasil, termasuk bila lebih dari satu lot dipakai. Saat lot asal dikarantina, telusuri dan tahan sisa batch turunannya untuk pemeriksaan manajer. | Lot gula A dipakai di sirup S1 dan S2. Saat A ditahan, staf menemukan kedua batch, sisa sirup dan pesanan yang sudah memakai S1 atau S2. Batch dari lot gula lain tetap tersedia. |
| R-072 | **Masa pakai setelah kemasan dibuka.** Bila outlet memiliki aturan masa pakai setelah buka, catat waktu buka per kemasan atau wadah. Gunakan batas yang lebih awal antara tanggal lot dan batas setelah buka. | Dua kemasan dari lot yang sama dapat memiliki batas pakai berbeda ketika hanya satu dibuka. Jika batas kemasan terbuka terlewati, hanya sisanya yang keluar dari saldo layak. |
| R-073 | **Biaya per satuan hasil batch.** Jumlahkan biaya lot bahan yang benar-benar dipakai dan bagi dengan hasil aktual yang layak. Jika batch gagal seluruhnya, catat biaya kegagalan terpisah. | Bahan batch berbiaya Rp36.000 menghasilkan 1.800 ml sirup layak. Biayanya Rp20/ml, sehingga takaran 20 ml menyumbang Rp400 ke biaya bahan minuman. Hasil nol masuk catatan batch gagal tanpa membentuk biaya per ml. |

### Perpindahan bahan, realokasi, konversi dan penyesuaian biaya

| ID | Keputusan setelah MVP · D-033 | Skenario operasional |
| --- | --- | --- |
| R-074 | **Pemindahan bahan di dalam outlet.** Catat perpindahan antara gudang, kulkas dan bar sebagai satu mutasi dari lokasi asal ke tujuan. Bawa identitas lot atau wadah, biaya, cadangan terkait, dan batas pakai yang sama. | Dari 2.000 ml satu lot di gudang, staf memindahkan 500 ml ke bar. Gudang menunjukkan 1.500 ml, bar 500 ml, dan total outlet 2.000 ml. Pemindahan belum membukukan pemakaian resep. |
| R-075 | **Pemenuhan cadangan saat lot mendadak tidak layak.** Jika lot kedaluwarsa, dikarantina, atau kurang saat opname, cari lot pengganti dari bahan yang sama. Pertahankan urutan hak pesanan aktif sesuai D-029 dan status bayar. Kasir menerima daftar pesanan yang masih kekurangan untuk meminta persetujuan penggantian atau menjalankan refund yang berlaku. | Lot A untuk dua pesanan dikarantina. Lot B cukup untuk satu pesanan. Cadangan dipindahkan satu kali ke pesanan pertama yang masih berhak. Tiket terdampak lainnya terlihat di bar dan POS agar staf menyelesaikannya sebelum meracik. |
| R-076 | **Perubahan isi kemasan pemasok.** Simpan konversi per baris penerimaan. Jika isi kemasan berubah, pilih ukuran baru saat menerima barang dan pertahankan ukuran yang tercatat pada transaksi sebelumnya. | Kiriman pertama 2 botol × 1.000 ml, kiriman berikutnya 2 botol × 750 ml. Sebelum pemakaian, total penerimaan 3.500 ml. Retur satu botol dari kiriman kedua mengurangi 750 ml. |
| R-077 | **Biaya pembelian yang terlambat diketahui.** Tandai biaya sementara atau belum lengkap pada laporan manajer. Saat faktur diterima, tautkan selisih biaya ke lot serta pemakaian terkait dengan riwayat perubahan terpisah dari mutasi jumlah. | Dari 1.000 ml, sebanyak 400 ml sudah terpakai. Harga sementara Rp20.000/liter kemudian dikonfirmasi Rp22.000. Sistem menunjukkan penyesuaian Rp800 pada pemakaian dan Rp1.200 pada sisa lot, dengan jumlah fisik tetap 600 ml. |

### Peta alur inventory satu outlet setelah MVP

**Cakupan disetujui (D-034).** Peta ini menghubungkan keputusan dasar R-054 hingga R-077 dengan kelengkapan operasional R-078 hingga R-091. Backlog inventory mencakup BL-017 dan BL-057 hingga BL-094.

| Tahap | Keputusan dasar | Keputusan pelengkap yang disepakati |
| --- | --- | --- |
| Siapkan outlet | Satuan dasar, resep berversi, saldo awal per lot, pesanan aktif dan biaya awal (R-054, R-055, R-069). | R-078, R-079, R-091 |
| Rencanakan dan beli | Ambang isi ulang, sisa kiriman terbuka dan penutupan sisa pembelian (R-062, R-064, R-070). | R-080, R-081 |
| Terima dan simpan | Penerimaan parsial, retur, lot, masa pakai setelah buka, perpindahan lokasi dan konversi kemasan historis (R-059, R-060, R-065, R-072, R-074, R-076). | R-081, R-082, R-083 |
| Jual, cadangkan, lalu racik | Prioritas checkout dan pembayaran, status Habis manual, koreksi, racik ulang serta realokasi lot (R-056, R-057, R-063, R-075). | R-084, R-085 |
| Produksi batch dan kendalikan mutu | Hasil aktual, silsilah lot, karantina dan pemakaian bahan olahan (R-066, R-067, R-071). | R-083, R-085, R-086 |
| Hitung fisik dan telusuri selisih | Mutasi, waste dan opname ketika produksi berjalan (R-058, R-061). | R-078, R-087, R-088 |
| Nilai biaya dan evaluasi | Biaya lot aktual, biaya per satuan batch, serta koreksi faktur tanpa mengubah jumlah (R-068, R-073, R-077). | R-089, R-090 |
| Aktifkan dan pulihkan | Fase inventory menyusul pilot kasir, barista dan pelanggan (D-025). | R-084, R-091 |

| ID | Aturan inventory setelah MVP · D-034 | Contoh hasil yang dapat diperiksa |
| --- | --- | --- |
| R-078 | **Kewenangan inventory.** Staf penerima membukukan kiriman, barista mencatat pemakaian, waste dan tahan mutu, manajer menyetujui penyesuaian opname, koreksi biaya dan pelepasan karantina. Simpan pelaku, waktu, alasan dan sumber perubahan. | Staf dapat langsung menahan susu yang diragukan. Hanya pejabat outlet yang diberi kewenangan manajer dapat melepasnya. Penyesuaian saldo oleh staf menunggu peninjauan. |
| R-079 | **Data induk bahan dan resep.** Sediakan ID stabil, presisi sesuai satuan, konversi yang tervalidasi dan penonaktifan bahan atau resep. Tampilkan resep aktif, pesanan dan pembelian terdampak sebelum bahan diarsipkan. | Resep 7,5 gram untuk dua porsi memakai 15 gram. Resep lama tetap dapat ditelusuri saat bahan berganti nama. Versi baru tidak menimpa pesanan aktif. |
| R-080 | **Perencanaan belanja.** Simpan pemasok, ukuran dan kelipatan pembelian, waktu kirim serta saldo sasaran. Saran beli memperhitungkan stok bebas dan kiriman terbuka yang diperkirakan tiba saat dibutuhkan. Manajer mengirim pesanan pembelian setelah meninjau saran. | Sasaran 10 liter, stok bebas 3 liter dan 4 liter akan tiba tepat waktu. Usulan 3 liter dibulatkan sesuai ukuran kemasan. Kiriman yang terlambat ditandai. |
| R-081 | **Pemeriksaan pesanan beli, penerimaan dan faktur.** Tandai barang yang tak dipesan, jumlah berlebih, atau selisih harga untuk keputusan manajer. Cocokkan faktur per kiriman dan dukung satu faktur untuk beberapa penerimaan. | Dari pesanan 10 botol datang 12. Dua tambahan menunggu keputusan. Tagihan atas 12 terlihat sebagai selisih selama penerimaan layak baru 10. |
| R-082 | **Identifikasi wadah dan lokasi.** Sediakan label terbaca manusia untuk bahan, lot, lokasi dan batas pakai efektif. Jika satu lot dibagi ke beberapa wadah, catat jumlah tiap wadah; pemindaian label dapat ditambahkan kemudian. | Satu wadah 1.000 ml dibagi menjadi 600 dan 400 ml. Kedua label dapat ditelusuri ke lot asal dan tidak menghasilkan saldo tambahan. |
| R-083 | **Peringatan mutu dan penyelesaian karantina.** Tampilkan daftar mendekati kedaluwarsa, kedaluwarsa dan lot ditahan beserta penanggung jawab tindak lanjut. Catat keputusan akhir dan bukti tindakan per jumlah. | Dari 5 liter yang ditahan, manajer meretur 3 liter dan membuang 2 liter. Kasus ditutup sesudah seluruh jumlah, batch turunan dan cadangan yang terdampak ditinjau. |
| R-084 | **Mutasi tahan pengulangan dan gangguan.** Kaitkan setiap mutasi ke kejadian sumber. Jika koneksi putus, periksa hasil terakhir sebelum mengulang. Hentikan sementara penerimaan order baru yang memerlukan saldo otomatis bila ketersediaan aktual belum bisa dipastikan. | Dua percobaan menyimpan penerimaan yang sama, menekan Mulai diracik, atau mengonfirmasi pindah lokasi masing-masing menghasilkan satu perubahan fisik. Pesanan aktif dapat direkonsiliasi setelah koneksi pulih. |
| R-085 | **Bahan aktual ketika proses terhenti.** Beri barista cara mencatat jumlah yang benar-benar terpakai saat racikan atau batch dihentikan di tengah proses. Tautkan selisih terhadap takaran resep dan alasan ke tiket atau batch. | Resep memerlukan dua bahan. Minuman dibatalkan sesudah espresso dibuat, sebelum susu dituang. Pemakaian akhir mencerminkan espresso, cadangan susu dilepas dan pemakaian yang terlanjur dibukukan dikoreksi satu kali. |
| R-086 | **Siklus batch.** Gunakan status Draf, Diproses, Selesai dan Gagal. Saat menutup batch, catat hasil layak, hasil rusak, lokasi, lot hasil dan batas pakai sesuai aturan outlet. Hanya hasil layak yang telah dilepas dapat dipakai untuk menu. | Barista belum dapat menjanjikan sirup yang sedang dibuat. Batch gagal memiliki biaya dan alasan yang bisa ditelusuri. Pembukaan kembali keputusan hasil memakai koreksi tercatat. |
| R-087 | **Hitung ulang dan persetujuan selisih.** Tentukan jadwal hitung dan toleransi per bahan oleh outlet. Tampilkan daftar bahan belum dihitung, minta hitung ulang untuk selisih di luar toleransi dan pastikan satu hasil akhir yang disetujui per sesi hitung. | Dua staf menghitung bahan yang sama di lokasi berbeda. Jumlah digabung pada waktu acuan yang sesuai. Persetujuan yang dikirim dua kali menghasilkan satu penyesuaian. |
| R-088 | **Pemakaian di luar penjualan.** Sediakan kategori kalibrasi mesin, sampel, konsumsi staf, tumpah, dan rusak. Pisahkan jumlah serta biaya per tujuan dan tautkan ke pemakaian asal bila sebelumnya sudah dicatat. | Kopi 40 gram untuk kalibrasi mesin masuk biaya operasional shift dan dapat ditelusuri ke lot. Pesanan racik ulang yang sudah membebankan kopi tidak dipotong lagi. |
| R-089 | **Aturan nilai perolehan dan penutupan periode.** Manajer menetapkan komponen harga beli yang dipakai untuk HPP bahan, dasar alokasi diskon atau ongkir, dan aturan pembulatan. Setelah rekap periode disahkan, catat selisih susulan sebagai penyesuaian tertaut. | Diskon satu faktur dialokasikan ke lot sehingga jumlah nilainya cocok dengan faktur. Koreksi biaya lot dapat ditelusuri sampai sisa bahan, biaya racikan dan batch olahan yang sudah menggunakan lot itu. |
| R-090 | **Laporan untuk tindakan.** Sediakan kartu stok per bahan/lot/lokasi, saldo fisik-layak-bebas, daftar cadangan bermasalah, pembelian terbuka, selisih opname, waste dan biaya bahan per menu. Setiap angka dapat dibuka ke sumber. | Manajer menelusuri penurunan saldo susu dari laporan harian ke tiket atau mutasi penyebab. Laporan membedakan saldo fisik, saldo layak dan saldo bebas serta menandai HPP yang masih sementara. |
| R-091 | **Urutan aktivasi dan uji penerimaan.** Mulai dengan bahan dan resep menu terlaris. Jalankan pencatatan bayangan sampai hitung fisik, cadangan, penerimaan dan tiket cocok; lalu aktifkan ketersediaan otomatis per kelompok menu. Gunakan kembali kontrol manual untuk kelompok terdampak bila data perlu dipulihkan dan rekonsiliasi order yang diterima selama peralihan sebelum mengaktifkan otomatis lagi. | Simulasikan satu siklus beli–terima–pindah–cadangkan–racik–opname–rekap, ditambah porsi terakhir, kiriman ganda, racik ulang, lot ditahan, batch gagal dan faktur terlambat. Periksa satu mutasi per sumber, jumlah fisik per lot, cadangan aktif dan biaya yang bisa ditelusuri. |

**Batas paket yang disepakati (D-034).** Cakupan inventory adalah satu outlet beserta gudang, kulkas dan bar di dalamnya. HPP mencakup komponen bahan. Transfer antaroutlet mengikuti fase multi-outlet. Integrasi akuntansi penuh, pembayaran utang pemasok, pemindai barcode khusus, dan pengiriman pesanan pembelian otomatis ke pemasok berada di luar paket ini.

### Hasil review menyeluruh inventory

**Pemeriksaan dokumen.** Dari saldo awal dan resep sampai pembelian, penerimaan, retur, penyimpanan, cadangan, racikan, batch, opname, biaya dan pelaporan, setiap tahap pada peta di atas memiliki backlog dan kriteria penerimaan. Kontrol manual menu tetap bagian pilot. Aktivasi inventory setelah MVP mengikuti BL-094.

| Titik rawan | Aturan yang sudah menentukan hasil | Pemeriksaan lintas alur |
| --- | --- | --- |
| Cadangan, pemakaian, dan koreksi saat racikan terhenti | R-056, R-057, R-085 | Bila 120 ml sudah dibukukan terpakai ketika barista mulai dan ternyata belum dituang, koreksi sekali terhadap pemakaian asal. Jika bahan masih berupa cadangan, cukup lepaskan cadangannya. AC-073, AC-074, AC-102. |
| Lot ditahan, dipindah, atau dibuang | R-066, R-071, R-074, R-083 | Menahan 5 liter menurunkan jumlah layak. Pindah ke tempat karantina hanya mengubah lokasi. Retur 3 liter dan pembuangan 2 liter menurunkan fisik total 5 liter. AC-083, AC-088, AC-091, AC-100. |
| Opname berjalan dan alokasi porsi terakhir | R-056, R-061, R-075, R-087 | Cocokkan fisik per waktu hitung, terapkan selisih sekali, lalu alokasikan lot pengganti menurut prioritas pesanan yang masih berhak. Jika cadangan melampaui saldo layak, catat kekurangan dan tawarkan nol porsi baru sampai terselesaikan. AC-073, AC-078, AC-092, AC-104. |
| Harga faktur berubah setelah batch dipakai atau periode ditutup | R-068, R-073, R-077, R-089 | Harga pembelian baru berlaku bagi lot baru. Koreksi faktur atas lot lama tercatat sebagai penyesuaian tersendiri. Dalam laporan rekonsiliasi, jumlah alokasi ke saldo dan pemakaian akhir sama dengan nilai koreksi. Batch perantara hanya menjadi jalur penelusuran. AC-085, AC-090, AC-094, AC-106. |
| Gangguan koneksi dan kembali ke kontrol manual | R-033, R-084, R-091 | Selama status transaksi terakhir belum diketahui, cari hasil tindakan asal sebelum mengulang. Jeda order yang membutuhkan saldo otomatis. Penggunaan manual hanya pada kelompok yang dialihkan secara terkendali. Catat dan rekonsiliasi pesanan masa peralihan sebelum mengaktifkan otomatis kembali. AC-044, AC-101, AC-108. |

**Temuan yang masih memerlukan kebijakan outlet · Untuk review**

| ID | Celah dan rujukan | Rekomendasi dan contoh uji |
| --- | --- | --- |
| R-092 · Prioritas tinggi | R-056 dan R-075 melindungi prioritas checkout, tetapi produksi batch juga memakai bahan yang sama (BL-059, BL-070, BL-089). | Cek dan cadangkan seluruh bahan batch saat batch akan dimulai, dari saldo yang masih bebas. Jika 1.000 ml tersedia secara fisik dan 700 ml dicadangkan untuk pesanan aktif, batch 500 ml ditahan sampai kebutuhan terpenuhi. Dua proses yang dimulai bersamaan tidak boleh memakai jumlah yang sama. |
| R-093 · Prioritas tinggi | FEFO memakai kedaluwarsa lot (BL-063), sedangkan BL-075 dan BL-085 mengelola batas per wadah. Urutan pemilihan dan pewarisan waktu buka saat dituang ulang perlu eksplisit. | Prioritaskan wadah layak dengan batas efektif terdekat. Wadah turunan mewarisi riwayat buka dan batas asal. Jika isi yang sudah dibuka hari Senin dibagi pada Selasa, pemindahan tidak memulai masa pakai baru. |
| R-094 · Prioritas sedang | Selisih faktur dan retur kuantitas sudah tercakup (BL-068, BL-080, BL-084). Perlakuan terhadap nota kredit pemasok untuk retur yang sudah dibukukan belum ditetapkan. | Cocokkan nota kredit ke faktur dan mutasi retur asal. Jika dua kemasan telah dikembalikan, nota kredit memperbarui rekonsiliasi nilai saja. Tampilkan retur yang masih menunggu kredit. Pembayaran utang tetap di luar cakupan. |
| R-095 · Prioritas sedang | R-091 menetapkan pencatatan bayangan dan pemulihan. Ambang kelulusan, penanggung jawab dan bukti untuk kembali ke otomatis belum ditetapkan (BL-072, BL-087, BL-094). | Manajer outlet mengesahkan hasil per kelompok menu. Syarat minimum yang diusulkan adalah nol mutasi ganda, nol cadangan tanpa pesanan sumber, serta selisih fisik dalam toleransi per bahan atau sudah diselesaikan. Simpan bukti uji dan lakukan pemeriksaan yang sama setelah pemulihan. |


| ID | Rekomendasi | Alasan dan rujukan |
| --- | --- | --- |
| R-001 | Beri kasir dan barista akses untuk mengganti status menu atau pilihan bahan antara Tersedia dan Habis di outlet mereka. Tampilkan label Habis dan nonaktifkan pilihan itu. | Staf yang mengetahui kondisi di bar dapat segera memperbarui menu. FR-016. |
| R-002 | Jika satu opsi bahan dipakai oleh beberapa menu di outlet yang sama, cukup tandai opsi itu sekali. Untuk kelompok pilihan wajib yang seluruh opsinya habis, hentikan pemesanan menu sampai ada pilihan yang tersedia. | Menghindari perubahan berulang dan pesanan yang mustahil diracik. BL-016. |
| R-003 | Periksa kembali ketersediaan sebelum pesanan dikirim dan pembayaran dimulai. Jika pilihan di keranjang sudah habis, pertahankan item lain, tandai yang perlu diganti, dan minta pelanggan memilih pengganti. Pesanan yang telanjur diterima ditangani staf bersama pelanggan. | Mencegah pelanggan membayar pilihan lama atau menerima substitusi tanpa sepengetahuannya. BL-001, BL-016. |
| R-004 | Masukkan perpanjangan tenggat oleh kasir dan pemulihan otomatis ke rilis pilot. | Keduanya menangani pelanggan yang sudah antre saat pilot berlangsung. BL-010, BL-011. |
| R-005 | Bandingkan waktu tunggu median dari mulai antre sampai dilayani pada jam sibuk yang sebanding sebelum dan selama pilot. Catat juga jumlah pelanggan yang selesai memesan dan membayar dari meja. | Kedua ukuran menunjukkan dampak terhadap antrean dan penggunaan alur QRIS. D-001. |
| R-006 | Gunakan sasaran uji awal 95% tiket muncul dalam 3 detik sejak pemicu yang berlaku pada koneksi outlet yang normal. Setelah koneksi pulih, muat tiket aktif dan cocokkan lewat ID pesanan. | Angka ini usulan untuk diuji di outlet. Tiket yang terlambat atau terkirim ulang tetap bisa ditelusuri. BL-003, BL-009. |
| R-007 | Jika hasil pembayaran tertunda, tampilkan status menunggu dan periksa transaksi yang sama sebelum menawarkan pembayaran ulang. Jika uang sudah diterima saat pesanan kedaluwarsa, tampilkan transaksi untuk diperiksa kasir atau manajer sebelum produksi atau pengembalian dana. | Menghindari penagihan dan tiket ganda pada dua jalur prabayar. BL-004, BL-006, BL-008. |
| R-008 | Pertahankan satu tenggat per pesanan, satu pembayaran untuk satu pelunasan, dan riwayat alasan serta keputusan manajer untuk penghapusan tagihan. | Merangkum rincian uji yang ditambahkan dalam pembahasan sebelumnya. AC-009 hingga AC-011 dan AC-014. |
| R-009 | Jika pelanggan belum membayar hingga tenggat terakhir dan tidak ada transaksi tertunda, tampilkan status Kedaluwarsa serta aksi Pesan ulang di HP. Kasir dapat membuka kode lama untuk membantu. Salin isi ke keranjang, cek meja, ketersediaan dan harga, lalu minta konfirmasi pelanggan. Terbitkan satu pesanan pengganti dengan kode dan tenggat baru. | Disetujui untuk pilot (D-021). Mempercepat layanan dan menjaga riwayat pesanan pertama. BL-019. |
| R-010 | Buka menu langsung setelah QR dipindai. Tampilkan nomor meja sejak awal dan izinkan pemesanan tanpa instalasi, akun, atau nomor HP wajib. Tiap sesi pelanggan hanya dapat melihat pesanannya sendiri. | Disetujui untuk pilot (D-022) · Mempercepat pemesanan pertama dan menjaga privasi saat satu meja dipakai bersama. BL-001, BL-012. |
| R-011 | Sebelum pelanggan mengirim pesanan, tampilkan satu ringkasan berisi meja, item, pilihan bahan, jumlah, total akhir, dan waktu pembayaran. Sesuaikan tombol konfirmasi dengan pilihan bayar. | Disetujui untuk pilot (D-022) · Pelanggan dapat memperbaiki pesanan sebelum berkomitmen, terutama karena Bayar belakangan langsung mengirim tiket ke barista. BL-001, BL-009. |
| R-012 | Tampilkan status pembayaran dan progres penyiapan secara terpisah di HP. Saat halaman dimuat ulang di sesi yang sama, buka kembali pesanan aktif. Ketika barista menandai siap, tampilkan petunjuk menunggu pengantaran di meja. | Disetujui untuk pilot (D-022) · Pelanggan dapat mengikuti pesanan tanpa kembali bertanya ke kasir atau mengirim pesanan kedua. BL-003, BL-009, BL-014. |
| R-013 | Urutkan tiket barista berdasarkan waktu masuk ke antrean produksi. Tampilkan lama tunggu, nomor meja, kode pesanan, jumlah per item, serta pilihan seperti jenis susu. | Disetujui untuk pilot (D-023) · Pesanan prabayar mulai mengantre saat pembayaran terkonfirmasi. Bayar belakangan mulai mengantre saat dikirim. |
| R-014 | Gunakan satu tiket per pesanan. Barista menandai Mulai diracik saat mengambil tiket dan Siap ketika seluruh item pada tiket siap diantar. | Disetujui untuk pilot (D-023) · Satu pembaruan terlihat oleh staf lain agar dua barista tidak mengerjakan tiket yang sama. Pelanggan menunggu semua item untuk satu pengantaran. |
| R-015 | Saat staf mengambil pesanan siap, tandai Sedang diantar. Setelah menyerahkan item di meja yang sesuai, staf menandai Sudah diantar pada tiket tersebut. | Disetujui untuk pilot (D-023) · Staf lain dapat melihat tiket yang sedang dibawa. Pada Bayar belakangan, tagihan tetap terbuka hingga pelunasan atau penutupan sesuai prosedur. |
| R-016 | Pelanggan yang salah memilih item pada pesanan Bayar di outlet dapat membatalkan pesanan aktif dari HP selama pembayaran belum diterima dan belum ada transaksi yang sedang diperiksa. Salin item ke keranjang agar pelanggan dapat memperbaiki dan mengonfirmasi ulang. | Disetujui untuk pilot (D-024) · Kasir melihat kode lama berstatus Dibatalkan. Jika pembayaran sudah berjalan, ikuti R-007. |
| R-017 | Untuk tiket yang sudah masuk ke bar, pelanggan meminta koreksi lewat staf. Sebelum racikan dimulai, staf dapat mengganti opsi dengan harga sama atas persetujuan pelanggan. Perubahan langsung terlihat pada tiket yang sama. Setelah racikan dimulai atau jika harga berubah, kasir meneruskan permintaan ke manajer. | Disetujui untuk pilot (D-024) · Barista bekerja dari satu versi tiket. Perubahan yang memengaruhi biaya atau bahan yang sudah dipakai membutuhkan keputusan operasional. |
| R-018 | Jika pesanan berbayar dibatalkan, kasir mencatat alasan dan nominal, lalu manajer menyetujui pengembalian dana. Pisahkan status Dibatalkan, Pengembalian diproses, dan Dana dikembalikan. Tandai dana kembali setelah ada bukti transaksi atau konfirmasi penyerahan tunai. | Disetujui untuk pilot (D-024) · Jika Bayar belakangan dibatalkan sebelum pembayaran, tutup tagihan sesuai pembatalan yang disetujui tanpa mencatat uang keluar. |
| R-019 | Untuk pelanggan makan di tempat yang memesan langsung di kasir, gunakan menu dan pilihan yang sama dengan QR meja. Kasir memilih meja dan mencatat pembayaran sebelum tiket masuk ke antrean barista. Untuk pelanggan yang sudah memiliki kode, buka pesanan yang ada. | Disetujui untuk pilot (D-025) · Pelanggan tanpa HP tetap dapat dilayani dan pesanan dari meja terhindar dari input ganda. |
| R-020 | Saat menerima pembayaran di kasir, catat metode yang benar-benar digunakan. Untuk tunai, tampilkan uang diterima dan kembalian. Untuk pembayaran nontunai yang dikonfirmasi kasir, catat metode dan referensi bukti yang tersedia. Pembayaran QRIS dari HP yang sudah terverifikasi muncul otomatis di rekap. | Disetujui untuk pilot (D-025) · Total tagihan, uang yang diserahkan pelanggan, dan penerimaan bersih bisa dibedakan saat kasir memeriksa transaksi. |
| R-021 | Kasir mencatat saldo awal laci saat membuka shift dan menghitung uang fisik saat menutupnya. Bandingkan hasil hitung dengan saldo yang diharapkan dari mutasi tunai shift, termasuk refund tunai yang sudah diserahkan. Catat alasan selisih. Tampilkan tagihan terbuka untuk serah terima antarshift. | Disetujui untuk pilot (D-025) · Pembayaran dicatat di shift penerimaan. Tagihan terbuka dan kerugian tercatat terpisah dari uang di laci. |

### Keputusan operasional pelanggan, kasir, dan barista

| ID | Rekomendasi disetujui · D-026 | Contoh hasil yang dapat diperiksa |
| --- | --- | --- |
| R-022 | **Menu di HP dan kasir.** Pakai satu katalog dengan kategori, pencarian nama, harga, pilihan wajib atau opsional, selisih harga, serta catatan singkat per item. Manajer mengelola harga dan opsi. | Dua latte dengan jenis susu berbeda terlihat sebagai dua rincian pada keranjang dan tiket. Pilihan wajib yang kosong ditandai sebelum lanjut. |
| R-023 | **Harga saat checkout.** Tampilkan harga item dan tambahan, subtotal, biaya layanan dan pajak jika dikonfigurasi outlet, lalu total akhir. Simpan rincian harga saat pesanan diterima. | Jika harga berubah saat item masih di keranjang, pelanggan melihat total baru sebelum mengirim. Struk pesanan lama tetap sesuai transaksi awal. |
| R-024 | **Pembayaran QRIS dari satu HP.** Pilih penyedia melalui uji checkout di HP yang sama dengan aplikasi pembayaran. Tampilkan nominal, petunjuk yang benar-benar didukung, tenggat penyedia, dan status saat pelanggan kembali. | Pelanggan kembali dari aplikasi bank dan dapat melihat hasil transaksi yang sama. Konfirmasi penyedia memicu satu tiket. Jika hasilnya tertunda, terapkan R-007. |
| R-025 | **Bukti pembayaran.** Berikan struk digital setelah pembayaran berhasil, dengan kode, meja, rincian item, total, metode dan waktu bayar. Kasir dapat mencari transaksi dan mencetak ulang bila outlet memiliki printer. | Cetak gagal atau cetak ulang tidak menambah transaksi. Untuk Bayar belakangan, rincian tagihan dapat dilihat sebelum struk lunas terbit. |
| R-026 | **Buka, jeda, dan tutup layanan.** Kasir yang bertugas dapat menjeda pesanan baru saat bar kewalahan. Tampilkan alasan di HP. Pesanan yang telah diterima tetap bisa dilacak, disajikan dan dilunasi. | Jika layanan dijeda saat pelanggan menyusun keranjang, isinya tersimpan dan status diperiksa lagi sebelum pesanan dikirim. |
| R-027 | **Meja dan QR.** Manajer dapat mencetak ulang atau mengganti QR meja. Kasir dapat memindahkan tujuan antar atas permintaan pelanggan sebelum penyerahan. Tampilkan perubahan pada HP, kasir dan tiket. | Dua pesanan di meja 07 tetap terpisah ketika salah satunya dipindah ke meja 09. QR yang telah diganti tidak membuka sesi pemesanan baru. |
| R-028 | **Layar kasir.** Gunakan pencarian kode sebagai akses utama, dengan filter meja dan kelompok Menunggu bayar, Tagihan terbuka, Perlu diperiksa, serta Riwayat. Setiap baris menampilkan nominal, metode dan tindakan yang tersedia. | Kasir bisa menemukan tagihan berdasarkan meja saat pelanggan kehilangan kode, lalu mencocokkan item dan total sebelum menerima uang. |
| R-029 | **Konfirmasi pembayaran yang aman diulang.** Kasir meninjau kode, meja, nominal dan metode pada satu layar. Jika dua terminal membuka tagihan yang sama, konfirmasi pertama yang berhasil menyelesaikan transaksi dan kedua layar menampilkan hasil yang sama. | Ketukan ganda atau sambungan putus setelah konfirmasi menghasilkan satu penerimaan, satu struk dan paling banyak satu tiket produksi untuk pesanan. |
| R-030 | **Serah terima laci.** Gunakan satu shift aktif per laci. Catat pemasukan atau pengeluaran kas di luar penjualan dengan alasan dan pelaku. Manajer dapat melihat selisih serta riwayat koreksi setelah tutup. | Uang kembalian, pengambilan kas, refund tunai, dan saldo awal dapat ditelusuri saat hitung fisik. Koreksi setelah tutup dicatat sebagai entri penyesuaian. |
| R-031 | **Layar barista saat ramai.** Sediakan tampilan tiket baru, sedang diracik dan siap, dengan nomor meja dan pilihan bahan mudah dibaca. Gunakan penanda visual tiket baru serta suara opsional. | Dua barista yang mengambil tiket yang sama melihat satu penanggung jawab. Keterlambatan tetap terlihat melalui lama tunggu sejak tiket masuk. |
| R-032 | **Kendala produksi.** Barista dapat menandai item bermasalah beserta alasan. Kasir melihat tiket perlu ditindaklanjuti dan menghubungi pelanggan untuk pengganti atau pembatalan sesuai R-017 dan R-018. | Jika susu pilihan baru diketahui habis setelah tiket masuk, semua staf melihat item terdampak. Tiket baru bisa ditandai Siap setelah semua item yang akan disajikan selesai. |
| R-033 | **Pemulihan koneksi.** HP menyimpan keranjang selama sesi. Layar staf menampilkan tanda koneksi terputus dan waktu pembaruan terakhir. Setelah tersambung, ambil status pesanan, pembayaran dan tiket terbaru sebelum mengulangi tindakan. | Jika jaringan putus sesudah pelanggan menekan Kirim, sistem memeriksa hasil kiriman pertama. KDS memuat ulang antrean aktif tanpa membuat tiket tambahan. Mode transaksi penuh saat offline masuk fase setelah pilot. |
| R-034 | **Akses dan riwayat tindakan.** Gunakan akun staf per orang. Pelanggan hanya melihat pesanannya, barista mengelola produksi, kasir mengelola pembayaran, dan manajer meninjau tindakan yang memerlukan persetujuan. | Riwayat koreksi tiket, perpanjangan tenggat, refund, dan kerugian memuat pelaku, waktu, pesanan, serta alasan jika diwajibkan. |
| R-035 | **Ringkasan untuk evaluasi.** Per outlet dan shift, tampilkan penerimaan per metode, refund selesai, kerugian disetujui, tagihan terbuka, serta jumlah pesanan per jalur. Untuk pilot ukur waktu antre kasir dan durasi tiket dari masuk hingga siap, kemudian siap hingga diantar. | Manajer dapat membuka transaksi sumber. Contoh kasus saat evaluasi adalah antrean kasir membaik tetapi waktu tunggu di bar meningkat. |
| R-036 | **Batas pilot dan uji satu shift.** Fokuskan uji awal pada makan di tempat di satu outlet. Tempatkan takeaway, pesan antar, penggabungan atau pembagian tagihan, serta multi-outlet pada fase berikut. Uji layanan dari buka sampai tutup dengan pelanggan, kasir, barista dan staf antar. | Simulasikan tiga jalur bayar, dua pelanggan satu meja, pembayaran tertunda, koreksi, refund, gangguan koneksi, pengantaran, dan serah terima tagihan. Verifikasi jumlah tiket, penerimaan dan tagihan akhir. |


## Product Vision

**D-001 · Disepakati pada 6 Desember 2026.** Masalah utama yang ingin diselesaikan adalah antrean kasir saat jam ramai. Pelanggan yang sudah duduk perlu bisa memesan dan membayar dari meja. Pada jalur prabayar, sesudah pembayaran berhasil, pesanan langsung muncul di layar barista tanpa perlu diketik ulang oleh kasir.

**D-002 · Disepakati pada 6 Desember 2026.** Saat ramai, pelanggan paling sering membayar dengan memindai QRIS di kasir melalui mobile banking atau e-wallet. KopiHub perlu mendukung QRIS dari meja serta setidaknya satu metode selain QRIS yang bisa diselesaikan sendiri oleh pelanggan dari HP.

**D-003 · Disepakati pada 6 Desember 2026.** Pelanggan memilih cara bayar saat checkout. Pilihan yang disebut adalah QRIS dan transfer bank melalui Virtual Account (VA). Alur ini tidak memerlukan pengalihan ke halaman e-wallet. Midtrans menjadi contoh pengalaman checkout. Transfer VA dijadwalkan setelah MVP melalui D-004. Penyedia QRIS dipilih melalui uji satu HP sebelum integrasi.

**D-004 · Disepakati pada 6 Desember 2026.** Pada rancangan awal pilot, pelanggan yang memesan dari meja memilih antara QRIS dari HP dan bayar di outlet. Transfer VA (D-003) masuk backlog setelah MVP. D-012 menambahkan Bayar belakangan sebagai pilihan ketiga.

**D-005 · Disepakati pada 6 Desember 2026.** Untuk bayar di outlet, pelanggan memesan dari meja lalu datang ke kasir hanya untuk membayar. Kasir membuka pesanan yang sudah dibuat dan mengonfirmasi pembayaran setelah menerimanya. Konfirmasi ini membuat pesanan langsung muncul di layar barista.

**D-006 · Disepakati pada 6 Desember 2026.** Setelah pelanggan memilih Bayar di outlet, HP menampilkan kode pesanan singkat yang bisa ditunjukkan atau disebutkan di kasir. Kasir membuka pesanan menggunakan kode tersebut dan mengonfirmasi pembayaran setelah menerimanya. Setiap kode membedakan pesanan yang masih menunggu pembayaran di outlet, termasuk pesanan terpisah dari meja yang sama.

**D-007 · Disepakati pada 6 Desember 2026.** Untuk pilot, pesanan Bayar di outlet yang belum dibayar otomatis kedaluwarsa setelah 15 menit. Pelanggan melihat batas waktu pembayaran di HP bersama kode pesanan. Acuan awal 15 menit untuk perencanaan adalah saat kode diterbitkan. Penerimaan yang sedang berlangsung atau meragukan mengikuti pemeriksaan pada D-027.

**D-008 · 6 Desember 2026.** Untuk pilihan Bayar belakangan, pesanan langsung muncul di layar barista saat pelanggan mengirimnya. Pelanggan dapat menikmati minumannya dan melunasi tagihan sebelum pulang.

**D-009 · 6 Desember 2026.** Outlet dapat memperpanjang durasi Bayar di outlet sebelum pesanan diracik saat antrean kasir panjang. Durasi awalnya 15 menit (D-007). Durasi baru berlaku untuk pesanan baru dan ikut memperpanjang tenggat pesanan yang masih menunggu pembayaran. Tenggat pesanan aktif dihitung dari waktu penerbitan kode dan diperbarui di HP pelanggan.

**D-010 · Disepakati pada 6 Desember 2026.** Kasir boleh langsung memperpanjang tenggat bayar di outlet saat antrean panjang tanpa menunggu persetujuan manajer.

**D-011 · Disepakati pada 6 Desember 2026.** Ketika periode perpanjangan berakhir, durasi untuk pesanan baru otomatis kembali ke 15 menit. Pesanan yang sudah mendapat perpanjangan tetap memakai tenggat yang tampil di HP pelanggan.

**D-012 · Disepakati pada 6 Desember 2026.** Bayar belakangan masuk pilot. Kasir melihat daftar tagihan terbuka, membuka tagihan yang akan dilunasi, lalu mengonfirmasi pembayaran sebelum pelanggan pulang.

**D-013 · Disepakati pada 6 Desember 2026.** QR pemesanan mengidentifikasi nomor meja. Setiap pesanan dari QR membawa nomor meja tersebut.

**D-014 · Disepakati pada 6 Desember 2026.** Pada pilot, setiap pesanan Bayar belakangan memiliki tagihan dan kode pesanan sendiri. Beberapa tagihan dapat menampilkan nomor meja yang sama. Kasir membuka tagihan menggunakan kode pelanggan dan mengonfirmasi pelunasan untuk pesanan tersebut saja.

**D-015 · Disepakati pada 6 Desember 2026.** Pada pilot, jika pelanggan Bayar belakangan sudah pergi dan tagihannya tidak dapat ditagih lagi, kasir mengajukan penutupan sebagai kerugian dengan alasan wajib. Tagihan ditutup sebagai kerugian setelah manajer menyetujui pengajuan tersebut.

**D-016 · Disepakati pada 6 Desember 2026.** Pada pilot, barista menandai pesanan siap, lalu staf mengantarkannya ke nomor meja yang tercantum pada pesanan. Pelanggan menunggu di meja.

**D-017 · Disepakati pada 6 Desember 2026.** Setelah MVP, pelanggan dapat memilih Ambil di bar untuk pesanan tertentu. Pesanan lain tetap dapat diantar ke meja.

**D-018 · Keputusan Anda · Pilot.** Staf menandai menu atau pilihan bahan yang habis secara manual. Jika susu oat habis, pelanggan masih dapat memesan latte dengan pilihan susu lain yang tersedia.

**D-019 · Keputusan Anda · Setelah MVP.** Ketersediaan menu dan pilihan bahan akan dapat ditentukan secara otomatis berdasarkan stok bahan dan takaran resep.

**D-020 · Keputusan Anda.** R-001 hingga R-008 disetujui. Rincian pemulihan pesanan yang terlambat dibayar dibahas tersendiri pada R-009.

**D-021 · Keputusan Anda.** R-009 disetujui untuk pilot. Pelanggan atau kasir dapat memulai pesan ulang dari pesanan Bayar di outlet yang kedaluwarsa dan belum dibayar.

**D-022 · Keputusan Anda.** R-010, R-011, dan R-012 masuk pilot. Pelanggan membuka menu sebagai tamu, meninjau pesanan sebelum mengirim, dan melihat kembali progres serta pembayaran pesanannya sendiri.

**D-023 · Keputusan Anda.** R-013, R-014, dan R-015 masuk pilot. Tiket tertua dalam antrean produksi tampil lebih dulu. Setiap pesanan diracik dan diantar sebagai satu tiket, dengan progres bersama dari Mulai diracik hingga Sudah diantar.

**D-024 · Keputusan Anda.** R-016 hingga R-018 masuk pilot. Pelanggan dapat mengoreksi pesanan Bayar di outlet sebelum membayar. Staf menangani perubahan pada tiket produksi, dan pengembalian dana memerlukan persetujuan manajer serta bukti penyelesaian.

**D-025 · Keputusan Anda.** R-019 hingga R-021 masuk pilot. Kasir melayani pemesanan langsung untuk makan di tempat, mencatat metode pembayaran aktual, dan melakukan hitung kas serta serah terima tagihan saat pergantian shift. Sistem inventory dijadwalkan setelah pilot. Penandaan manual ketersediaan menu dan opsi bahan tetap bagian operasional pilot sesuai D-018.

**D-026 · Keputusan Anda.** R-022 hingga R-036 disetujui sesuai pembagian fase. BL-032 hingga BL-046 melengkapi pilot makan di tempat di satu outlet. BL-047 hingga BL-052 masuk pengembangan lanjutan. Kriteria lanjutan merangkum hasil minimum untuk perencanaan. Rincian kanal, kebijakan, dan urutan rilis lanjutan ditetapkan pada fase tersebut.

**D-027 · Keputusan Anda.** R-037 hingga R-049 disetujui untuk pilot. Aturan pada tabel pemicu di Product Scope dan FR-052 hingga FR-064 merangkum perubahan lintas peran.

**D-028 · Keputusan Anda.** R-050, R-051 dan R-053 masuk pilot. R-052 menjadi syarat sebelum pilot dibuka. Discovery dapat beralih ke inventory setelah peninjauan alur pelanggan, POS, produksi, pengantaran, dan pengecualian transaksi.

**D-029 · Keputusan Anda.** R-054 hingga R-058 masuk fase inventory setelah MVP. Untuk porsi terakhir pada alur prabayar, pesanan valid pertama mendapat cadangan untuk menyelesaikan pembayaran. Prioritas dihitung sejak checkout diterima sistem. Aturan Bayar belakangan mengikuti D-012 dan R-056. Tenggat serta pemeriksaan pembayaran meragukan mengikuti keputusan kasir dan QRIS yang berlaku.

**D-030 · Keputusan Anda.** R-059 hingga R-063 masuk inventory setelah MVP. Penerimaan memakai jumlah layak, bahan mudah rusak dilacak per lot, dan opname menghormati mutasi selama produksi. Peringatan isi ulang serta ketersediaan memperhitungkan cadangan aktif. Staf tetap dapat menutup opsi karena kondisi operasional.

**D-031 · Keputusan Anda.** R-064 hingga R-068 disetujui untuk inventory setelah MVP. Pesanan pemasok ditelusuri sampai penerimaan dan retur. Lot bermasalah dapat dikarantina, produksi bahan setengah jadi memakai hasil aktual, dan komponen biaya bahan dihitung dari lot yang terpakai.

**D-032 · Keputusan Anda.** R-069 hingga R-073 masuk fase inventory setelah MVP. Peralihan memperhitungkan pesanan aktif. Penutupan sisa pembelian, silsilah lot, masa pakai per wadah dan biaya hasil batch dilacak sampai transaksi sumbernya.

**D-033 · Keputusan Anda.** R-074 hingga R-077 disetujui untuk inventory setelah MVP. Mutasi internal mempertahankan identitas lot, cadangan pesanan bisa dialokasikan ulang ke lot layak, ukuran kemasan mengikuti penerimaan asal, dan faktur susulan menghasilkan penyesuaian biaya yang dapat ditelusuri.

**D-034 · Keputusan Anda.** Seluruh R-078 hingga R-091 dan batas paket inventory satu outlet disetujui setelah MVP. Kriteria penerimaan untuk aturan ini berada pada AC-095 hingga AC-108.

### Keputusan pilot setelah technical review

**D-035 · Disetujui oleh Product Owner.** Keputusan C-01 sampai C-06 berikut menjadi acuan ketika rincian historis berbeda.

| Temuan | Keputusan pilot | SRS dan kriteria penerimaan |
| --- | --- | --- |
| C-01 | Untuk koreksi item lebih mahal pada pesanan lunas sebelum penyerahan, hentikan layanan asal, selesaikan refund penuh, lalu minta pelanggan mengonfirmasi harga dan ketersediaan pesanan pengganti. Pengganti memiliki kode dan pembayaran sendiri serta tautan ke asal. | FR-054, AC-056 |
| C-02 | Batasi refund kumulatif terhadap dana asal, termasuk refund yang sudah disetujui tetapi belum cair. Cegah pelunasan dan pencatatan kerugian pada order yang sama. Penerimaan dan pengeluaran tunai memakai laci aktual. Ketidakpastian perpindahan uang dituntaskan sebelum pencairan ulang atau tutup laci. | FR-013, FR-027, FR-057, AC-014, AC-029, AC-040, AC-059 |
| C-03 | Kasir mencatat Mulai menerima pembayaran sebelum menerima uang atau memproses pembayaran. Tenggat tercapai ketika hasil belum pasti mengubah status menjadi Perlu diperiksa. Kasir lain melihat percobaan yang sama. | FR-053, AC-008, AC-010, AC-011, AC-055 |
| C-04 | Dana sah yang masuk pada order EXPIRED atau CANCELLED dicatat terhadap percobaan asal dan diselesaikan lewat refund dengan persetujuan manajer. Order terminal tetap terminal. Pesanan OPEN yang sedang diperiksa dapat disiapkan setelah pembayaran dalam tenggat terbukti cocok. | FR-053, AC-055 |
| C-05 | Satu percobaan QRIS yang masih dapat dibayar atau belum pasti per pesanan. Jika permintaan ke penyedia timeout, cari hasil lewat referensi asal sebelum menerbitkan QR baru. Webhook dan pemeriksaan status mengikuti keputusan yang sama. | FR-053, FR-063, AC-035, AC-054, AC-055, AC-065 |
| C-06 | Pembatalan saat Sedang diantar efektif setelah pengantar aktif mengonfirmasi item belum diserahkan dan sudah ditarik. Bila sudah diserahkan, catat penyerahan dan tutup jalur pembatalan prapenyerahan. Refund ditahan sampai hasil pengantaran pasti. | FR-055, FR-060, AC-057, AC-062 |

## Product Scope

**Pemicu tiket dan pelunasan yang berlaku di pilot (D-027)**

| Pilihan bayar | Tiket pertama terbit saat | Setelah pelunasan |
| --- | --- | --- |
| QRIS dari HP | Penyedia mengonfirmasi dana untuk pesanan yang cocok. Kasus meragukan masuk pemeriksaan. | Catat satu penerimaan dan terbitkan struk. |
| Bayar di outlet sebelum diracik | Kasir mengonfirmasi pembayaran yang diterima. | Catat satu penerimaan dan terbitkan struk. |
| Bayar belakangan | Pesanan pelanggan diterima. | Tutup tagihan dan terbitkan struk. Produksi melanjutkan tiket asal. |

| Cakupan | Posisi saat ini |
| --- | --- |
| Inti MVP yang disepakati | Pesan di meja atau POS, produksi sesuai pemicu pembayaran, pengantaran ke meja, dan pelunasan per pesanan. |
| Pembayaran MVP | Checkout menawarkan QRIS dari HP, Bayar di outlet sebelum diracik, dan Bayar belakangan. Pada dua pilihan prabayar, konfirmasi pembayaran memicu tiket barista (D-004, D-005, D-012). |
| Batas bayar di kasir | Batas awal 15 menit terlihat bersama kode pesanan. Kasir dapat memperpanjangnya saat antrean panjang. Saat periode berakhir, pesanan baru kembali ke 15 menit dan pesanan yang sudah diperpanjang memakai tenggat masing-masing (D-007, D-009, D-010, D-011). |
| Bayar belakangan dalam MVP | Tiket langsung terbit saat pesanan dikirim. Kasir melihat tagihan terbuka dan mengonfirmasi pelunasan sebelum pelanggan pulang (D-008, D-012). |
| Pembayaran setelah MVP | Transfer VA menjadi pilihan pembayaran mandiri untuk fase lanjutan (D-003, D-004). |
| QR meja dalam MVP | Pelanggan memindai QR di meja. Nomor meja terlihat di HP dan ikut tercantum pada pesanan di layar barista serta kasir (D-013). |
| Pesan ulang dalam MVP | Pelanggan yang terlambat membayar di kasir dapat memakai kembali isi pesanan setelah harga dan ketersediaan diperiksa (D-021). |
| Pengalaman pelanggan dalam MVP | Akses tamu lewat QR meja, ringkasan dengan tindakan sesuai pilihan bayar, dan pelacakan pesanan pribadi selama sesi yang sama (D-022). |
| Produksi dan pengantaran MVP | Barista melihat urutan serta lama tunggu tiket, mengambil satu tiket untuk diracik, dan menandainya siap setelah semua item selesai. Staf mencatat pengambilan dan penyerahan tiket di meja (D-023). |
| Koreksi dan pembatalan MVP | Alur koreksi mengikuti status pembayaran, progres racikan, dan dampak harga. Kasir dapat mengajukan refund atas pesanan berbayar yang dibatalkan (D-024). |
| POS dan shift dalam MVP | Pemesanan langsung di kasir, pencatatan penerimaan per metode, saldo awal, hitung kas, dan serah terima tagihan (D-025). |
| Kesiapan sebelum pilot | Latihan pemulihan data dan rekonsiliasi hasil pemulihan harus selesai sebelum layanan pilot dibuka (R-052, BL-055). |
| Pemulihan layanan dan akses pilot | Racik ulang per item, pemulihan akun staf, pencabutan sesi perangkat, serta aksesibilitas HP dan POS (R-050, R-051, R-053). |
| Tagihan Bayar belakangan dalam MVP | Satu pesanan menghasilkan satu tagihan yang dilunasi secara terpisah dengan kode pesanan, termasuk ketika satu meja memesan beberapa kali (D-014). |
| Tagihan tidak tertagih dalam MVP | Kasir mengajukan tagihan tertentu untuk ditutup sebagai kerugian. Manajer meninjau alasan dan memutuskan pengajuan (D-015). |
| Penyerahan pesanan dalam MVP | Staf mengantar pesanan siap ke meja yang tertera pada tiket (D-013, D-016). |
| Penyerahan pesanan setelah MVP | Pelanggan dapat memilih Ambil di bar per pesanan (D-017). |
| Ketersediaan dalam MVP | Staf mengatur ketersediaan menu dan pilihan bahan secara manual (D-018). |
| Inventory setelah MVP | Satuan bahan, versi resep, cadangan berurutan, pemakaian produksi, koreksi, racik ulang, mutasi dan hitung fisik mendukung ketersediaan otomatis per kombinasi menu (D-019, D-029). |
| Kontrol inventory setelah MVP | Penerimaan parsial, lot dan kedaluwarsa, opname berjalan, peringatan isi ulang dan status Habis manual yang terhubung dengan hasil resep (D-030, BL-062 hingga BL-066). |
| Pembelian, produksi dan biaya setelah MVP | Pesanan pembelian dan sisa kiriman, koreksi atau retur setelah penerimaan, karantina lot, batch olahan dan biaya bahan aktual per racikan (D-031, BL-067 hingga BL-071). |
| Peralihan dan penelusuran inventory setelah MVP | Saldo awal dengan cadangan pesanan aktif, sisa pembelian yang dibatalkan, lot bahan ke batch hasil, waktu buka wadah, dan biaya hasil aktual (D-032, BL-072 hingga BL-076). |
| Lokasi, pemenuhan cadangan dan biaya susulan setelah MVP | Perpindahan dalam outlet, realokasi menurut prioritas pesanan, konversi per penerimaan serta penyesuaian nilai lot dan pemakaian (D-033, BL-077 hingga BL-080). |
| Paket inventory satu outlet setelah MVP | R-078 hingga R-091 melengkapi hak staf, data, pengadaan, mutu, produksi, rekonsiliasi, biaya, laporan dan aktivasi (D-034, BL-081 hingga BL-094). |
| Cakupan tambahan pilot | Katalog dan harga bersama, QRIS satu HP, struk, kontrol layanan dan meja, POS dan laci, koordinasi barista, pemulihan koneksi, otorisasi, laporan dan uji satu shift (D-026, BL-032 hingga BL-046). |
| Setelah pilot (D-026) | Transaksi penuh saat offline, takeaway, pesan antar, penggabungan dan pembagian tagihan, serta multi-outlet (BL-047 hingga BL-052). Transfer VA, opsi ambil di bar dan inventory mengikuti keputusan fase lanjutan sebelumnya. |
| Di luar cakupan produk | Belum ada fitur yang disepakati untuk dikeluarkan. |

## User Personas

| Peran dalam alur D-001 | Kebutuhan pada jam ramai |
| --- | --- |
| Pelanggan yang sudah duduk | Menyelesaikan pemesanan dan pembayaran dari meja tanpa mengantre di kasir. |
| Barista | Melihat pesanan yang siap diracik. Pada alur prabayar, tiket muncul setelah pelunasan. Pada Bayar belakangan, tiket muncul saat pesanan dikirim. |
| Staf yang mengantar | Melihat pesanan yang telah ditandai siap oleh barista beserta nomor meja tujuannya. |
| Kasir | Membuka pesanan dan mengonfirmasi pembayaran tanpa mengetik ulang item. Dapat langsung memperpanjang tenggat saat antrean panjang. |
| Manajer outlet | Memeriksa alasan kasir dan nominal tagihan sebelum menyetujui atau menolak penutupan sebagai kerugian. |

## Software Requirements Specification (SRS)

| ID | Kebutuhan fungsional yang disepakati | Keputusan | Backlog |
| --- | --- | --- | --- |
| FR-001 | Pelanggan dapat membuat pesanan dari mejanya. | D-001 | BL-001 |
| FR-002 | Pelanggan dapat membayar pesanan tersebut dari meja. | D-001 | BL-002 |
| FR-003 | Pada kedua jalur prabayar, pesanan otomatis tampil di layar barista setelah pembayaran terkonfirmasi, baik melalui QRIS maupun konfirmasi kasir di outlet. | D-001, D-005 | BL-003 |
| FR-004 | Pada pilot, pelanggan dapat membayar pesanan dengan QRIS dari meja menggunakan HP. | D-002, D-004 | BL-004 |
| FR-005 | Setelah MVP, pelanggan dapat memilih transfer VA pada checkout dan membayar pesanan sendiri dari HP di meja melalui aplikasi bank. | D-002, D-003, D-004 | BL-005 |
| FR-006 | Pelanggan dapat memilih bayar di outlet saat checkout dan mendatangi kasir. Kasir dapat membuka pesanan dari meja dan mengonfirmasi pembayarannya tanpa mengetik ulang item. | D-004, D-005 | BL-006 |
| FR-007 | Pelanggan yang memilih Bayar di outlet atau Bayar belakangan mendapat kode singkat di HP. Kasir dapat menggunakan kode yang ditunjukkan atau disebutkan untuk membuka satu pesanan yang sesuai. | D-006, D-014 | BL-007 |
| FR-008 | Untuk Bayar di outlet sebelum diracik, HP menampilkan tenggat bersama kode pesanan. Pesanan tanpa pembayaran atau transaksi tertunda saat tenggat otomatis kedaluwarsa. Dana atau hasil yang belum jelas masuk Perlu diperiksa. Durasi awalnya 15 menit. | D-007, D-009 | BL-008 |
| FR-009 | Pada Bayar belakangan, pesanan langsung masuk ke layar barista saat dikirim. Kasir melihat satu tagihan terbuka per pesanan beserta kode, nomor meja, dan total. Kasir dapat membuka rinciannya lewat kode dan mengonfirmasi pelunasan tagihan itu saja sebelum pelanggan pulang. | D-008, D-012, D-014 | BL-009 |
| FR-010 | Kasir dapat langsung memperpanjang durasi Bayar di outlet sebelum diracik tanpa persetujuan manajer. Durasi baru berlaku untuk pesanan baru dan pesanan aktif yang masih menunggu pembayaran. HP pelanggan menampilkan tenggat terbaru berdasarkan waktu penerbitan kode. | D-007, D-009, D-010 | BL-010 |
| FR-011 | Saat periode perpanjangan berakhir, pesanan baru Bayar di outlet otomatis memakai durasi 15 menit. Pesanan yang sudah diperpanjang tetap memakai tenggat yang telah ditampilkan. | D-011 | BL-011 |
| FR-012 | QR di setiap meja membuka menu dengan nomor meja yang sesuai. Pesanan menggunakan nomor itu secara otomatis pada ketiga alur pembayaran. | D-013 | BL-012 |
| FR-013 | Kasir wajib mengisi alasan untuk mengajukan tagihan Bayar belakangan yang tidak tertagih. Tagihan tetap terbuka selama menunggu persetujuan atau jika ditolak. Persetujuan manajer menutup tagihan terkait dan mencatat nominalnya sebagai kerugian. | D-015 | BL-013 |
| FR-014 | Barista dapat menandai pesanan siap. Staf dapat mengenali pesanan siap beserta nomor meja tujuan, dan pelanggan mendapat petunjuk untuk menunggu di meja. | D-013, D-016 | BL-014 |
| FR-015 | Setelah MVP, pelanggan dapat memilih Ambil di bar saat memesan. Pelanggan dan staf dapat melihat cara penyerahan yang dipilih untuk pesanan tersebut. | D-017 | BL-015 |
| FR-016 | Staf dapat menandai menu atau pilihan bahan habis secara manual. Pelanggan tetap dapat memesan kombinasi yang tersedia. | D-018 | BL-016 |
| FR-017 | Setelah MVP, sistem menghitung ketersediaan kombinasi menu dan pilihan bahan dari stok serta takaran resep. | D-019 | BL-017 |
| FR-018 | Untuk pesanan Bayar di outlet yang kedaluwarsa tanpa pembayaran atau transaksi tertunda, pelanggan atau kasir dapat menyalin pesanan, memeriksa ulang meja, harga dan ketersediaan, lalu menerbitkan satu pengganti dengan kode serta tenggat baru setelah konfirmasi pelanggan. | D-021 | BL-019 |
| FR-019 | QR membuka menu langsung dengan nomor meja terlihat. Pemesanan tanpa instalasi, akun, atau nomor HP wajib. Akses pelanggan dibatasi pada pesanan dari sesinya sendiri. | D-022, R-010 | BL-020 |
| FR-020 | Sebelum mengirim, pelanggan dapat memeriksa meja, item, opsi bahan, jumlah, total akhir, serta kapan harus membayar. Tindakan konfirmasi sesuai jalur pembayaran. | D-022, R-011 | BL-021 |
| FR-021 | Pelanggan melihat progres produksi dan status pembayaran secara terpisah, dapat memulihkan pesanan aktif setelah memuat ulang pada sesi yang sama, dan mendapat petunjuk menunggu di meja saat pesanan siap. | D-022, R-012 | BL-022 |
| FR-022 | Urutkan tiket dari waktu masuk produksi dan tampilkan lama tunggu, meja, kode, jumlah per item serta pilihan bahan. Waktu masuk mengikuti konfirmasi pembayaran prabayar atau pengiriman pesanan Bayar belakangan. | D-023, R-013 | BL-023 |
| FR-023 | Barista menandai satu tiket per pesanan Mulai diracik dan kemudian Siap ketika semua item selesai. Progres tiket terlihat di layar staf lain. | D-023, R-014 | BL-024 |
| FR-024 | Staf menandai tiket siap sebagai Sedang diantar ketika diambil dan Sudah diantar setelah penyerahan. Perubahan berlaku per tiket dan status pembayaran dikelola tersendiri. | D-023, R-015 | BL-025 |
| FR-025 | Pelanggan dapat membatalkan pesanan Bayar di outlet yang aktif melalui HP sebelum pembayaran diterima dan selama tidak ada transaksi yang sedang diperiksa. Kasir melihat kode lama dibatalkan. Pelanggan dapat mengubah isi keranjang dan mengonfirmasi ulang. | D-024, R-016 | BL-026 |
| FR-026 | Untuk tiket di bar, staf dapat mengubah pilihan seharga sebelum racikan dimulai dengan persetujuan pelanggan. Perubahan langsung tampak di tiket yang sama. Kasir meneruskan koreksi ke manajer jika racikan sudah dimulai atau harga berubah. | D-024, R-017 | BL-027 |
| FR-027 | Untuk pembatalan pesanan berbayar, kasir mencatat alasan dan nominal pengembalian untuk persetujuan manajer. Status pengembalian dapat dilacak sampai dana benar-benar dikembalikan. Pembatalan layanan yang disetujui menutup atau merevisi tagihan terkait. Minuman yang telah diserahkan dan tidak tertagih mengikuti FR-013. | D-024, R-018 | BL-028 |
| FR-028 | Kasir membuat pesanan makan di tempat dari katalog yang sama dengan QR, memilih meja, lalu menerima pembayaran agar tiket masuk ke antrean produksi. Kode pesanan lama membuka pesanan yang sudah ada. | D-025, R-019 | BL-029 |
| FR-029 | Catat metode aktual, uang diterima dan kembalian untuk tunai, atau referensi bukti yang tersedia untuk nontunai. QRIS dari HP masuk otomatis ke rekap setelah terverifikasi. | D-025, R-020 | BL-030 |
| FR-030 | Kasir memasukkan saldo awal dan hitung fisik akhir shift, mencocokkan mutasi tunai termasuk refund selesai, serta mencatat alasan selisih. Tagihan terbuka dapat diserahterimakan dan pembayaran masuk ke shift penerimaan. | D-025, R-021 | BL-031 |
| FR-031 | Tampilkan katalog yang sama di HP dan POS, dengan kategori, pencarian, harga, pilihan wajib atau opsional, tambahan harga dan catatan per item. Manajer mengelola harga dan opsi. | D-026, R-022 | BL-032 |
| FR-032 | Hitung rincian harga dengan tarif outlet yang berlaku dan simpan harga ketika pesanan diterima. | D-026, R-023 | BL-033 |
| FR-033 | Uji calon penyedia di perangkat yang juga dipakai untuk membayar. Sertakan nominal, petunjuk, tenggat penyedia, dan pemulihan status saat kembali. | D-026, R-024 | BL-034 |
| FR-034 | Terbitkan struk digital setelah pelunasan. Kasir dapat menemukan transaksi serta mencetak ulang bila printer tersedia. | D-026, R-025 | BL-035 |
| FR-035 | Tampilkan status layanan dan alasan jeda. Kasir dapat menjeda penerimaan pesanan baru sambil melayani pesanan aktif. | D-026, R-026 | BL-036 |
| FR-036 | Manajer dapat mencetak ulang atau mengganti QR. Kasir dapat memindahkan tujuan antar satu pesanan sebelum diserahkan. | D-026, R-027 | BL-037 |
| FR-037 | Cari pesanan lewat kode atau filter meja. Kelompokkan menunggu bayar, tagihan terbuka, perlu diperiksa, dan riwayat. | D-026, R-028 | BL-038 |
| FR-038 | Tampilkan kode, meja, nominal dan metode sebelum konfirmasi. Pastikan pengulangan tindakan memakai hasil pelunasan yang sama. | D-026, R-029 | BL-039 |
| FR-039 | Batasi satu shift aktif per laci. Simpan alasan dan pelaku mutasi kas di luar penjualan. Catat koreksi setelah tutup sebagai penyesuaian. | D-026, R-030 | BL-040 |
| FR-040 | Kelompokkan tiket baru, diracik dan siap. Tampilkan detail meja, pilihan bahan, lama tunggu dan penanggung jawab. Sediakan penanda visual serta suara opsional. | D-026, R-031 | BL-041 |
| FR-041 | Barista menandai item dan alasannya. Kasir menindaklanjuti dengan pelanggan melalui prosedur penggantian atau pembatalan. | D-026, R-032 | BL-042 |
| FR-042 | Pertahankan keranjang sesi, tampilkan kondisi koneksi dan waktu pembaruan layar staf, lalu periksa hasil tindakan dan muat status terbaru saat tersambung. | D-026, R-033 | BL-043 |
| FR-043 | Gunakan akun staf individual, batasi aksi per peran serta akses pelanggan per sesi. Rekam pelaku, waktu, pesanan dan alasan yang diwajibkan. | D-026, R-034 | BL-044 |
| FR-044 | Gabungkan penerimaan, refund selesai, kerugian disetujui, tagihan terbuka, jumlah pesanan per jalur, serta waktu antre, produksi, dan pengantaran. | D-026, R-035 | BL-045 |
| FR-045 | Uji makan di tempat pada satu outlet bersama pelanggan, kasir, barista dan staf antar dari buka hingga tutup. | D-026, R-036 | BL-046 |
| FR-046 | Dukung pencatatan transaksi yang diizinkan ketika outlet terputus dan rekonsiliasi sesudah terhubung. | D-026, R-033 | BL-047 |
| FR-047 | Tambahkan alur pesanan dibawa pulang dengan identitas pesanan dan penyerahan kepada pelanggan. | D-026, R-036 | BL-048 |
| FR-048 | Dukung pesanan dengan tujuan pengantaran di luar outlet. | D-026, R-036 | BL-049 |
| FR-049 | Gabungkan tagihan yang memenuhi syarat untuk satu pelunasan yang dapat ditelusuri. | D-026, R-036 | BL-050 |
| FR-050 | Dukung pelunasan satu tagihan oleh lebih dari satu pembayar. | D-026, R-036 | BL-051 |
| FR-051 | Tambahkan konteks outlet untuk pemesanan, kewenangan staf, dan laporan. | D-026, R-036 | BL-052 |
| FR-052 | Jadikan tabel alur terkini sebagai acuan SRS. QRIS memicu tiket saat dana terverifikasi, prabayar di outlet saat kasir mengonfirmasi, dan Bayar belakangan saat pelanggan mengirim. Pelunasan berikutnya hanya memperbarui tagihan dan struk. Tandai keputusan historis yang disempurnakan. | D-027, R-037 | BL-003, BL-009, BL-035 |
| FR-053 | Kasir menjalankan Mulai menerima pembayaran sebelum menerima dana. Validasi tenggat dan catat satu percobaan. Bila hasil belum pasti pada tenggat, tahan penagihan, pesan ulang dan tiket prabayar hingga hasil dicocokkan. QRIS memakai satu percobaan aktif atau belum pasti yang dapat dicari lewat referensi asal. Dana QRIS pada order terminal dicatat dan diteruskan ke refund dengan persetujuan manajer. Order OPEN yang sedang diperiksa dapat dilunasi bila pembayaran tepat waktu terbukti cocok. | D-027, R-038 dan D-035 | BL-006, BL-008, BL-019, BL-034, BL-039 |
| FR-054 | Simpan perubahan per item, persetujuan pelanggan, dan keputusan manajer. Hitung ulang biaya, pajak dan selisih. Tagihan terbuka memakai total revisi. Untuk koreksi ke item lebih mahal sebelum penyerahan pada pesanan lunas, batalkan pesanan asal dan selesaikan refund penuh sebelum pelanggan mengonfirmasi pesanan baru tertaut. | D-027, R-039 dan D-035 | BL-027, BL-028, BL-033, BL-042 |
| FR-055 | Pelanggan pergi setelah menerima minuman diarahkan ke kerugian. Pada pembatalan saat Sedang diantar, beri instruksi berhenti ke pengantar aktif. Terapkan pembatalan dan lanjutkan refund setelah pengantar memastikan item belum diserahkan dan sudah ditarik. Jika sudah diserahkan, catat penyerahan dan tutup jalur pembatalan prapenyerahan. | D-027, R-040 dan D-035 | BL-013, BL-025, BL-028, BL-045 |
| FR-056 | Validasi meja, status layanan, harga dan opsi pada saat pesanan diterima. Jika ada perubahan, tampilkan ringkasan revisi untuk disetujui pelanggan. Setelah diterima, gunakan rincian tersebut pada tagihan, QRIS dan tiket. | D-027, R-041 | BL-001, BL-004, BL-009, BL-016, BL-033, BL-036 |
| FR-057 | Pisahkan waktu transaksi, konfirmasi dana dan shift tindakan. Kunci pesanan saat membandingkan pelunasan, kerugian serta kuota refund tertunda dan selesai. Catat penerimaan dan refund tunai pada laci aktif aktual. Tahan tutup laci saat perpindahan tunai belum pasti. Teruskan refund yang belum mulai cair serta pembayaran bermasalah yang tidak melibatkan ketidakpastian kas fisik dalam serah terima. Rekonsiliasikan QRIS terlambat lewat referensi penyedia. | D-027, R-042 dan D-035 | BL-028, BL-030, BL-031, BL-040, BL-045 |
| FR-058 | Gunakan kode unik di antara pesanan yang bisa dilunasi, termasuk tagihan lintas shift. Batasi pencarian kode ke staf. Tampilkan penanda tambahan seperti waktu atau nomor struk sementara. Bila identitas masih ambigu, kasir menunda konfirmasi sampai pesanan dapat dicocokkan dengan pelanggan. | D-027, R-043 | BL-007, BL-009, BL-020, BL-038 |
| FR-059 | Dalam satu sesi tampilkan semua pesanan milik pelanggan berikut kode dan status per pesanan. Periksa meja aktif sebelum pesanan susulan. Saat kunjungan berakhir atau QR dicabut, minta pemindaian QR aktif untuk pemesanan baru. Pertahankan akses yang sah untuk melacak dan melunasi pesanan yang sudah diterima. | D-027, R-044 | BL-012, BL-020, BL-022, BL-037 |
| FR-060 | Gunakan satu pengantar aktif per tiket dan catat serah terima. Sediakan aksi kembali ke antrean siap dengan alasan. Pengantar aktif mencatat hasil penyerahan atau menarik item pada pembatalan yang disetujui. Setelah penarikan parsial, kembalikan tiket dengan item tersisa ke antrean Siap. | D-027, R-045 dan D-035 | BL-025, BL-037, BL-041, BL-044 |
| FR-061 | Manajer mengaktifkan akun dan menetapkan kewenangan, termasuk staf antar. Kasir bertugas dapat menjeda dan melanjutkan layanan, dan sistem mencatat pelaku serta waktunya. Tetapkan penanggung jawab buka/tutup outlet dan larang persetujuan refund atau kerugian oleh pengaju yang sama. | D-027, R-046 | BL-013, BL-028, BL-031, BL-036, BL-044 |
| FR-062 | Catat konfigurasi harga outlet, dasar pengenaan, aturan pembulatan, serta versi yang berlaku pada transaksi. Tautkan bukti refund atau penyesuaian ke struk asal. Validasi angka memakai contoh transaksi milik outlet sebelum pilot. | D-027, R-047 | BL-027, BL-028, BL-033, BL-035 |
| FR-063 | Sebelum integrasi, uji satu HP dan kemampuan penyedia mencari percobaan asal setelah timeout, melaporkan status serta waktu bayar, dan mendukung rekonsiliasi atau refund. Pilih penyedia lalu uji ulang alur lengkap. Uji katalog manual, harga dan opsi yang sama di HP dan POS. | D-027, R-048 dan D-035 | BL-004, BL-016, BL-032, BL-034 |
| FR-064 | Tambahkan uji waktu dari pemicu sah ke tiket pertama tampil untuk ketiga alur bayar, dengan kondisi koneksi dan jumlah sampel tercatat. Ukur antrean fisik dari pelanggan mulai mengantre hingga dilayani pada jam sebanding. Tetapkan target perbaikan bisnis setelah baseline tersedia. | D-027, R-049 | BL-003, BL-009, BL-018, BL-045, BL-046 |
| FR-065 | Kasir mencatat item dan alasan. Setelah manajer menyetujui, barista menerima tugas pengganti tertaut ke pesanan asal dan staf mengantarkannya ke meja. | D-028, R-050 | BL-053 |
| FR-066 | Pulihkan akses akun staf individual, cabut sesi perangkat yang hilang, dan serahkan tiket aktif ke akun pengganti dengan riwayat pelaku. | D-028, R-051 | BL-054 |
| FR-067 | Cadangkan transaksi, tagihan, progres tiket, dan riwayat tindakan. Pulihkan di lingkungan terpisah dan rekonsiliasikan kondisi akhir sebelum membuka pilot. | D-028, R-052 | BL-055 |
| FR-068 | Sediakan label teks untuk status, pembesaran teks dan navigasi checkout di HP serta alur pencarian dan konfirmasi POS dengan keyboard. | D-028, R-053 | BL-056 |
| FR-069 | Simpan satuan dasar per bahan dan konversi kemasan pada penerimaan. Mulai dari bahan resep menu terlaris. | D-029, R-054 | BL-057 |
| FR-070 | Petakan takaran dasar, penggantian bahan dan tambahan per porsi. Pesanan menyimpan versi resep yang berlaku saat diterima. | D-029, R-055 | BL-058 |
| FR-071 | Urutkan checkout valid menurut urutan penerimaan di outlet. Cadangkan seluruh kebutuhan pesanan pertama yang dapat dipenuhi sebelum pembayaran dimulai. Pembayaran terkonfirmasi dalam tenggat mengamankan alokasi prabayar. Alokasikan Bayar belakangan saat pesanan diterima sesuai D-012. Saat barista mulai meracik, ubah cadangan menjadi pemakaian satu kali. | D-029, R-056 | BL-059 |
| FR-072 | Sebelum produksi, tukar cadangan bila seluruh bahan pengganti cukup. Setelah produksi dimulai, pertahankan pemakaian aktual dan catat penyebab serta pemakaian tugas pengganti. | D-029, R-057 | BL-060 |
| FR-073 | Catat saldo awal, penerimaan, pemakaian, bahan rusak atau tumpah, serta penyesuaian opname dengan pelaku atau sumber, waktu dan alasan koreksi. | D-029, R-058 | BL-061 |
| FR-074 | Catat pemasok, referensi kiriman, kuantitas layak diterima serta kuantitas ditolak atau diretur beserta alasannya. Tambahkan hanya jumlah layak ke saldo siap pakai. | D-030, R-059 | BL-062 |
| FR-075 | Simpan lot dan tanggal kedaluwarsa bahan mudah rusak saat penerimaan. Arahkan pemakaian ke lot layak yang kedaluwarsa lebih dahulu. Pisahkan lot kedaluwarsa dari ketersediaan dan catat pembuangan sekali. | D-030, R-060 | BL-063 |
| FR-076 | Bandingkan jumlah fisik, termasuk bahan yang dicadangkan, dengan saldo buku pada waktu hitung per bahan. Terapkan selisih dan pertahankan mutasi yang terjadi setelah penghitungan. | D-030, R-061 | BL-064 |
| FR-077 | Gunakan ambang per bahan dan outlet terhadap saldo layak yang bebas setelah cadangan. Pertahankan satu peringatan aktif sampai jumlah bebas pulih. | D-030, R-062 | BL-065 |
| FR-078 | Terapkan status Habis dari staf bersama pemeriksaan kelayakan bahan, cadangan dan takaran resep. Saat staf membuka kembali opsi, periksa kecukupan aktual dan tampilkan penyebab ketidaktersediaan kepada staf. | D-030, R-063 | BL-066 |
| FR-079 | Hubungkan kebutuhan isi ulang ke pesanan pemasok. Tampilkan jumlah dipesan, diterima layak, sisa terbuka dan barang dalam perjalanan. Tambahkan stok fisik ketika barang layak diterima. | D-031, R-064 | BL-067 |
| FR-080 | Manajer mencatat mutasi koreksi atau retur yang tertaut ke penerimaan dan lot asal, mempertahankan riwayat awal dan memeriksa dampaknya pada cadangan serta pemakaian. | D-031, R-065 | BL-068 |
| FR-081 | Staf dapat menahan satu lot karena masalah mutu. Keluarkan sisa lot dari alokasi, tampilkan pesanan yang mencadangkan atau sudah memakainya, dan catat keputusan manajer untuk pelepasan, retur atau pembuangan. | D-031, R-066 | BL-069 |
| FR-082 | Dalam satu transaksi batch, catat bahan yang digunakan dan jumlah hasil aktual. Hubungkan pemakaian bahan setengah jadi pada menu dengan batch hasil. | D-031, R-067 | BL-070 |
| FR-083 | Simpan harga perolehan per satuan dasar pada setiap lot. Hitung biaya dari takaran dan lot aktual, lalu tampilkan biaya racikan, racik ulang dan bahan terbuang kepada manajer. | D-031, R-068 | BL-071 |
| FR-084 | Catat waktu peralihan, jumlah fisik per lot, kelayakan, tanggal kedaluwarsa yang berlaku, dan sumber harga awal. Cocokkan pesanan yang masih menunggu produksi sebelum mengaktifkan ketersediaan otomatis. Tandai biaya yang belum diketahui untuk dilengkapi. | D-032, R-069 | BL-072 |
| FR-085 | Bila pemasok membatalkan sisa kiriman, staf mencatat jumlah dan alasan penutupan. Hitung ulang kebutuhan isi ulang dan pertahankan riwayat komitmen pemasok. | D-032, R-070 | BL-073 |
| FR-086 | Simpan hubungan dari setiap lot bahan masuk ke batch hasil, termasuk bila lebih dari satu lot dipakai. Saat lot asal dikarantina, telusuri dan tahan sisa batch turunannya untuk pemeriksaan manajer. | D-032, R-071 | BL-074 |
| FR-087 | Bila outlet memiliki aturan masa pakai setelah buka, catat waktu buka per kemasan atau wadah. Gunakan batas yang lebih awal antara tanggal lot dan batas setelah buka. | D-032, R-072 | BL-075 |
| FR-088 | Jumlahkan biaya lot bahan yang benar-benar dipakai dan bagi dengan hasil aktual yang layak. Jika batch gagal seluruhnya, catat biaya kegagalan terpisah. | D-032, R-073 | BL-076 |
| FR-089 | Catat perpindahan antara gudang, kulkas dan bar sebagai satu mutasi dari lokasi asal ke tujuan. Bawa identitas lot atau wadah, biaya, cadangan terkait, dan batas pakai yang sama. | D-033, R-074 | BL-077 |
| FR-090 | Jika lot kedaluwarsa, dikarantina, atau kurang saat opname, cari lot pengganti dari bahan yang sama. Pertahankan urutan hak pesanan aktif sesuai D-029 dan status bayar. Kasir menerima daftar pesanan yang masih kekurangan untuk meminta persetujuan penggantian atau menjalankan refund yang berlaku. | D-033, R-075 | BL-078 |
| FR-091 | Simpan konversi per baris penerimaan. Jika isi kemasan berubah, pilih ukuran baru saat menerima barang dan pertahankan ukuran yang tercatat pada transaksi sebelumnya. | D-033, R-076 | BL-079 |
| FR-092 | Tandai biaya sementara atau belum lengkap pada laporan manajer. Saat faktur diterima, tautkan selisih biaya ke lot serta pemakaian terkait dengan riwayat perubahan terpisah dari mutasi jumlah. | D-033, R-077 | BL-080 |
| FR-093 | Staf penerima membukukan kiriman, barista mencatat pemakaian, waste dan tahan mutu, manajer menyetujui penyesuaian opname, koreksi biaya dan pelepasan karantina. Simpan pelaku, waktu, alasan dan sumber perubahan. | D-034, R-078 | BL-081 |
| FR-094 | Sediakan ID stabil, presisi sesuai satuan, konversi yang tervalidasi dan penonaktifan bahan atau resep. Tampilkan resep aktif, pesanan dan pembelian terdampak sebelum bahan diarsipkan. | D-034, R-079 | BL-082 |
| FR-095 | Simpan pemasok, ukuran dan kelipatan pembelian, waktu kirim serta saldo sasaran. Saran beli memperhitungkan stok bebas dan kiriman terbuka yang diperkirakan tiba saat dibutuhkan. Manajer mengirim pesanan pembelian setelah meninjau saran. | D-034, R-080 | BL-083 |
| FR-096 | Tandai barang yang tak dipesan, jumlah berlebih, atau selisih harga untuk keputusan manajer. Cocokkan faktur per kiriman dan dukung satu faktur untuk beberapa penerimaan. | D-034, R-081 | BL-084 |
| FR-097 | Sediakan label terbaca manusia untuk bahan, lot, lokasi dan batas pakai efektif. Jika satu lot dibagi ke beberapa wadah, catat jumlah tiap wadah; pemindaian label dapat ditambahkan kemudian. | D-034, R-082 | BL-085 |
| FR-098 | Tampilkan daftar mendekati kedaluwarsa, kedaluwarsa dan lot ditahan beserta penanggung jawab tindak lanjut. Catat keputusan akhir dan bukti tindakan per jumlah. | D-034, R-083 | BL-086 |
| FR-099 | Kaitkan setiap mutasi ke kejadian sumber. Jika koneksi putus, periksa hasil terakhir sebelum mengulang. Hentikan sementara penerimaan order baru yang memerlukan saldo otomatis bila ketersediaan aktual belum bisa dipastikan. | D-034, R-084 | BL-087 |
| FR-100 | Beri barista cara mencatat jumlah yang benar-benar terpakai saat racikan atau batch dihentikan di tengah proses. Tautkan selisih terhadap takaran resep dan alasan ke tiket atau batch. | D-034, R-085 | BL-088 |
| FR-101 | Gunakan status Draf, Diproses, Selesai dan Gagal. Saat menutup batch, catat hasil layak, hasil rusak, lokasi, lot hasil dan batas pakai sesuai aturan outlet. Hanya hasil layak yang telah dilepas dapat dipakai untuk menu. | D-034, R-086 | BL-089 |
| FR-102 | Tentukan jadwal hitung dan toleransi per bahan oleh outlet. Tampilkan daftar bahan belum dihitung, minta hitung ulang untuk selisih di luar toleransi dan pastikan satu hasil akhir yang disetujui per sesi hitung. | D-034, R-087 | BL-090 |
| FR-103 | Sediakan kategori kalibrasi mesin, sampel, konsumsi staf, tumpah, dan rusak. Pisahkan jumlah serta biaya per tujuan dan tautkan ke pemakaian asal bila sebelumnya sudah dicatat. | D-034, R-088 | BL-091 |
| FR-104 | Manajer menetapkan komponen harga beli yang dipakai untuk HPP bahan, dasar alokasi diskon atau ongkir, dan aturan pembulatan. Setelah rekap periode disahkan, catat selisih susulan sebagai penyesuaian tertaut. | D-034, R-089 | BL-092 |
| FR-105 | Sediakan kartu stok per bahan/lot/lokasi, saldo fisik-layak-bebas, daftar cadangan bermasalah, pembelian terbuka, selisih opname, waste dan biaya bahan per menu. Setiap angka dapat dibuka ke sumber. | D-034, R-090 | BL-093 |
| FR-106 | Mulai dengan bahan dan resep menu terlaris. Jalankan pencatatan bayangan sampai hitung fisik, cadangan, penerimaan dan tiket cocok, lalu aktifkan ketersediaan otomatis per kelompok menu. Gunakan kembali kontrol manual untuk kelompok terdampak bila data perlu dipulihkan dan rekonsiliasi order yang diterima selama peralihan sebelum mengaktifkan otomatis lagi. | D-034, R-091 | BL-094 |

**Kriteria pilot yang disepakati.** Ukur median waktu antre dan jumlah pembayaran dari meja (R-005, BL-018). Uji target awal 95% tiket terlihat dalam 3 detik sejak pemicu pada koneksi normal, serta pemulihan tiket saat tersambung kembali (R-006, BL-003 dan BL-009).

## User Stories

- **US-001 · FR-001, FR-002.** Sebagai pelanggan yang sudah duduk, saya ingin memesan dan membayar dari meja agar saya bisa tetap duduk saat antrean kasir panjang.
- **US-002 · FR-003.** Sebagai barista, saya ingin melihat pesanan yang sudah dibayar di layar kerja agar saya bisa mulai menyiapkannya tanpa menunggu kasir menyalin pesanan.
- **US-003 · Fase lanjutan · FR-004, FR-005.** Sebagai pelanggan, saya ingin memilih QRIS atau transfer VA saat checkout agar saya dapat membayar dari meja dengan cara yang saya inginkan.
- **US-004 · MVP · FR-006, FR-008.** Sebagai pelanggan yang memilih bayar di outlet, saya ingin melihat kode dan batas waktu di HP agar saya tahu sampai kapan saya bisa membayar di kasir tanpa menyebutkan ulang item pesanan.
- **US-005 · MVP · FR-003, FR-006, FR-007.** Sebagai kasir, saya ingin membuka pesanan lewat kode singkat yang disebutkan atau ditunjukkan pelanggan agar saya dapat memeriksa total dan mengonfirmasi pembayaran untuk pesanan yang tepat.

- **US-006 · FR-009.** Sebagai pelanggan yang memilih Bayar belakangan, saya ingin minuman saya langsung disiapkan agar saya dapat menikmatinya dan melunasi tagihan sebelum pulang.
- **US-007 · FR-010, FR-011.** Sebagai kasir, saya ingin langsung memperpanjang tenggat saat antrean panjang agar pelanggan tetap bisa membayar dan pesanan baru otomatis kembali ke durasi normal setelah periode berakhir.

- **US-008 · MVP · FR-007, FR-009, FR-012.** Sebagai kasir, saya ingin membuka tagihan lewat kode pesanan agar dua pelanggan di meja yang sama dapat melunasi pesanannya masing-masing.

- **US-009 · MVP · FR-013.** Sebagai manajer outlet, saya ingin melihat kode pesanan, nominal, kasir pengaju, dan alasan agar saya dapat memutuskan apakah tagihan layak ditutup sebagai kerugian.

- **US-010 · MVP · FR-014.** Sebagai staf yang mengantar, saya ingin melihat nomor meja pada pesanan siap agar saya dapat membawanya ke pelanggan yang menunggu.
- **US-011 · Setelah MVP · FR-015.** Sebagai pelanggan, saya ingin memilih ambil di bar untuk pesanan saya agar saya dapat mengambilnya sendiri ketika siap.

- **US-012 · MVP · FR-016.** Sebagai staf, saya ingin menandai susu oat habis agar pelanggan masih bisa membeli latte dengan susu yang tersedia.
- **US-013 · Setelah MVP · FR-017.** Sebagai staf, saya ingin ketersediaan mengikuti sisa bahan dan takaran per porsi agar pilihan yang ditawarkan dapat diracik.
- **US-014 · MVP · FR-018.** Sebagai pelanggan yang terlambat membayar, saya ingin memeriksa dan mengirim ulang pesanan sebelumnya agar tidak perlu memilih semua item lagi.
- **US-015 · MVP · FR-019 hingga FR-021.** Sebagai pelanggan di meja, saya ingin langsung memesan lewat QR, mengetahui apa yang terjadi saat saya mengonfirmasi, dan mengecek kembali pesanan di HP tanpa mendatangi kasir.
- **US-016 · MVP · FR-022 hingga FR-024.** Sebagai staf shift ramai, saya ingin melihat tiket tertua dan pekerjaan yang sudah diambil rekan agar setiap pesanan selesai dan diantar satu kali ke meja yang tepat.
- **US-017 · MVP · FR-025.** Sebagai pelanggan yang keliru memilih item sebelum membayar di kasir, saya ingin memperbaiki isi pesanan tanpa mengulang seluruh pilihan.
- **US-018 · MVP · FR-026, FR-027.** Sebagai kasir, saya ingin mengetahui kapan saya dapat membantu mengoreksi tiket dan kapan manajer perlu meninjau perubahan atau pengembalian dana.
- **US-019 · MVP · FR-028 hingga FR-030.** Sebagai kasir, saya ingin melayani pelanggan di konter, mencatat pembayaran sesuai metode, dan menyerahkan laci serta daftar tagihan kepada kasir berikutnya agar keduanya dapat diperiksa.
- **US-020 · Pilot · FR-031 hingga FR-036.** Sebagai pelanggan, saya ingin melihat harga akhir, membayar dan mendapat bukti dari HP, serta mengetahui status layanan atau perpindahan meja yang memengaruhi pesanan saya.
- **US-021 · Pilot · FR-037 hingga FR-041.** Sebagai staf shift ramai, saya ingin menemukan transaksi atau tiket yang benar, menghindari konfirmasi ganda, mencatat mutasi laci, dan menyelesaikan kendala pada item.
- **US-022 · Pilot · FR-042 hingga FR-045.** Sebagai manajer, saya ingin staf dapat melanjutkan pekerjaan setelah koneksi pulih dan menelusuri hasil satu shift ke transaksi serta tindakan sumbernya.
- **US-023 · Lanjutan · FR-046 hingga FR-051.** Sebagai pengelola outlet, saya ingin mendukung transaksi offline, kanal layanan tambahan, pengaturan tagihan dan operasi lintas outlet sesuai fase ekspansi.
- **US-024 · Pilot · FR-065.** Sebagai pelanggan, saya ingin minuman yang salah diganti dan diantar ke meja saya tanpa membayar lagi.
- **US-025 · Pilot · FR-066.** Sebagai staf, saya ingin melanjutkan tiket dari akun yang sah ketika perangkat sebelumnya hilang atau akses akun dipulihkan.
- **US-026 · Sebelum pilot · FR-067.** Sebagai pengelola outlet, saya perlu membuktikan bahwa tagihan, pembayaran dan tiket dapat dipulihkan serta dicocokkan sebelum layanan dibuka.
- **US-027 · Pilot · FR-068.** Sebagai pengguna HP atau POS, saya ingin tetap dapat membaca status dan mengonfirmasi transaksi saat memakai teks besar atau keyboard.
- **US-028 · Setelah MVP · FR-069, FR-070, FR-073.** Sebagai pengelola outlet, saya ingin mencocokkan kemasan yang diterima, resep yang dipakai dan hasil hitung fisik dalam satuan yang sama.
- **US-029 · Setelah MVP · FR-071, FR-072.** Sebagai pelanggan, saya ingin mendapat kesempatan membayar porsi yang sudah dicadangkan untuk pesanan saya. Sebagai barista, saya perlu melihat bahan yang tersedia untuk racikan awal dan pengganti.
- **US-030 · Setelah MVP · FR-074 hingga FR-076.** Sebagai staf outlet, saya ingin membukukan hanya bahan yang layak, memilih lot yang harus dipakai lebih dulu, dan menghitung fisik saat bar tetap melayani pelanggan.
- **US-031 · Setelah MVP · FR-077, FR-078.** Sebagai penanggung jawab shift, saya ingin melihat bahan yang perlu diisi ulang dan alasan opsi menu ditutup agar jumlah yang dijanjikan ke pelanggan dapat diracik.
- **US-032 · Setelah MVP · FR-079 hingga FR-081.** Sebagai staf outlet, saya ingin mengetahui jumlah yang masih ditunggu dari pemasok dan menelusuri lot yang dikoreksi, diretur atau ditahan, agar saya menjanjikan bahan yang benar-benar layak.
- **US-033 · Setelah MVP · FR-082, FR-083.** Sebagai manajer, saya ingin melihat hasil aktual batch dan biaya bahan yang dipakai pada racikan, racik ulang dan bahan terbuang agar pemakaian dapat ditelusuri.
- **US-034 · Setelah MVP · FR-084, FR-085.** Sebagai pengelola outlet, saya ingin memulai inventory dengan saldo dan cadangan yang sudah dicocokkan serta menutup sisa kiriman yang dibatalkan agar jumlah bebas dan barang dalam perjalanan akurat.
- **US-035 · Setelah MVP · FR-086 hingga FR-088.** Sebagai manajer, saya ingin menelusuri asal bahan, batas pakai wadah, hasil aktual dan biaya per batch agar staf dapat memilih bahan layak dan menjelaskan biaya tiap racikan.
- **US-036 · Setelah MVP · FR-089, FR-090.** Sebagai staf outlet, saya ingin memindahkan bahan dan mengganti lot cadangan bermasalah sambil menjaga hak pesanan pertama yang masih berlaku.
- **US-037 · Setelah MVP · FR-091, FR-092.** Sebagai manajer, saya ingin memeriksa ukuran kemasan yang diterima dan selisih faktur agar kuantitas dan biaya setiap lot dapat dijelaskan.
- **US-038 · Setelah MVP · FR-093 hingga FR-096.** Sebagai manajer, saya ingin menetapkan kewenangan inventory, menjaga data induk, dan meninjau belanja hingga faktur berdasarkan kebutuhan serta penerimaan aktual.
- **US-039 · Setelah MVP · FR-097 hingga FR-101.** Sebagai staf outlet, saya ingin menelusuri wadah, menahan bahan bermasalah, memulihkan tindakan yang terputus dan membukukan hasil aktual racikan atau batch.
- **US-040 · Setelah MVP · FR-102 hingga FR-106.** Sebagai penanggung jawab outlet, saya ingin memeriksa selisih fisik dan biaya, mengetahui tujuan pemakaian bahan, serta mengaktifkan kelompok menu setelah bukti rekonsiliasinya tersedia.

## Product Backlog / TODO

Prioritas “inti MVP” mengikuti D-001. Status “disepakati” menunjukkan kebutuhan telah diterima dalam discovery. Implementasi menunggu persetujuan eksplisit.

| ID | Nama task | Deskripsi | Prioritas | Dependencies | Acceptance Criteria | Status |
| --- | --- | --- | --- | --- | --- | --- |
| BL-001 | Pemesanan dari meja | Pelanggan membuat pesanan sendiri dari meja (FR-001). R-041. | Inti MVP | — | AC-001, AC-058 | Disepakati |
| BL-002 | Pembayaran dari meja | Pelanggan membayar pesanan yang dibuat dari meja (FR-002). | Inti MVP | BL-001 | AC-002 | Disepakati |
| BL-003 | Tiket otomatis di layar barista | Tiket prabayar terbit ketika pembayaran terkonfirmasi. Pemicu Bayar belakangan mengikuti BL-009 (FR-003). R-037. R-049. | Inti MVP | BL-004 (jalur QRIS), BL-006 (jalur kasir) | AC-003, AC-054, AC-066 | Disepakati |
| BL-004 | Bayar dengan QRIS di meja | Hubungkan pembayaran QRIS dengan pesanan pelanggan di meja (FR-004). R-041. R-048. | Inti MVP | BL-002, BL-034 | AC-004, AC-058, AC-065 | Disepakati |
| BL-005 | Transfer VA dari meja | Tampilkan opsi transfer VA pada checkout beserta informasi yang diperlukan pelanggan untuk membayar pesanannya dari HP (FR-005). | Setelah MVP | BL-002 | AC-005 | Ditunda dari pilot |
| BL-006 | Konfirmasi pembayaran di kasir | Kasir mencatat Mulai menerima pembayaran sebelum menerima dana dan mengonfirmasi percobaan yang sama setelah dana cocok (FR-006, FR-053, C-03). | Inti MVP | BL-007 | AC-006, AC-055 | Disepakati |
| BL-007 | Pencarian pesanan dengan kode singkat | Tampilkan kode pada HP pelanggan dan izinkan kasir membuka pesanan yang sesuai memakai kode itu (FR-007). R-043. | Inti MVP | BL-001 | AC-007, AC-060 | Disepakati |
| BL-008 | Batas waktu pembayaran di kasir | Tampilkan tenggat 15 menit dan akhir pembayaran menurut C-03. Percobaan belum pasti ditahan untuk pemeriksaan (FR-008, FR-053). | Inti MVP | BL-006, BL-007 | AC-008, AC-055 | Disepakati |
| BL-009 | Tagihan terbuka dan pelunasan sebelum pulang | Kirim tiket saat pesanan dibuat. Tampilkan tagihan per pesanan dan izinkan kasir melunasi tagihan sesuai kode pelanggan (FR-009). R-037. R-041. R-043. R-049. | Inti MVP | BL-001, BL-007, BL-012, layar barista pada BL-003 | AC-009, AC-013, AC-054, AC-058, AC-060, AC-066 | Disepakati |
| BL-010 | Perpanjangan batas bayar di kasir | Izinkan kasir memperpanjang tenggat langsung dan tampilkan tenggat terbaru pada pesanan yang terdampak (FR-010). | Inti MVP | BL-008 | AC-010 | Perilaku dan kewenangan kasir disepakati |
| BL-011 | Pemulihan otomatis durasi bayar | Kembalikan durasi pesanan baru ke 15 menit saat periode perpanjangan berakhir dan gunakan tenggat yang sudah diberikan untuk pesanan aktif (FR-011). | Inti MVP | BL-010 | AC-011 | Disepakati |
| BL-012 | Identifikasi meja melalui QR | Kaitkan QR pemesanan dengan meja dan tampilkan nomor meja yang sama kepada pelanggan, barista, dan kasir (FR-012). R-044. | Inti MVP | Data meja outlet | AC-012, AC-061 | Disepakati |
| BL-013 | Penutupan tagihan tidak tertagih | Sediakan pengajuan kasir dengan alasan wajib dan keputusan manajer per tagihan. Simpan riwayat keputusan serta nominal kerugian (FR-013). R-040. R-046. | Inti MVP | BL-009, peran kasir dan manajer | AC-014, AC-057, AC-063 | Disepakati |
| BL-014 | Pengantaran pesanan siap ke meja | Hubungkan penandaan siap oleh barista dengan nomor meja pengantaran dan petunjuk bagi pelanggan untuk menunggu di meja (FR-014). | Inti MVP | BL-003, BL-009, BL-012 | AC-015 | Disepakati |
| BL-015 | Opsi ambil di bar per pesanan | Simpan pilihan penyerahan pada pesanan dan tampilkan petunjuk yang sesuai kepada pelanggan dan staf (FR-015). | Setelah MVP | BL-014 | AC-016 | Disepakati untuk fase lanjutan |
| BL-016 | Ketersediaan manual menu dan pilihan bahan | Staf memperbarui status menu atau opsi bahan. Checkout menerima kombinasi yang tersedia (FR-016). R-041. R-048. | Inti MVP | BL-032 | AC-017, AC-058, AC-065 | Keputusan Anda, D-018. Rincian R-001 hingga R-003 disetujui. |
| BL-017 | Ketersediaan otomatis dari stok dan resep | Hitung kecukupan bahan per kombinasi menu berdasarkan stok outlet dan takaran per porsi (FR-017). | Setelah MVP | BL-057, BL-058, BL-059, BL-061 | AC-018 | Keputusan Anda, D-019 |
| BL-018 | Evaluasi antrean pilot | Bandingkan median waktu tunggu pada jam sibuk yang sebanding sebelum dan selama pilot serta hitung pembayaran dari meja (R-005). R-049. | Inti MVP | Observasi antrean dan transaksi pilot | AC-019, AC-066 | Disetujui |
| BL-019 | Pesan ulang setelah tenggat bayar di kasir | Pulihkan pilihan pelanggan dari pesanan kedaluwarsa dan validasi ulang sebelum menerima pembayaran (FR-018, R-009). R-038. | Inti MVP | BL-006, BL-007, BL-008, BL-016 | AC-020, AC-055 | Disepakati (D-021) |
| BL-020 | Menu tamu dan akses pesanan pribadi | Buka menu langsung dari QR dan kaitkan akses pelanggan ke pesanan sesinya (FR-019). R-043. R-044. | Inti MVP | BL-001, BL-012 | AC-021, AC-060, AC-061 | Disepakati |
| BL-021 | Ringkasan sebelum kirim | Tampilkan rincian dan tindakan konfirmasi sesuai tiga pilihan pembayaran pilot (FR-020). | Inti MVP | BL-001, BL-004, BL-006, BL-009 | AC-022 | Disepakati |
| BL-022 | Pelacakan pesanan di HP | Pulihkan pesanan aktif dan tampilkan status produksi, pembayaran, serta petunjuk pengantaran (FR-021). R-044. | Inti MVP | BL-003, BL-009, BL-014, BL-020 | AC-023, AC-061 | Disepakati |
| BL-023 | Antrean produksi barista | Urutkan tiket dari waktu masuk produksi dan tampilkan detail racikan (FR-022). | Inti MVP | BL-003, BL-009, BL-012 | AC-024 | Disepakati |
| BL-024 | Progres racikan satu tiket | Bagikan status Mulai diracik dan Siap untuk seluruh item dalam pesanan (FR-023). | Inti MVP | BL-023 | AC-025 | Disepakati |
| BL-025 | Serah terima per tiket | Catat klaim, antar, dan konfirmasi hasil saat diminta menarik item. Penarikan parsial mengembalikan item tersisa ke Siap (FR-024, FR-060, C-06). | Inti MVP | BL-014, BL-024 | AC-026, AC-057, AC-062 | Disepakati |
| BL-026 | Koreksi mandiri sebelum bayar di kasir | Batalkan kode lama dan salin pilihan ke keranjang agar pelanggan dapat mengubah dan mengonfirmasi ulang (FR-025). | Inti MVP | BL-006, BL-007, BL-021 | AC-027 | Disepakati |
| BL-027 | Koreksi tiket di bar | Koreksi sesuai harga dan progres. Kenaikan harga untuk order lunas sebelum penyerahan memerlukan pembatalan dan refund penuh selesai, lalu satu pengganti tertaut (FR-026, FR-054, C-01). | Inti MVP | BL-016, BL-024, peran staf dan manajer | AC-028, AC-056, AC-064 | Disepakati |
| BL-028 | Pembatalan dan pengembalian dana | Catat persetujuan, kuota kumulatif, bukti, dan hasil refund, termasuk dana QRIS pada order terminal. Tunggu hasil penarikan bila tiket sedang diantar (FR-027, FR-053, FR-055, C-02, C-04, C-06). | Inti MVP | BL-004, BL-006, BL-009, peran kasir dan manajer | AC-029, AC-056, AC-057, AC-059, AC-063, AC-064 | Disepakati |
| BL-029 | Pesan langsung melalui POS | Buat pesanan makan di tempat atau buka kode dari HP. Gunakan katalog dan antrean barista yang sama (FR-028). | Inti MVP | BL-006, BL-007, BL-012, BL-016 | AC-030 | Disepakati |
| BL-030 | Penerimaan per metode | Catat tunai dan kembalian, bukti nontunai, serta QRIS terverifikasi satu kali (FR-029). R-042. | Inti MVP | BL-004, BL-006 | AC-031, AC-059 | Disepakati |
| BL-031 | Buka, tutup, dan serah terima shift | Rekonsiliasi uang fisik, mutasi dan serah terima. Tahan penutupan saat hasil penerimaan/pencairan tunai belum pasti (FR-030, FR-057, C-02). | Inti MVP | BL-009, BL-013, BL-028, BL-030 | AC-032, AC-059, AC-063 | Disepakati |
| BL-032 | Katalog bersama dan opsi per item | Tampilkan katalog yang sama di HP dan POS, dengan kategori, pencarian, harga, pilihan wajib atau opsional, tambahan harga dan catatan per item. Manajer mengelola harga dan opsi. (FR-031, R-022). R-048. | Inti MVP | Data katalog awal outlet | AC-033, AC-065 | Disepakati · D-026 |
| BL-033 | Rincian dan riwayat harga pesanan | Hitung rincian harga dengan tarif outlet yang berlaku dan simpan harga ketika pesanan diterima. (FR-032, R-023). R-039. R-041. R-047. | Inti MVP | BL-021, BL-032 | AC-034, AC-056, AC-058, AC-064 | Disepakati · D-026 |
| BL-034 | Validasi alur QRIS di satu HP | Uji satu HP, pencarian percobaan asal saat timeout, identitas/nominal/status/waktu bayar serta jalur refund atau rekonsiliasi sebelum memilih vendor (FR-033, FR-063, C-05). | Inti MVP | Akses uji calon penyedia dan HP pilot | AC-035, AC-055, AC-065 | Disepakati · D-026 |
| BL-035 | Struk digital dan cetak ulang | Terbitkan struk digital setelah pelunasan. Kasir dapat menemukan transaksi serta mencetak ulang bila printer tersedia. (FR-034, R-025). R-037. R-047. | Inti MVP | BL-030, BL-033 | AC-036, AC-054, AC-064 | Disepakati · D-026 |
| BL-036 | Buka, jeda, dan tutup pemesanan | Tampilkan status layanan dan alasan jeda. Kasir dapat menjeda penerimaan pesanan baru sambil melayani pesanan aktif. (FR-035, R-026). R-041. R-046. | Inti MVP | BL-001, BL-029 | AC-037, AC-058, AC-063 | Disepakati · D-026 |
| BL-037 | Pengelolaan QR dan pindah meja per pesanan | Manajer dapat mencetak ulang atau mengganti QR. Kasir dapat memindahkan tujuan antar satu pesanan sebelum diserahkan. (FR-036, R-027). R-044. R-045. | Inti MVP | BL-012, BL-014 | AC-038, AC-061, AC-062 | Disepakati · D-026 |
| BL-038 | Pencarian dan daftar kerja kasir | Cari pesanan lewat kode atau filter meja. Kelompokkan menunggu bayar, tagihan terbuka, perlu diperiksa, dan riwayat. (FR-037, R-028). R-043. | Inti MVP | BL-007, BL-009, BL-029 | AC-039, AC-060 | Disepakati · D-026 |
| BL-039 | Konfirmasi pembayaran dari beberapa terminal | Gunakan satu percobaan lintas terminal dan hasil idempoten. Hasil tidak pasti masuk pemeriksaan (FR-038, FR-053, C-03). | Inti MVP | BL-006, BL-030, BL-035 | AC-040, AC-055 | Disepakati · D-026 |
| BL-040 | Mutasi dan penyesuaian laci per shift | Batasi satu shift aktif per laci. Simpan alasan dan pelaku mutasi kas di luar penjualan. Catat koreksi setelah tutup sebagai penyesuaian. (FR-039, R-030). R-042. | Inti MVP | BL-031 | AC-041, AC-059 | Disepakati · D-026 |
| BL-041 | Layar barista dan pengambilan tiket | Kelompokkan tiket baru, diracik dan siap. Tampilkan detail meja, pilihan bahan, lama tunggu dan penanggung jawab. Sediakan penanda visual serta suara opsional. (FR-040, R-031). R-045. | Inti MVP | BL-023, BL-024 | AC-042, AC-062 | Disepakati · D-026 |
| BL-042 | Penanganan item bermasalah di bar | Barista menandai item dan alasannya. Kasir menindaklanjuti dengan pelanggan melalui prosedur penggantian atau pembatalan. (FR-041, R-032). R-039. | Inti MVP | BL-024, BL-027, BL-028 | AC-043, AC-056 | Disepakati · D-026 |
| BL-043 | Pemulihan sesi dan antrean saat tersambung kembali | Pertahankan keranjang sesi, tampilkan kondisi koneksi dan waktu pembaruan layar staf, lalu periksa hasil tindakan dan muat status terbaru saat tersambung. (FR-042, R-033). | Inti MVP | BL-022, BL-023, BL-039 | AC-044 | Disepakati · D-026 |
| BL-044 | Akun staf, hak akses, dan riwayat tindakan | Gunakan akun staf individual, batasi aksi per peran serta akses pelanggan per sesi. Rekam pelaku, waktu, pesanan dan alasan yang diwajibkan. (FR-043, R-034). R-045. R-046. | Inti MVP | Peran outlet dan sesi pelanggan | AC-045, AC-062, AC-063 | Disepakati · D-026 |
| BL-045 | Ringkasan hasil outlet dan shift | Gabungkan penerimaan, refund selesai, kerugian disetujui, tagihan terbuka, jumlah pesanan per jalur, serta waktu antre, produksi, dan pengantaran. (FR-044, R-035). R-040. R-042. R-049. | Inti MVP | BL-018, BL-025, BL-028, BL-031 | AC-046, AC-057, AC-059, AC-066 | Disepakati · D-026 |
| BL-046 | Uji operasional satu shift penuh | Uji makan di tempat pada satu outlet bersama pelanggan, kasir, barista dan staf antar dari buka hingga tutup. (FR-045, R-036). R-049. | Inti MVP | Alur pilot BL-001 sampai BL-045 sesuai fase masing-masing, BL-053 hingga BL-056 | AC-047, AC-066 | Disepakati · D-026 |
| BL-047 | Transaksi penuh saat offline | Dukung pencatatan transaksi yang diizinkan ketika outlet terputus dan rekonsiliasi sesudah terhubung. (FR-046, R-033). | Setelah MVP | BL-039, BL-043, desain rekonsiliasi | AC-048 | Disepakati · D-026 |
| BL-048 | Pesanan takeaway | Tambahkan alur pesanan dibawa pulang dengan identitas pesanan dan penyerahan kepada pelanggan. (FR-047, R-036). | Setelah MVP | BL-029, BL-041 | AC-049 | Disepakati · D-026 |
| BL-049 | Pesan antar | Dukung pesanan dengan tujuan pengantaran di luar outlet. (FR-048, R-036). | Setelah MVP | Katalog, pembayaran, dan aturan pengantaran fase lanjutan | AC-050 | Disepakati · D-026 |
| BL-050 | Penggabungan tagihan | Gabungkan tagihan yang memenuhi syarat untuk satu pelunasan yang dapat ditelusuri. (FR-049, R-036). | Setelah MVP | BL-009, BL-039 | AC-051 | Disepakati · D-026 |
| BL-051 | Pembagian tagihan | Dukung pelunasan satu tagihan oleh lebih dari satu pembayar. (FR-050, R-036). | Setelah MVP | BL-009, BL-039 | AC-052 | Disepakati · D-026 |
| BL-052 | Operasional multi-outlet | Tambahkan konteks outlet untuk pemesanan, kewenangan staf, dan laporan. (FR-051, R-036). | Setelah MVP | BL-044, BL-045 | AC-053 | Disepakati · D-026 |
| BL-053 | Racik ulang setelah penyerahan | Kasir mencatat item dan alasan. Setelah manajer menyetujui, barista menerima tugas pengganti tertaut ke pesanan asal dan staf mengantarkannya ke meja. (FR-065, R-050). | Inti MVP | BL-025, BL-027, BL-044 | AC-067 | Disepakati · D-028 |
| BL-054 | Pemulihan akun dan pencabutan sesi | Pulihkan akses akun staf individual, cabut sesi perangkat yang hilang, dan serahkan tiket aktif ke akun pengganti dengan riwayat pelaku. (FR-066, R-051). | Inti MVP | BL-024, BL-025, BL-044 | AC-068 | Disepakati · D-028 |
| BL-055 | Cadangan dan latihan pemulihan outlet | Cadangkan transaksi, tagihan, progres tiket, dan riwayat tindakan. Pulihkan di lingkungan terpisah dan rekonsiliasikan kondisi akhir sebelum membuka pilot. (FR-067, R-052). | Sebelum pilot | Data uji transaksi, tagihan, tiket, audit dan bukti pembanding | AC-069 | Disepakati · D-028 |
| BL-056 | Aksesibilitas checkout dan POS | Sediakan label teks untuk status, pembesaran teks dan navigasi checkout di HP serta alur pencarian dan konfirmasi POS dengan keyboard. (FR-068, R-053). | Inti MVP | BL-021, BL-022, BL-038, BL-039 | AC-070 | Disepakati · D-028 |
| BL-057 | Bahan dan konversi kemasan | Simpan satuan dasar per bahan dan konversi kemasan pada penerimaan. Mulai dari bahan resep menu terlaris. (FR-069). | Setelah MVP | Katalog menu outlet | AC-071 | Disepakati · D-029 |
| BL-058 | Resep berversi dan pilihan bahan | Petakan takaran dasar, penggantian bahan dan tambahan per porsi. Pesanan menyimpan versi resep yang berlaku saat diterima. (FR-070). | Setelah MVP | BL-057, BL-032 | AC-072 | Disepakati · D-029 |
| BL-059 | Prioritas porsi terakhir dan pemakaian | Urutkan checkout valid menurut urutan penerimaan di outlet. Cadangkan seluruh kebutuhan pesanan pertama yang dapat dipenuhi sebelum pembayaran dimulai. Pembayaran terkonfirmasi dalam tenggat mengamankan alokasi prabayar. Alokasikan Bayar belakangan saat pesanan diterima sesuai D-012. Saat barista mulai meracik, ubah cadangan menjadi pemakaian satu kali. (FR-071). | Setelah MVP | BL-057, BL-058, BL-061, BL-008, BL-024 | AC-073 | Disepakati · D-029 |
| BL-060 | Koreksi resep pesanan dan racik ulang | Sebelum produksi, tukar cadangan bila seluruh bahan pengganti cukup. Setelah produksi dimulai, pertahankan pemakaian aktual dan catat penyebab serta pemakaian tugas pengganti. (FR-072). | Setelah MVP | BL-059, BL-027, BL-053 | AC-074 | Disepakati · D-029 |
| BL-061 | Mutasi bahan dan hitung fisik | Catat saldo awal, penerimaan, pemakaian, bahan rusak atau tumpah, serta penyesuaian opname dengan pelaku atau sumber, waktu dan alasan koreksi. (FR-073). | Setelah MVP | BL-057, BL-044 | AC-075 | Disepakati · D-029 |
| BL-062 | Penerimaan parsial per kiriman | Catat pemasok, referensi kiriman, kuantitas layak diterima serta kuantitas ditolak atau diretur beserta alasannya. Tambahkan hanya jumlah layak ke saldo siap pakai. (FR-074). | Setelah MVP | BL-057, BL-061 | AC-076 | Disepakati · D-030 |
| BL-063 | Pemakaian lot menurut kedaluwarsa | Simpan lot dan tanggal kedaluwarsa bahan mudah rusak saat penerimaan. Arahkan pemakaian ke lot layak yang kedaluwarsa lebih dahulu. Pisahkan lot kedaluwarsa dari ketersediaan dan catat pembuangan sekali. (FR-075). | Setelah MVP | BL-062, BL-059 | AC-077 | Disepakati · D-030 |
| BL-064 | Opname ketika produksi berjalan | Bandingkan jumlah fisik, termasuk bahan yang dicadangkan, dengan saldo buku pada waktu hitung per bahan. Terapkan selisih dan pertahankan mutasi yang terjadi setelah penghitungan. (FR-076). | Setelah MVP | BL-059, BL-061 | AC-078 | Disepakati · D-030 |
| BL-065 | Peringatan isi ulang per outlet | Gunakan ambang per bahan dan outlet terhadap saldo layak yang bebas setelah cadangan. Pertahankan satu peringatan aktif sampai jumlah bebas pulih. (FR-077). | Setelah MVP | BL-059, BL-061, BL-063 | AC-079 | Disepakati · D-030 |
| BL-066 | Ketersediaan manual dan resep | Terapkan status Habis dari staf bersama pemeriksaan kelayakan bahan, cadangan dan takaran resep. Saat staf membuka kembali opsi, periksa kecukupan aktual dan tampilkan penyebab ketidaktersediaan kepada staf. (FR-078). | Setelah MVP | BL-016, BL-017, BL-063 | AC-080 | Disepakati · D-030 |
| BL-067 | Pesanan pembelian dan sisa kiriman | Hubungkan kebutuhan isi ulang ke pesanan pemasok. Tampilkan jumlah dipesan, diterima layak, sisa terbuka dan barang dalam perjalanan. Tambahkan stok fisik ketika barang layak diterima. (FR-079, R-064). | Setelah MVP | BL-062, BL-065 | AC-081 | Disepakati · D-031 |
| BL-068 | Koreksi dan retur sesudah penerimaan | Manajer mencatat mutasi koreksi atau retur yang tertaut ke penerimaan dan lot asal, mempertahankan riwayat awal dan memeriksa dampaknya pada cadangan serta pemakaian. (FR-080, R-065). | Setelah MVP | BL-061, BL-062, BL-063, BL-067 | AC-082 | Disepakati · D-031 |
| BL-069 | Karantina dan penelusuran lot | Staf dapat menahan satu lot karena masalah mutu. Keluarkan sisa lot dari alokasi, tampilkan pesanan yang mencadangkan atau sudah memakainya, dan catat keputusan manajer untuk pelepasan, retur atau pembuangan. (FR-081, R-066). | Setelah MVP | BL-059, BL-063, BL-068 | AC-083 | Disepakati · D-031 |
| BL-070 | Produksi batch bahan setengah jadi | Dalam satu transaksi batch, catat bahan yang digunakan dan jumlah hasil aktual. Hubungkan pemakaian bahan setengah jadi pada menu dengan batch hasil. (FR-082, R-067). | Setelah MVP | BL-058, BL-061, BL-063 | AC-084 | Disepakati · D-031 |
| BL-071 | Biaya bahan aktual per racikan | Simpan harga perolehan per satuan dasar pada setiap lot. Hitung biaya dari takaran dan lot aktual, lalu tampilkan biaya racikan, racik ulang dan bahan terbuang kepada manajer. (FR-083, R-068). | Setelah MVP | BL-057, BL-060, BL-061, BL-063 | AC-085 | Disepakati · D-031 |
| BL-072 | Saldo awal dan peralihan ke inventory | Catat waktu peralihan, jumlah fisik per lot, kelayakan, tanggal kedaluwarsa yang berlaku, dan sumber harga awal. Cocokkan pesanan yang masih menunggu produksi sebelum mengaktifkan ketersediaan otomatis. Tandai biaya yang belum diketahui untuk dilengkapi. (FR-084, R-069). | Setelah MVP | BL-057, BL-059, BL-061, BL-063 | AC-086 | Disepakati · D-032 |
| BL-073 | Penutupan sisa kiriman pemasok | Bila pemasok membatalkan sisa kiriman, staf mencatat jumlah dan alasan penutupan. Hitung ulang kebutuhan isi ulang dan pertahankan riwayat komitmen pemasok. (FR-085, R-070). | Setelah MVP | BL-065, BL-067 | AC-087 | Disepakati · D-032 |
| BL-074 | Penelusuran lot hingga batch turunan | Simpan hubungan dari setiap lot bahan masuk ke batch hasil, termasuk bila lebih dari satu lot dipakai. Saat lot asal dikarantina, telusuri dan tahan sisa batch turunannya untuk pemeriksaan manajer. (FR-086, R-071). | Setelah MVP | BL-063, BL-069, BL-070 | AC-088 | Disepakati · D-032 |
| BL-075 | Masa pakai per kemasan terbuka | Bila outlet memiliki aturan masa pakai setelah buka, catat waktu buka per kemasan atau wadah. Gunakan batas yang lebih awal antara tanggal lot dan batas setelah buka. (FR-087, R-072). | Setelah MVP | BL-063 | AC-089 | Disepakati · D-032 |
| BL-076 | Biaya per satuan hasil batch | Jumlahkan biaya lot bahan yang benar-benar dipakai dan bagi dengan hasil aktual yang layak. Jika batch gagal seluruhnya, catat biaya kegagalan terpisah. (FR-088, R-073). | Setelah MVP | BL-070, BL-071 | AC-090 | Disepakati · D-032 |
| BL-077 | Mutasi antar lokasi di satu outlet | Catat perpindahan antara gudang, kulkas dan bar sebagai satu mutasi dari lokasi asal ke tujuan. Bawa identitas lot atau wadah, biaya, cadangan terkait, dan batas pakai yang sama. (FR-089, R-074). | Setelah MVP | BL-061, BL-063, BL-075 | AC-091 | Disepakati · D-033 |
| BL-078 | Realokasi cadangan lot bermasalah | Jika lot kedaluwarsa, dikarantina, atau kurang saat opname, cari lot pengganti dari bahan yang sama. Pertahankan urutan hak pesanan aktif sesuai D-029 dan status bayar. Kasir menerima daftar pesanan yang masih kekurangan untuk meminta persetujuan penggantian atau menjalankan refund yang berlaku. (FR-090, R-075). | Setelah MVP | BL-059, BL-064, BL-069 | AC-092 | Disepakati · D-033 |
| BL-079 | Konversi historis per baris penerimaan | Simpan konversi per baris penerimaan. Jika isi kemasan berubah, pilih ukuran baru saat menerima barang dan pertahankan ukuran yang tercatat pada transaksi sebelumnya. (FR-091, R-076). | Setelah MVP | BL-057, BL-062, BL-068 | AC-093 | Disepakati · D-033 |
| BL-080 | Penyesuaian biaya faktur susulan | Tandai biaya sementara atau belum lengkap pada laporan manajer. Saat faktur diterima, tautkan selisih biaya ke lot serta pemakaian terkait dengan riwayat perubahan terpisah dari mutasi jumlah. (FR-092, R-077). | Setelah MVP | BL-068, BL-071, BL-076 | AC-094 | Disepakati · D-033 |
| BL-081 | Kewenangan inventory | Staf penerima membukukan kiriman, barista mencatat pemakaian, waste dan tahan mutu, manajer menyetujui penyesuaian opname, koreksi biaya dan pelepasan karantina. Simpan pelaku, waktu, alasan dan sumber perubahan. (FR-093, R-078). | Setelah MVP | BL-044, BL-061 | AC-095 | Disepakati · D-034 |
| BL-082 | Data induk bahan dan resep | Sediakan ID stabil, presisi sesuai satuan, konversi yang tervalidasi dan penonaktifan bahan atau resep. Tampilkan resep aktif, pesanan dan pembelian terdampak sebelum bahan diarsipkan. (FR-094, R-079). | Setelah MVP | BL-057, BL-058 | AC-096 | Disepakati · D-034 |
| BL-083 | Perencanaan belanja | Simpan pemasok, ukuran dan kelipatan pembelian, waktu kirim serta saldo sasaran. Saran beli memperhitungkan stok bebas dan kiriman terbuka yang diperkirakan tiba saat dibutuhkan. Manajer mengirim pesanan pembelian setelah meninjau saran. (FR-095, R-080). | Setelah MVP | BL-065, BL-067, BL-073 | AC-097 | Disepakati · D-034 |
| BL-084 | Pemeriksaan pesanan beli, penerimaan dan faktur | Tandai barang yang tak dipesan, jumlah berlebih, atau selisih harga untuk keputusan manajer. Cocokkan faktur per kiriman dan dukung satu faktur untuk beberapa penerimaan. (FR-096, R-081). | Setelah MVP | BL-062, BL-067, BL-080 | AC-098 | Disepakati · D-034 |
| BL-085 | Identifikasi wadah dan lokasi | Sediakan label terbaca manusia untuk bahan, lot, lokasi dan batas pakai efektif. Jika satu lot dibagi ke beberapa wadah, catat jumlah tiap wadah; pemindaian label dapat ditambahkan kemudian. (FR-097, R-082). | Setelah MVP | BL-063, BL-075, BL-077 | AC-099 | Disepakati · D-034 |
| BL-086 | Peringatan mutu dan penyelesaian karantina | Tampilkan daftar mendekati kedaluwarsa, kedaluwarsa dan lot ditahan beserta penanggung jawab tindak lanjut. Catat keputusan akhir dan bukti tindakan per jumlah. (FR-098, R-083). | Setelah MVP | BL-069, BL-074, BL-078 | AC-100 | Disepakati · D-034 |
| BL-087 | Mutasi tahan pengulangan dan gangguan | Kaitkan setiap mutasi ke kejadian sumber. Jika koneksi putus, periksa hasil terakhir sebelum mengulang. Hentikan sementara penerimaan order baru yang memerlukan saldo otomatis bila ketersediaan aktual belum bisa dipastikan. (FR-099, R-084). | Setelah MVP | BL-043, BL-059, BL-061 | AC-101 | Disepakati · D-034 |
| BL-088 | Bahan aktual ketika proses terhenti | Beri barista cara mencatat jumlah yang benar-benar terpakai saat racikan atau batch dihentikan di tengah proses. Tautkan selisih terhadap takaran resep dan alasan ke tiket atau batch. (FR-100, R-085). | Setelah MVP | BL-060, BL-070 | AC-102 | Disepakati · D-034 |
| BL-089 | Siklus batch | Gunakan status Draf, Diproses, Selesai dan Gagal. Saat menutup batch, catat hasil layak, hasil rusak, lokasi, lot hasil dan batas pakai sesuai aturan outlet. Hanya hasil layak yang telah dilepas dapat dipakai untuk menu. (FR-101, R-086). | Setelah MVP | BL-070, BL-074, BL-076, BL-088 | AC-103 | Disepakati · D-034 |
| BL-090 | Hitung ulang dan persetujuan selisih | Tentukan jadwal hitung dan toleransi per bahan oleh outlet. Tampilkan daftar bahan belum dihitung, minta hitung ulang untuk selisih di luar toleransi dan pastikan satu hasil akhir yang disetujui per sesi hitung. (FR-102, R-087). | Setelah MVP | BL-064, BL-081 | AC-104 | Disepakati · D-034 |
| BL-091 | Pemakaian di luar penjualan | Sediakan kategori kalibrasi mesin, sampel, konsumsi staf, tumpah, dan rusak. Pisahkan jumlah serta biaya per tujuan dan tautkan ke pemakaian asal bila sebelumnya sudah dicatat. (FR-103, R-088). | Setelah MVP | BL-060, BL-061, BL-071 | AC-105 | Disepakati · D-034 |
| BL-092 | Aturan nilai perolehan dan penutupan periode | Manajer menetapkan komponen harga beli yang dipakai untuk HPP bahan, dasar alokasi diskon atau ongkir, dan aturan pembulatan. Setelah rekap periode disahkan, catat selisih susulan sebagai penyesuaian tertaut. (FR-104, R-089). | Setelah MVP | BL-071, BL-076, BL-080, BL-084 | AC-106 | Disepakati · D-034 |
| BL-093 | Laporan untuk tindakan | Sediakan kartu stok per bahan/lot/lokasi, saldo fisik-layak-bebas, daftar cadangan bermasalah, pembelian terbuka, selisih opname, waste dan biaya bahan per menu. Setiap angka dapat dibuka ke sumber. (FR-105, R-090). | Setelah MVP | BL-061, BL-065, BL-092 | AC-107 | Disepakati · D-034 |
| BL-094 | Urutan aktivasi dan uji penerimaan | Mulai dengan bahan dan resep menu terlaris. Jalankan pencatatan bayangan sampai hitung fisik, cadangan, penerimaan dan tiket cocok, lalu aktifkan ketersediaan otomatis per kelompok menu. Gunakan kembali kontrol manual untuk kelompok terdampak bila data perlu dipulihkan dan rekonsiliasi order yang diterima selama peralihan sebelum mengaktifkan otomatis lagi. (FR-106, R-091). | Setelah MVP | BL-017, BL-066, BL-072, BL-081 hingga BL-093 | AC-108 | Disepakati · D-034 |

## Acceptance Criteria

| ID | Skenario yang dapat diamati |
| --- | --- |
| AC-001 | Pelanggan yang sudah duduk memilih item dan mengirim pesanannya dari meja tanpa petugas kasir memasukkannya. |
| AC-002 | Untuk pesanan dari AC-001, pelanggan menyelesaikan pembayaran sambil tetap di meja, tanpa mendatangi kasir. |
| AC-003 | Untuk QRIS dan Bayar di outlet sebelum diracik, setelah pembayaran terkonfirmasi, barista langsung melihat item dan jumlah dari pesanan semula tanpa kasir mengetik atau meneruskan pesanan secara manual. Waktu tiket mengikuti AC-066. |
| AC-004 | Pelanggan memilih QRIS, membayar pesanan dari meja menggunakan HP, dan setelah pembayaran berhasil pesanan tersebut muncul di layar barista sesuai AC-003. Uji ini dilakukan setelah pemilihan penyedia pada BL-034. |
| AC-005 | Pada fase lanjutan, saat memilih transfer VA, pelanggan mendapat nomor VA dan nominal tagihan untuk dibayar lewat aplikasi bank. Setelah pembayaran berhasil terkonfirmasi, pesanan muncul di layar barista sesuai AC-003. |
| AC-006 | Pelanggan memilih Bayar di outlet pada checkout dan datang ke kasir. Kasir dapat membuka pesanan tersebut dengan item dan total yang sudah terisi. Selama menunggu pembayaran, pesanan belum tampil di layar barista. Setelah menerima pembayaran, kasir mengonfirmasinya dan barista langsung melihat tiket sesuai AC-003. |
| AC-007 | Dua pelanggan dari meja yang sama membuat pesanan terpisah dan memilih Bayar di outlet. Masing-masing melihat kode singkat berbeda di HP. Saat satu pelanggan menunjukkan atau menyebutkan kodenya sebelum tenggat, kasir memasukkan kode itu dan melihat item serta total milik pelanggan tersebut. Membuka pesanan saja tidak mengubah status pembayaran. |
| AC-008 | Kode muncul 12.00 dengan tenggat 12.15. Bila tidak ada dana atau percobaan belum pasti pada 12.15, order kedaluwarsa tanpa tiket. Percobaan baru pada atau sesudah tenggat ditolak. Konfirmasi yang sah sebelum tenggat tetap berlaku. |
| AC-009 | Saat pesanan Bayar belakangan dikirim, tiket langsung terlihat di bar dan tagihan muncul di daftar terbuka kasir beserta nomor meja dan total. Setelah 15 menit, kasir masih dapat membuka rincian dan mengonfirmasi pelunasan. Tagihan yang sudah lunas keluar dari daftar terbuka. Pelunasan hanya menutup tagihan dan menerbitkan struk. Konfirmasi ulang tetap merujuk ke satu pembayaran dan tiket asal. Waktu tiket mengikuti AC-066. |
| AC-010 | Kode pesanan terbit pukul 12.00 dengan tenggat 12.15. Pada pukul 12.10, kasir memperpanjang durasi menjadi 30 menit dan perubahan langsung berlaku tanpa persetujuan manajer. Jika pesanan masih menunggu pembayaran, tenggat di HP dan di kasir berubah menjadi pukul 12.30. Kasir dapat mengonfirmasi pembayaran pukul 12.20. Jika belum ada pembayaran atau transaksi tertunda saat tenggat baru tercapai, pesanan kedaluwarsa. Hasil transaksi yang belum jelas masuk pemeriksaan sesuai AC-055. Pesanan baru yang kodenya terbit pukul 12.11 mendapat tenggat pukul 12.41. Perpanjangan hanya menargetkan pesanan baru dan pesanan dengan status menunggu pembayaran saat perubahan berlaku. Jika kedaluwarsa menang lebih dulu, perpanjangan tidak membuka order kembali. |
| AC-011 | Untuk contoh uji, periode perpanjangan dari AC-010 berakhir pukul 12.25. Pesanan baru dengan kode yang terbit tepat pukul 12.25 mendapat tenggat 12.40 secara otomatis. Pesanan yang sebelumnya mendapat tenggat 12.30 tetap dapat dibayar pukul 12.29, dan kedua layar masih menunjukkan tenggat 12.30. Durasi baru kembali ke 15 menit pada 12.25 walaupun scheduler belum berputar. |
| AC-012 | Pelanggan memindai QR meja 07 dan melihat meja 07 sebelum mengirim pesanan. Untuk setiap pilihan pembayaran, pesanan di kasir dan tiket saat muncul di bar menunjukkan meja 07. Dua pesanan berbeda dari QR yang sama tetap dapat dibedakan sebagai pesanan. |

**AC-013 · Pelunasan terpisah di meja yang sama.** Dua pelanggan di meja 07 mengirim pesanan Bayar belakangan dari HP masing-masing. Kasir melihat dua tagihan terbuka untuk meja 07 dengan kode berbeda. Setelah kasir membuka kode pertama dan mengonfirmasi pembayaran, hanya tagihan pertama yang lunas. Tagihan kedua tetap terbuka dengan total semula dan dapat dilunasi menggunakan kode kedua.

**AC-014 · Penutupan tagihan sebagai kerugian.** Kasir mengajukan kerugian dengan alasan. Penolakan mempertahankan tagihan. Persetujuan atas tagihan yang masih belum lunas mencatat kerugian sekali dengan penerimaan Rp0. Dalam race pelunasan vs persetujuan kerugian, aksi kedua ditolak dan hasil akhir hanya satu.

**AC-015 · Pengantaran pilot.** Pelanggan memesan dari QR meja 07 dan mendapat petunjuk untuk menunggu di meja 07. Ketika barista menandai pesanan siap, staf dapat mencocokkan tiket dengan meja 07 dan menyerahkannya di sana. Status siap menunjukkan pesanan selesai diracik. Penyerahan terjadi saat staf memberikan pesanan kepada pelanggan. Untuk Bayar belakangan, penyerahan tetap memungkinkan tagihan dilunasi sebelum pulang.

**AC-016 · Opsi lanjutan.** Dua pesanan dari meja 07 dapat memiliki cara penyerahan berbeda. Jika pelanggan pertama memilih Ambil di bar, petunjuk pesanan dan tiket staf menunjukkan pengambilan di bar. Untuk pelanggan kedua yang memilih pengantaran, keduanya menunjukkan tujuan meja 07.

**AC-017 · D-018.** Saat staf menandai latte habis, pelanggan tidak dapat memesan latte. Bila latte tersedia dan hanya susu oat yang ditandai habis, pelanggan dapat memesan latte dengan susu lain yang tersedia. Pesanan dengan susu oat tidak dapat dikirim.

**AC-018 · D-019.** Untuk resep yang memerlukan 120 ml susu per porsi, jika sisa susu oat bebas setelah cadangan 100 ml dan susu biasa cukup, sistem otomatis menonaktifkan kombinasi latte dengan susu oat. Setelah stok bebas susu oat cukup untuk satu porsi, kombinasi itu kembali tersedia selama bahan lainnya mencukupi. Status Habis manual, lot kedaluwarsa, atau cadangan aktif ikut menentukan apakah kombinasi ini dapat dijual sesuai AC-077 dan AC-080.

**AC-019 · R-005.** Evaluasi pilot menampilkan median waktu antre, periode pengamatan, dan jumlah sampel sebelum dan selama pilot, serta jumlah pesanan yang pembayarannya selesai dari meja selama pilot. Pengamat mencatat waktu mulai antre hingga mulai dilayani pada jam sibuk sebanding. Tetapkan target bisnis sesudah baseline tersedia.

**AC-020 · R-009 · D-021.** Tenggat terakhir pukul 12.15. Pada pukul 12.20, pesanan yang belum dibayar tampil kedaluwarsa di HP dan kasir. Setelah pelanggan memeriksa ulang isi dan total, satu pengganti dengan kode baru dapat dibayar. Jika kasir dan pelanggan mencoba mengulang bersamaan, keduanya diarahkan ke pengganti yang sama. Pesanan pertama tidak menghasilkan tiket. Konfirmasi pembayaran pengganti menghasilkan satu tiket. Bila uang sudah diterima atau transaksi masih menunggu hasil, ikuti R-007 sebelum membuat pengganti.

**AC-021 · R-010.** Dua HP memindai QR meja 07. Masing-masing langsung melihat menu dan nomor meja serta dapat memesan tanpa instalasi, akun, atau nomor HP. Pelanggan pada sesi pertama hanya dapat membuka pesanan milik sesi tersebut, termasuk saat mencoba membuka tautan pesanan sesi kedua.

**AC-022 · R-011.** Pada ketiga pilihan pembayaran, ringkasan menunjukkan meja, item, pilihan bahan, jumlah, total akhir, dan kapan pelanggan membayar. Tombol konfirmasi menyampaikan tindakan berikutnya sesuai pilihan pelanggan, yaitu melanjutkan ke pembayaran QRIS, mendapatkan kode bayar di kasir, atau mengirim pesanan ke barista untuk Bayar belakangan.

**AC-023 · R-012.** Pelanggan Bayar belakangan memuat ulang halaman saat pesanan sedang diracik. Pesanan yang sama terbuka kembali dengan status produksi dan tagihan terbuka. Saat barista menandai siap, HP menampilkan petunjuk menunggu di meja dan status tagihan yang berlaku.

**AC-024 · R-013.** Pesanan A dibuat pukul 12.00 dan dibayar pukul 12.05. Pesanan B memilih Bayar belakangan dan dikirim pukul 12.03. B tampil lebih dulu. Pukul 12.06, tiket B menunjukkan waktu tunggu tiga menit dan A satu menit. Pada masing-masing tiket, barista dapat membaca meja, kode, jumlah dan pilihan bahan per item.

**AC-025 · R-014.** Satu pesanan berisi dua latte menghasilkan satu tiket. Saat satu barista menandai Mulai diracik, rekan melihat tiket tersebut sedang dikerjakan. Selama latte kedua masih dibuat, pesanan masih dalam pengerjaan. Setelah keduanya siap, barista menandai tiket Siap untuk satu pengantaran.

**AC-026 · R-015.** Dua tiket siap menuju meja 07. Staf mengambil tiket A dan menandainya Sedang diantar. Staf lain melihat tiket B masih siap diambil. Setelah pelanggan menerima A, staf menandai A Sudah diantar. Jika A memakai Bayar belakangan, tagihannya masih dapat dilunasi.

**AC-027 · R-016.** Pelanggan membatalkan pesanan Bayar di outlet yang belum dibayar, mengubah isi keranjang, lalu mengonfirmasi pesanan yang diperbaiki. Kasir melihat kode lama dibatalkan dan hanya dapat menerima pembayaran pesanan baru. Jika pembayaran sudah diterima atau sedang diperiksa, tindakan koreksi mandiri tidak tersedia.

**AC-028 · R-017.** Sebelum barista mulai, pelanggan meminta gula dikurangi dengan harga yang sama. Setelah staf mencatat persetujuan, barista melihat perubahan pada satu tiket yang sama. Jika barista sudah menandai Mulai diracik sebelum koreksi disimpan, atau perubahan menaikkan maupun menurunkan harga, permintaan diteruskan ke manajer.

**AC-029 · R-018.** Manajer menyetujui nominal refund dan sistem mencadangkannya terhadap dana asal. Dari pembayaran Rp100.000, dua persetujuan paralel Rp70.000 dan Rp50.000 tidak mencadangkan lebih dari Rp100.000. Bukti aktual menutup refund sekali. Pencairan tak pasti masuk pemeriksaan. Pembatalan Bayar belakangan belum lunas menutup atau merevisi tagihan dengan pengembalian Rp0.

**AC-030 · R-019.** Pelanggan tanpa HP memesan latte untuk meja 07. Kasir memilih opsi dan meja, menerima pembayaran, dan satu tiket muncul di bar. Untuk pelanggan yang sudah membawa kode dari HP, kasir membuka pesanan yang sama tanpa membuat salinan.

**AC-031 · R-020.** Tagihan Rp38.000 yang dibayar dengan uang Rp50.000 menunjukkan kembalian Rp12.000 dan penerimaan tunai Rp38.000. Pembayaran nontunai yang diterima kasir tersimpan dengan metodenya dan referensi yang tersedia. QRIS dari HP yang terverifikasi muncul sekali di rekap nontunai.

**AC-032 · R-021.** Jika saldo awal Rp100.000, penerimaan tunai bersih Rp200.000, dan refund tunai selesai Rp20.000, saldo yang diharapkan Rp280.000. Hitung fisik Rp275.000 menghasilkan selisih kurang Rp5.000 dan kasir mencatat alasannya. Tagihan meja yang masih terbuka muncul untuk shift berikutnya. Pelunasan pada shift berikut masuk ke rekap shift tersebut.

**AC-033 · R-022 · Pilot.** Dua latte dengan pilihan susu berbeda terlihat terpisah sampai ke tiket barista. Checkout meminta pilihan wajib yang belum terisi.

**AC-034 · R-023 · Pilot.** Perubahan harga saat item masih di keranjang terlihat sebelum konfirmasi. Rincian subtotal, tambahan, biaya dan pajak yang berlaku menjumlah ke total. Struk transaksi sebelumnya memakai harga saat diterima.

**AC-035 · R-024, R-048 · Pilot.** Uji referensi transaksi yang sama pada HP yang juga digunakan untuk membayar. Buktikan pencarian percobaan setelah timeout, status/waktu bayar dari penyedia dan jalur refund atau rekonsiliasi. Catat hasil sebelum memilih vendor. Setelah integrasi, uji lagi sampai tiket muncul.

**AC-036 · R-025 · Pilot.** Struk lunas memuat kode, meja, item, total, metode, dan waktu bayar. Cetak ulang setelah kegagalan printer memakai transaksi yang sama. Tagihan terbuka menampilkan rincian dan status belum lunas.

**AC-037 · R-026 · Pilot.** Ketika layanan dijeda atau ditutup, kiriman baru tertahan dan keranjang sesi tetap tersimpan. Pesanan aktif masih bisa disajikan dan dilunasi. Setelah buka kembali, checkout memeriksa status terbaru.

**AC-038 · R-027 · Pilot.** Sesudah satu pesanan dari meja 07 dipindah ke 09, HP, POS, dan tiketnya menampilkan 09. Pesanan lain di 07 tetap benar. QR yang diganti tidak dapat membuka sesi baru.

**AC-039 · R-028 · Pilot.** Saat pelanggan kehilangan kode, kasir menemukan pesanan dengan mencocokkan meja, item dan total. Daftar menunjukkan nominal, metode, dan tindakan sesuai status. Jika meja, item dan total identik, cocokkan penanda tambahan sesuai AC-060 sebelum pelunasan.

**AC-040 · R-029 · Pilot.** Dua terminal mengonfirmasi tagihan yang sama dan melihat hasil konsisten. Sistem mencatat satu penerimaan, satu struk dan paling banyak satu tiket utama. Jika hasil penerimaan fisik belum pasti, terminal berikutnya mengikuti pemeriksaan.

**AC-041 · R-030 · Pilot.** Percobaan membuka shift kedua pada laci aktif tertahan. Manajer dapat menelusuri saldo awal, penjualan tunai bersih, refund, kas masuk atau keluar, selisih fisik, dan penyesuaian setelah tutup.

**AC-042 · R-031 · Pilot.** Saat dua barista mengambil tiket bersamaan, keduanya melihat satu penanggung jawab. Dengan suara dimatikan, tiket baru tetap terlihat dan waktu tunggu dihitung sejak masuk antrean.

**AC-043 · R-032 · Pilot.** Kasir melihat item yang bermasalah dan alasannya. Setelah disepakati penyelesaiannya, tiket baru bisa ditandai siap ketika seluruh item yang akan disajikan telah selesai.

**AC-044 · R-033 · Pilot.** Koneksi putus setelah Kirim. Ketika tersambung, sistem memeriksa hasil kiriman pertama. Keranjang dapat dipulihkan dan tiket aktif muncul kembali di bar tanpa duplikasi.

**AC-045 · R-034 · Pilot.** Barista dapat mengelola produksi, kasir mencatat pelunasan dan manajer memutuskan persetujuan. Riwayat koreksi tiket, perpanjangan tenggat, refund, dan kerugian dapat ditelusuri.

**AC-046 · R-035 · Pilot.** Pada shift uji, angka ringkasan transaksi cocok dengan rincian sumber. Waktu antre, masuk hingga siap, dan siap hingga diantar dapat dibandingkan secara terpisah.

**AC-047 · R-036 · Pilot.** Uji tiga jalur bayar, dua pelanggan satu meja, bayar tertunda, koreksi, refund, putus koneksi, pengantaran dan pergantian kasir. Cocokkan tiket, penerimaan, dan tagihan akhir dengan transaksi uji. Pilot juga harus memenuhi ukuran waktu tiket dan pengamatan antrean pada AC-066. Masukkan racik ulang per item, alih tugas akun staf, dan alur HP/POS yang aksesibel. Untuk pembukaan pilot, sertakan hasil latihan pemulihan AC-069. Gunakan laporan TASK-035 untuk mencocokkan struk, pembayaran, refund, mutasi kas, kerugian dan tagihan terbuka terhadap transaksi sumber. Catat hasil tiap pemeriksaan sebelum sign-off.

**AC-048 · R-033 · Lanjutan.** Transaksi offline dalam cakupan fase ini muncul satu kali setelah sinkronisasi. Konflik dapat ditelusuri dan pembayaran eksternal mengikuti hasil verifikasi penyedia.

**AC-049 · R-036 · Lanjutan.** Pesanan takeaway dapat dibayar, disiapkan, dan diserahkan menggunakan identitas pesanan tanpa membutuhkan meja dine-in.

**AC-050 · R-036 · Lanjutan.** Pesanan antar dapat dikaitkan dengan tujuan pengantaran serta dilacak sampai diserahkan.

**AC-051 · R-036 · Lanjutan.** Pelunasan gabungan dapat ditelusuri ke pesanan asal dengan total yang sesuai.

**AC-052 · R-036 · Lanjutan.** Jumlah pembayaran dapat dicocokkan dengan total tagihan dan sisa yang masih harus dibayar.

**AC-053 · R-036 · Lanjutan.** Transaksi dan hak akses dapat dibedakan per outlet, dan laporan menelusuri transaksi ke outlet asal.

**AC-054 · R-037 · Pilot.** Uji ketiga alur dari awal hingga lunas serta ulangi konfirmasi. Pada QRIS, simulasikan timeout pembuatan QR setelah penyedia berhasil, webhook duplikat, webhook dan query paralel, serta status lama setelah sukses. Hasilnya satu pelunasan, satu struk dan satu tiket utama per pesanan. Selisih nominal masuk pemeriksaan tanpa tiket.

**AC-055 · R-038 · Pilot.** Aksi Mulai pukul 12.14.59 dan konfirmasi pukul 12.15.01 menghasilkan satu pelunasan, struk dan tiket prabayar jika bukti cocok. Setelah putus sebelum konfirmasi, terminal lain melihat Perlu diperiksa dan penagihan/pesan ulang tertahan. QRIS tepat waktu pada order OPEN yang diperiksa mengikuti aturan yang sama. Dana sah pada EXPIRED atau CANCELLED membuka kasus refund tanpa tiket, baik pengganti sudah ada maupun belum. Jika dana nihil terverifikasi, lepaskan percobaan dan izinkan pemulihan sesuai status.

**AC-056 · R-039 · Pilot.** Uji pembatalan satu item Rp25.000 dari order Rp60.000 tanpa biaya tambahan. Tagihan terbuka menjadi Rp35.000 atau, jika sudah lunas, refund Rp25.000. Untuk koreksi dari order lunas Rp35.000 menjadi Rp42.000, pengganti baru boleh dikirim setelah refund penuh Rp35.000 selesai dan pelanggan mengonfirmasi harga/ketersediaan. Retry menghasilkan paling banyak satu refund penuh dan satu pengganti.

**AC-057 · R-040 · Pilot.** Saat pembatalan disetujui dan tiket sedang dibawa, tahan refund hingga pengantar aktif mengonfirmasi penarikan. Jika penyerahan terjadi dahulu, catat penyerahan dan akhiri jalur pembatalan prapenyerahan. Jika penarikan dahulu, aksi dari layar usang tidak boleh mencatat penyerahan item tertarik. Untuk penarikan sebagian, sisa item kembali ke Siap dan refund mengikuti item tertarik. Tagihan yang tidak tertagih setelah penyerahan mengikuti AC-014.

**AC-058 · R-041 · Pilot.** Saat tombol ditekan, opsi oat berubah menjadi Habis atau harga naik. Pelanggan melihat perubahan sebelum timbul tagihan QRIS atau tiket produksi.

**AC-059 · R-042 · Pilot.** Penerimaan dan pencairan tunai mengikat laci OPEN aktual. Refund tunai sore untuk penjualan pagi mengurangi laci sore. Jika tutup laci lebih dahulu, pencairan menunggu laci aktif. Jika uang mungkin sudah berpindah tetapi belum terkonfirmasi, tutup laci ditahan sampai bukti cocok. Refund yang belum mulai cair masuk serah terima. QRIS terlambat tercatat sekali di rekap nontunai dengan referensi asal.

**AC-060 · R-043 · Pilot.** Dua tagihan identik dari meja 07 tetap dapat dibedakan. Mengetahui kode orang lain saja tidak memberi akses pelanggan ke rincian tagihan atau aksi pembatalan.

**AC-061 · R-044 · Pilot.** Setelah pesanan A dipindah ke meja 09, pesanan B tetap di 07. Muat ulang menampilkan keduanya. Setelah kunjungan berakhir atau QR dicabut, pesanan susulan meminta pemindaian aktif. Pelacakan dan pelunasan pesanan yang sah tetap tersedia. Pelanggan berikutnya hanya melihat sesinya sendiri.

**AC-062 · R-045 · Pilot.** Dua staf mengambil tiket bersamaan dan hanya satu ditugaskan. Handoff, tujuan meja terbaru dan pengembalian ke Siap tercatat. Aksi dari pengantar lama atau revisi tujuan lama ditolak sampai layar dimuat ulang. Jika pengantaran sedang ditahan, pengantar aktif menggunakan hasil penyerahan atau penarikan dari AC-057.

**AC-063 · R-046 · Pilot.** Manajer menetapkan petugas buka/tutup serta kewenangan antar. Kasir menjeda dan melanjutkan layanan dengan riwayat pelaku dan waktu. Ganti shift saat ada pesanan aktif dan periksa tiket serta tagihan tetap tersedia. Akun kasir dengan peran tambahan tidak bisa menyetujui pengajuannya sendiri.

**AC-064 · R-047 · Pilot.** POS dan HP menghasilkan total yang sama untuk beberapa item dan tambahan harga. Refund sebagian dapat ditelusuri ke rincian dan nominal transaksi asal.

**AC-065 · R-048 · Pilot.** Verifikasi katalog manual dan harga yang sama pada HP/POS. Catat bukti uji vendor sebelum integrasi sesuai AC-035. Sesudah integrasi, buktikan bahwa retry setelah timeout dan webhook/query yang datang bersamaan menggunakan percobaan yang sama serta hasil mismatch tertahan.

**AC-066 · R-049 · Pilot.** Uji shift melaporkan persentase tiket dalam 3 detik, jumlah tiket hilang/ganda, median waktu antre, dan sampel per periode. Lulus bila sedikitnya 95% tiket tampil dalam 3 detik sejak pemicu sah pada koneksi normal, dengan nol tiket hilang atau ganda pada sampel. Bandingkan waktu antre pada jam sebanding dengan baseline dan target yang ditetapkan outlet.

**AC-067 · R-050 · Inti MVP.** Pada pesanan dua minuman yang sudah diantar, satu salah racik. Sebelum persetujuan, tugas pengganti belum terbit. Sesudah disetujui, barista menerima satu tugas untuk item itu dan staf mencatat penyerahan ulang. Percobaan mengirim ulang persetujuan tetap merujuk pada tugas yang sama. Tagihan dan penerimaan pelanggan tetap sesuai transaksi asal.

**AC-068 · R-051 · Inti MVP.** Di M1, cabut sesi tablet hilang dan periksa bahwa tindakan berikutnya ditolak hingga login kembali. Di M2, uji pengambilalihan tiket yang sedang diracik dan tiket yang sedang diantar dari akun yang tidak bisa melanjutkan tugas. Hanya staf berwenang yang dapat mengambil alih. Riwayat mencatat staf asal dan pengganti. Tiket yang sama meneruskan progresnya dan perangkat lama tidak dapat mengubahnya. Ulangi alur lintas peran pada uji satu shift M6.

**AC-069 · R-052 · Sebelum pilot.** Pulihkan cadangan di lingkungan terpisah. Cocokkan tagihan terbuka, tiket aktif dan transaksi Perlu diperiksa dengan bukti kasir atau penyedia. Catat durasi pemulihan, selisih, transaksi terdampak dan penyelesaiannya sebelum layanan dibuka kembali.

**AC-070 · R-053 · Inti MVP.** Dengan teks HP diperbesar, pelanggan dapat membaca total, membedakan Sudah dibayar dan Siap diantar melalui label teks, lalu menyelesaikan checkout. Kasir dapat menemukan kode, memeriksa total dan mencapai konfirmasi pembayaran dengan keyboard.

**AC-071 · R-054 · Setelah MVP.** Dua kemasan susu berukuran 1 liter dicatat sebagai tambahan 2.000 ml. Saldo dan resep sama-sama memakai ml.

**AC-072 · R-055 · Setelah MVP.** Dua latte oat dengan extra shot memakai dua kali takaran oat dan dua tambahan shot. Perubahan resep sesudah pesanan diterima tetap memungkinkan penelusuran ke takaran semula.

**AC-073 · R-056 · Setelah MVP.** Sisa oat cukup untuk satu latte. Checkout A diterima sebelum B. A mendapat cadangan sementara dan dapat membayar sampai tenggat yang berlaku. B melihat opsi oat tidak tersedia selama cadangan A aktif dan tidak diminta membayar opsi itu. Jika A membayar tepat waktu, alokasi A dikukuhkan. Jika A batal atau kedaluwarsa tanpa pembayaran tertunda, cadangan dilepas dan B dapat mencoba checkout lagi. Hasil bayar meragukan mengikuti R-038 sebelum pelepasan. Dua checkout bersamaan menghasilkan satu alokasi. Pada Bayar belakangan yang diterima lebih dahulu, tiket langsung terbit dan pelunasan sebelum pulang tidak menambah pemakaian.

**AC-074 · R-057 · Setelah MVP.** Penggantian susu sebelum diracik melepas cadangan lama hanya setelah pengganti tersedia. Untuk satu item salah racik, terlihat pemakaian racikan awal dan pengganti, dengan satu kali potong per racikan meski status dikirim ulang.

**AC-075 · R-058 · Setelah MVP.** Dari saldo awal, semua mutasi dapat ditelusuri ke saldo akhir. Hasil hitung 900 ml terhadap saldo buku 1.000 ml menghasilkan penyesuaian minus 100 ml setelah tinjauan manajer. Bahan racikan yang sudah dibukukan tidak dikurangi lagi sebagai waste.

**AC-076 · R-059 · Setelah MVP.** Dari 10 kemasan yang datang, staf mencatat 8 layak dan 2 rusak. Saldo siap pakai bertambah 8 dan alasan penolakan 2 kemasan dapat ditelusuri ke kiriman. Menyimpan ulang penerimaan yang sama tetap menghasilkan satu mutasi penerimaan.

**AC-077 · R-060 · Setelah MVP.** Terdapat dua lot susu layak. Lot dengan tanggal kedaluwarsa terdekat diprioritaskan. Setelah kedaluwarsa, sisa lot tersebut tidak dapat dialokasikan. Pencatatan pembuangannya mengurangi saldo fisik satu kali.

**AC-078 · R-061 · Setelah MVP.** Pukul 10.00 saldo buku 1.000 ml dan fisik 900 ml. Pada 10.02 produksi memakai 120 ml. Saat hasil disetujui, koreksi minus 100 ml menghasilkan saldo 780 ml. Jika cadangan aktif melampaui saldo layak, alokasi baru tertahan dan staf melihat pesanan yang terdampak.

**AC-079 · R-062 · Setelah MVP.** Dari 1.000 ml layak dan 700 ml dicadangkan, saldo bebas 300 ml. Dengan ambang 400 ml tampil satu peringatan. Muat ulang tidak menggandakan peringatan dan setelah pengisian membawa saldo bebas di atas ambang, peringatan selesai.

**AC-080 · R-063 · Setelah MVP.** Ketika susu oat ditandai Habis oleh staf meski saldonya cukup, pelanggan dapat memilih susu lain. Jika status manual dibuka tetapi saldo bebas tinggal 100 ml untuk resep 120 ml, oat tetap tidak dapat dipesan. Staf dapat melihat penyebabnya dan opsi kembali tersedia ketika semua syarat terpenuhi.

**AC-081 · R-064 · Setelah MVP.** Dari 10 kemasan yang dipesan, 8 diterima layak dan 2 ditolak. Jika pemasok menjanjikan pengganti, saldo bertambah 8 dan 2 masih terbuka. Saat pengganti diterima layak, pesanan pembelian selesai dengan total 10 kemasan diterima.

**AC-082 · R-065 · Setelah MVP.** Dari 8 kemasan yang sudah dibukukan, retur 1 dari lot asal menghasilkan saldo 7 jika belum ada pemakaian. Dua kemasan yang ditolak ketika datang tetap tercatat pada penerimaan awal. Mutasi retur dapat ditelusuri beserta cadangan atau pemakaian yang terdampak.

**AC-083 · R-066 · Setelah MVP.** Jika lot A ditahan, checkout hanya memakai lot layak lainnya. Staf melihat cadangan A yang perlu dialokasikan ulang sebelum produksi serta pesanan yang sudah memakai A. Keputusan akhir manajer tercatat, dan retur atau pembuangan hanya sekali mengurangi saldo fisik.

**AC-084 · R-067 · Setelah MVP.** Untuk batch sirup dengan hasil rencana 2.000 ml dan hasil aktual 1.800 ml, bahan masuk terpakai sekali dan stok sirup bertambah 1.800 ml. Latte yang memakai 20 ml menyisakan 1.780 ml bila tidak ada pemakaian lain. Gula batch tidak dipotong lagi saat latte diracik.

**AC-085 · R-068 · Setelah MVP.** Dari lot seharga Rp20.000 per liter, 120 ml menyumbang biaya susu Rp2.400. Penerimaan lot baru dengan harga lain tetap mempertahankan biaya historis racikan pertama. Manajer dapat menelusuri biaya racikan awal, pengganti dan bahan terbuang ke pemakaian terkait.

**AC-086 · R-069 · Setelah MVP.** Dari 1.000 ml layak hasil hitung awal, pesanan aktif memerlukan 300 ml. Setelah peralihan, saldo fisik 1.000 ml dan saldo bebas 700 ml. Penerimaan yang sudah termasuk dalam hitungan awal tidak dimasukkan lagi. Catatan awal mencantumkan waktu hitung, lot, kelayakan, kedaluwarsa yang berlaku dan sumber harga. Biaya yang belum diketahui ditandai untuk dilengkapi.

**AC-087 · R-070 · Setelah MVP.** Dari 10 kemasan, 8 sudah diterima. Pemasok batal mengirim 2 sisanya. Saldo tetap 8 dan 2 tersebut keluar dari daftar barang dalam perjalanan. Riwayat menunjukkan jumlah awal, penerimaan 8, pembatalan 2 dan alasannya. Kebutuhan isi ulang dihitung kembali.

**AC-088 · R-071 · Setelah MVP.** Lot gula A dipakai di sirup S1 dan S2. Saat A ditahan, staf menemukan kedua batch, sisa sirup dan pesanan yang sudah memakai S1 atau S2. Batch dari lot gula lain tetap tersedia. Manajer dapat menelusuri batch yang memakai campuran dua lot ke kedua lot asal.

**AC-089 · R-072 · Setelah MVP.** Dua kemasan dari lot yang sama dapat memiliki batas pakai berbeda ketika hanya satu dibuka. Jika batas kemasan terbuka terlewati, hanya sisanya yang keluar dari saldo layak. Waktu buka tiap wadah dapat diperiksa dan batas efektif mengikuti yang lebih awal dari kedua batas.

**AC-090 · R-073 · Setelah MVP.** Bahan batch berbiaya Rp36.000 menghasilkan 1.800 ml sirup layak. Biayanya Rp20/ml, sehingga takaran 20 ml menyumbang Rp400 ke biaya bahan minuman. Hasil nol masuk catatan batch gagal tanpa membentuk biaya per ml. Biaya batch gagal tetap dapat ditelusuri ke lot bahan yang terpakai.

**AC-091 · R-074 · Setelah MVP.** Dari 2.000 ml satu lot di gudang, staf memindahkan 500 ml ke bar. Gudang menunjukkan 1.500 ml, bar 500 ml, dan total outlet 2.000 ml. Pemindahan belum membukukan pemakaian resep. Identitas lot, biaya, batas pakai dan cadangan pada jumlah yang dipindah dapat ditelusuri di lokasi tujuan.

**AC-092 · R-075 · Setelah MVP.** Lot A untuk dua pesanan dikarantina. Lot B cukup untuk satu pesanan. Cadangan dipindahkan satu kali ke pesanan pertama yang masih berhak. Tiket terdampak lainnya terlihat di bar dan POS agar staf menyelesaikannya sebelum meracik. Saat pengganti habis, kasir melihat tindakan penggantian atau refund sesuai keputusan pelanggan dan aturan pembayaran. Pelunasan Bayar belakangan tetap mengikuti D-012.

**AC-093 · R-076 · Setelah MVP.** Kiriman pertama 2 botol × 1.000 ml, kiriman berikutnya 2 botol × 750 ml. Sebelum pemakaian, total penerimaan 3.500 ml. Retur satu botol dari kiriman kedua mengurangi 750 ml. Catatan kiriman pertama tetap memakai konversi 1.000 ml per botol.

**AC-094 · R-077 · Setelah MVP.** Dari 1.000 ml, sebanyak 400 ml sudah terpakai. Harga sementara Rp20.000/liter kemudian dikonfirmasi Rp22.000. Sistem menunjukkan penyesuaian Rp800 pada pemakaian dan Rp1.200 pada sisa lot, dengan jumlah fisik tetap 600 ml. Riwayat memuat harga sementara, harga final, lot, dan referensi faktur. Penyesuaian biaya tidak menghasilkan mutasi kuantitas.

**AC-095 · R-078 · Setelah MVP.** Staf dapat langsung menahan susu yang diragukan. Hanya pejabat outlet yang diberi kewenangan manajer dapat melepasnya. Penyesuaian saldo oleh staf menunggu peninjauan.

**AC-096 · R-079 · Setelah MVP.** Resep 7,5 gram untuk dua porsi memakai 15 gram. Resep lama tetap dapat ditelusuri saat bahan berganti nama. Versi baru tidak menimpa pesanan aktif.

**AC-097 · R-080 · Setelah MVP.** Sasaran 10 liter, stok bebas 3 liter dan 4 liter akan tiba tepat waktu. Usulan 3 liter dibulatkan sesuai ukuran kemasan. Kiriman yang terlambat ditandai.

**AC-098 · R-081 · Setelah MVP.** Dari pesanan 10 botol datang 12. Dua tambahan menunggu keputusan. Tagihan atas 12 terlihat sebagai selisih selama penerimaan layak baru 10.

**AC-099 · R-082 · Setelah MVP.** Satu wadah 1.000 ml dibagi menjadi 600 dan 400 ml. Kedua label dapat ditelusuri ke lot asal dan tidak menghasilkan saldo tambahan.

**AC-100 · R-083 · Setelah MVP.** Dari 5 liter yang ditahan, manajer meretur 3 liter dan membuang 2 liter. Kasus ditutup sesudah seluruh jumlah, batch turunan dan cadangan yang terdampak ditinjau.

**AC-101 · R-084 · Setelah MVP.** Dua percobaan menyimpan penerimaan yang sama, menekan Mulai diracik, atau mengonfirmasi pindah lokasi masing-masing menghasilkan satu perubahan fisik. Pesanan aktif dapat direkonsiliasi setelah koneksi pulih. Setelah pemulihan, cocokkan cadangan dan tiket dengan transaksi sumber sebelum menerima pesanan yang memerlukan saldo otomatis.

**AC-102 · R-085 · Setelah MVP.** Resep memerlukan dua bahan. Minuman dibatalkan sesudah espresso dibuat, sebelum susu dituang. Pemakaian akhir mencerminkan espresso, cadangan susu dilepas dan pemakaian yang terlanjur dibukukan dikoreksi satu kali.

**AC-103 · R-086 · Setelah MVP.** Barista belum dapat menjanjikan sirup yang sedang dibuat. Batch gagal memiliki biaya dan alasan yang bisa ditelusuri. Pembukaan kembali keputusan hasil memakai koreksi tercatat.

**AC-104 · R-087 · Setelah MVP.** Dua staf menghitung bahan yang sama di lokasi berbeda. Jumlah digabung pada waktu acuan yang sesuai. Persetujuan yang dikirim dua kali menghasilkan satu penyesuaian.

**AC-105 · R-088 · Setelah MVP.** Kopi 40 gram untuk kalibrasi mesin masuk biaya operasional shift dan dapat ditelusuri ke lot. Pesanan racik ulang yang sudah membebankan kopi tidak dipotong lagi.

**AC-106 · R-089 · Setelah MVP.** Diskon satu faktur dialokasikan ke lot sehingga jumlah nilainya cocok dengan faktur. Koreksi biaya lot dapat ditelusuri sampai sisa bahan, biaya racikan dan batch olahan yang sudah menggunakan lot itu.

**AC-107 · R-090 · Setelah MVP.** Manajer menelusuri penurunan saldo susu dari laporan harian ke tiket atau mutasi penyebab. Laporan membedakan saldo fisik, saldo layak dan saldo bebas serta menandai HPP yang masih sementara.

**AC-108 · R-091 · Setelah MVP.** Simulasikan satu siklus beli–terima–pindah–cadangkan–racik–opname–rekap, ditambah porsi terakhir, kiriman ganda, racik ulang, lot ditahan, batch gagal dan faktur terlambat. Periksa satu mutasi per sumber, jumlah fisik per lot, cadangan aktif dan biaya yang bisa ditelusuri. Sertakan bukti uji pengalihan terkendali ke manual dan rekonsiliasi sebelum kembali ke otomatis.

## Open Questions

- **OQ-001 · Terjawab oleh D-002.** Saat jam ramai, pelanggan paling sering memindai QRIS di kasir melalui mobile banking atau e-wallet.
- **OQ-002 · Diperjelas oleh D-003.** Pelanggan yang ingin membayar lewat transfer bank dapat memilih VA langsung saat checkout.
- **OQ-003 · Terjawab oleh D-004.** Transfer VA ditunda hingga setelah MVP.
- **OQ-004 · Terjawab oleh D-005.** Pelanggan datang ke kasir hanya untuk membayar.
- **OQ-005 · Terjawab oleh D-006.** Kasir membuka pesanan menggunakan kode singkat yang ditunjukkan atau disebutkan pelanggan.
- **OQ-006 · Terjawab oleh D-007.** Pesanan Bayar di outlet otomatis kedaluwarsa jika masih belum dibayar setelah 15 menit.
- **OQ-007 · Terjawab oleh D-008.** Barista langsung menerima pesanan Bayar belakangan. Pelanggan melunasinya sebelum pulang.
- **OQ-008 · Terjawab oleh D-009.** Perpanjangan juga berlaku untuk pesanan yang masih menunggu pembayaran. Tenggat baru terlihat di HP pelanggan.
- **OQ-009 · Terjawab oleh D-010.** Kasir dapat langsung memperpanjang tenggat tanpa persetujuan manajer.
- **OQ-010 · Terjawab oleh D-011.** Durasi pesanan baru otomatis kembali ke 15 menit saat periode perpanjangan berakhir.
- **OQ-011 · Terjawab oleh D-012.** Bayar belakangan masuk pilot.
- **OQ-012 · Terjawab oleh D-014.** Kasir melihat dan melunasi tagihan per pesanan menggunakan kode masing-masing.
- **OQ-013 · Terjawab oleh D-015.** Kasir mengajukan tagihan tidak tertagih sebagai kerugian dengan alasan wajib dan persetujuan manajer.
- **OQ-014 · Terjawab oleh D-016 dan D-017.** Pilot menggunakan pengantaran ke meja. Ambil di bar menjadi opsi setelah MVP.
- **OQ-015 · Terjawab oleh D-018 dan D-019.** Pilot menggunakan pengaturan manual. Otomatisasi berbasis stok dan resep masuk fase lanjutan.
- **OQ-016 · Terjawab oleh D-021.** Alur pesan ulang setelah tenggat masuk pilot.
- **Paket operasional terjawab oleh D-026.** Pemilihan penyedia QRIS menunggu hasil uji satu HP (BL-034). Rincian operasional kanal lanjutan dan rekonsiliasi transaksi penuh saat offline dijadwalkan setelah pilot.
- **Kesiapan pilot.** Cakupan inti pelanggan, kasir dan barista sudah memiliki alur serta kriteria penerimaan. Bukti uji satu HP, contoh perhitungan harga outlet, baseline antrean, latihan pemulihan, dan hasil uji satu shift diperlukan saat persiapan rilis.
- **Inventory satu outlet.** Paket R-054 hingga R-091 disetujui. Hasil review menyeluruh mencatat empat usulan kebijakan untuk ditinjau (R-092 hingga R-095).

## Architecture Considerations

**Inventory setelah MVP.** Gunakan urutan penerimaan checkout pada sistem ketika dua perangkat mengirim hampir bersamaan. Terima seluruh cadangan yang diperlukan untuk satu pesanan dalam satu perubahan konsisten. Saldo bebas adalah saldo fisik layak dikurangi cadangan aktif. Saat racikan dimulai, kurangi saldo fisik dan lepaskan cadangan terkait dalam satu perubahan agar jumlah bebas tidak terpotong dua kali.

Alur D-001 memerlukan hubungan yang dapat ditelusuri antara pesanan pelanggan, pembayaran yang berhasil, dan tiket yang dilihat barista. Hal yang perlu dikaji adalah bagaimana sistem mengenali keberhasilan pembayaran serta bagaimana barista menerima pesanan jika layar sempat terputus. Pilihan penyedia pembayaran dan mekanisme pengiriman tiket masih terbuka.

Untuk QRIS, skenario yang perlu diuji adalah pelanggan yang membuka checkout dan aplikasi pembayaran di HP yang sama. Untuk VA, pembuatan nomor pembayaran dan konfirmasi dana masuk merupakan dua peristiwa berbeda. Tiket barista mengikuti konfirmasi pembayaran sesuai FR-003.

Pada pilihan Bayar di outlet, kode singkat harus mengarah ke satu pesanan yang menunggu pembayaran di outlet tersebut. Membuka pesanan lewat kode dan mengonfirmasi pembayarannya adalah dua tindakan terpisah.

Layar pelanggan dan kasir memakai tenggat terbaru yang sama. Saat penerimaan sudah dimulai dan hasilnya belum jelas, gunakan Perlu diperiksa sampai ada keputusan tercatat sesuai FR-053.

Waktu berakhirnya periode perpanjangan menentukan durasi yang diberikan saat pesanan baru dibuat. Kedaluwarsa setiap pesanan mengikuti tenggat yang tersimpan untuk pesanan tersebut.

Pada Bayar belakangan, pesanan dapat selesai disajikan saat tagihan masih terbuka. Status produksi dan status pembayaran perlu dapat dilacak secara terpisah agar pelunasan tidak mengirim ulang tiket dan aturan kedaluwarsa antrean kasir tidak menghapus tagihan.
