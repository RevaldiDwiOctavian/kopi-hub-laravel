# Pemulihan PostgreSQL KopiHub

Runbook satu outlet untuk TASK-038, BL-055, R-052 dan AC-069. Target pemulihan maksimal 30 menit. Target kehilangan data maksimal 15 menit. Cadangan logis harian memiliki retensi 30 hari. PITR memerlukan base backup dan rangkaian WAL yang lengkap. [Desain keamanan](security-design.md#5-backup--recovery-r-052-bl-055-ac-069) · [Arsip WAL dan PITR PostgreSQL](https://www.postgresql.org/docs/18/continuous-archiving.html)

## Cadangan logis harian

1. Jadwalkan satu kali per hari melalui scheduler host backup. Gunakan PowerShell 7.4+, GnuPG, dan klien PostgreSQL dengan major yang sama. Gunakan akun backup dengan izin koneksi dan baca seluruh skema aplikasi, termasuk sequence. Atur `PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER` dan `PGPASSFILE` melalui konfigurasi job. Batasi izin file password ke akun job. Untuk PostgreSQL jarak jauh, set `PGSSLMODE=verify-full` dan gunakan CA dari operator.
2. Pasang public key pemulihan di keyring job dan verifikasi fingerprint melalui kanal terpisah. Simpan private key dan artefak backup di lokasi terpisah dengan akses pemulihan yang sudah diuji. Pilih direktori kerja khusus pada volume terenkripsi. Skrip menghapus dump plaintext sementara ketika selesai atau saat terjadi error yang tertangani. Setelah proses mati paksa, operator perlu memeriksa file sementara di volume kerja.
3. Jalankan contoh berikut dari root repo. Variabel contoh berasal dari konfigurasi scheduler. Tujuan publikasi adalah direktori off-site terpasang dengan akses terpisah. Penulisan dan rename file sementara harus didukung oleh filesystem tujuan.

```powershell
$stamp = [DateTime]::UtcNow.ToString('yyyyMMddTHHmmssZ')
$archive = Join-Path $offsiteDirectory "kopihub-$stamp.pgdump.gpg"
./database/postgresql-backup.ps1 -Recipient $recoveryFingerprint `
    -ArchivePath $archive -WorkDirectory $encryptedWorkDirectory
```

Skrip memvalidasi daftar isi cadangan custom, mengenkripsi file, memublikasikan dengan rename, lalu mencetak SHA-256. Simpan checksum dan hasil job di log operasional terpisah. Pantau job yang gagal dan backup yang belum terbit dalam 24 jam. Tetapkan retensi 30 hari di penyimpanan off-site dan periksa bahwa akun produksi tidak dapat menghapus cadangan di sana.

## Base backup dan arsip WAL

- Gunakan PITR bawaan layanan PostgreSQL jika tersedia. Periksa retensi base backup dan WAL, enkripsi, lokasi penyimpanan, izin restore dan frekuensi pengiriman. Simpan bukti pengaturan dan hasil restore dari layanan tersebut.
- Untuk PostgreSQL mandiri, aktifkan `wal_level=replica` dan `archive_mode=on`. Atur `archive_timeout` paling lama 5 menit untuk memberi ruang bagi transfer dan retry dalam target 15 menit. Proses arsip hanya boleh mengembalikan sukses setelah file tersimpan durabel off-site. Perlakukan salinan yang sudah ada sebagai sukses hanya setelah isinya dipastikan identik. Gunakan penyimpanan terenkripsi dan pantau antrean arsip, kegagalan dan umur pengiriman. `archive_timeout` menentukan kapan segmen dapat ditutup saat ada perubahan dan tidak menjamin bahwa file sudah sampai. [Pengaturan archiving PostgreSQL](https://www.postgresql.org/docs/18/runtime-config-wal.html#RUNTIME-CONFIG-WAL-ARCHIVING)
- Jadwalkan base backup, misalnya harian, melalui koneksi replikasi yang dibatasi atau fitur layanan terkelola. Untuk PostgreSQL mandiri, buat backup ke direktori kerja terenkripsi baru dengan `pg_basebackup --format=plain --wal-method=stream --checkpoint=fast` dan verifikasi dengan `pg_verifybackup` dari major yang sama. Salin ke lokasi off-site terenkripsi. Simpan base backup dan WAL bersama riwayat timeline yang diperlukan untuk seluruh jendela pemulihan. Uji bacaan off-site dan pemulihan sebelum menghapus generasi lama. [pg_basebackup](https://www.postgresql.org/docs/18/app-pgbasebackup.html) · [pg_verifybackup](https://www.postgresql.org/docs/18/app-pgverifybackup.html)

## Restore dan rekonsiliasi

1. Catat insiden, waktu mulai UTC dan siapa yang mengerjakan. Pisahkan staging dari sumber dan nonaktifkan akses keluar aplikasi, pengiriman notifikasi, gateway, penjadwal dan worker. Ambil bukti POS/struk, daftar tagihan, tiket dan laporan penyedia untuk titik waktu pembanding yang sama. Untuk drill logis, jeda penulisan pada sumber uji saat mengambil data pembanding dan backup.
2. Untuk cadangan logis, pilih file terenkripsi dan cocokkan checksum yang tercatat. Siapkan klaster dan database staging kosong dengan nama berakhiran `_staging`. Pasang identitas klaster melalui `cluster_name` pada server staging. Atur variabel koneksi ke staging secara eksplisit dan buka akses ke private key pemulihan melalui mekanisme penyimpanan kunci yang disetujui. Skrip memeriksa identitas klaster dan database lalu memulihkan dalam satu transaksi. Skema dan data dipulihkan tanpa owner atau ACL sumber. Periksa ulang izin role sebelum memasang aplikasi pada hasil restore. [pg_restore](https://www.postgresql.org/docs/18/app-pgrestore.html)

```powershell
./database/postgresql-backup.ps1 -Restore -ExpectedClusterName kopihub_logical_staging `
    -ArchivePath $archive -WorkDirectory $encryptedWorkDirectory
```

3. Untuk PITR, pulihkan dari layanan atau salin base backup terverifikasi ke data directory staging yang baru. Pastikan pengaturan koneksi hanya mengarah ke staging. Jika menggunakan PostgreSQL mandiri, nonaktifkan pengarsipan staging ke repositori produksi. Atur `restore_command` untuk mengambil WAL dari repositori dengan akses baca saja. Atur `recovery_target_time` dengan zona waktu eksplisit atau `recovery_target_name` untuk target bernama. Pilih timeline yang dimaksud, atur `recovery_target_action` sesuai prosedur, dan buat `recovery.signal`. Periksa log untuk bukti replay mencapai target. Jika menggunakan `promote`, tunggu hingga `pg_is_in_recovery()` bernilai `false` karena klaster bisa menerima koneksi read-only sebelum replay selesai. Hentikan proses bila WAL hilang atau titik target gagal dicapai.
4. Jalankan rekonsiliasi read-only dan simpan hasil di lokasi berakses terbatas.

```powershell
psql -X -qAt --no-password -f database/postgresql-reconcile.sql
```

5. Cocokkan ID, status dan nominal tagihan, kasus pembayaran serta status, revisi dan item tiket. Cocokkan dengan bukti independen kasir dan penyedia bila tersedia. Catat transaksi yang terdampak dan penyelesaiannya. Eskalasikan transaksi janggal ke manajer untuk rekonsiliasi sebelum membuka layanan. Jangan konfirmasi pembayaran atau menerbitkan tiket ulang hanya karena catatan terlihat hilang setelah restore.
6. Catat waktu selesai setelah data dapat diakses dan rekonsiliasi selesai. Hitung RTO aktual dari waktu mulai restore dan RPO dari waktu gangguan sampai titik data terakhir yang berhasil diverifikasi. Lampirkan snapshot sebelum dan sesudah, identitas cadangan, bukti titik pemulihan dan hasil per kelompok data. Minta persetujuan hasil sebelum membuka pilot.

## Bukti drill TASK-038

Drill pada 28 Desember 2026 memakai PostgreSQL 18.7 dengan migrasi dan seed KopiHub. Sumber, staging logis, dan staging PITR berjalan sebagai klaster terpisah pada satu mesin Windows. Dataset sintetis berisi lima pesanan, empat percobaan pembayaran dan empat tiket. Cadangan logis berukuran 21.269 byte, terenkripsi dengan kunci drill, dengan SHA-256 `5643CEB50F38780AE0A1478B5787B0A54F3F72F8832FB0406936C3CC0B919E12`.

| Bukti AC-069 | Sumber pembanding → staging logis | Sumber pada titik PITR → staging PITR |
| --- | --- | --- |
| Tagihan Bayar Belakangan terbuka | 2 / Rp89.000 → 2 / Rp89.000 | 2 / Rp98.000 → 2 / Rp98.000 |
| Pesanan dan percobaan `NEEDS_REVIEW` | 2 pesanan, 2 percobaan EDC/QRIS simulator, Rp101.000 → sama | 2 pesanan, 2 percobaan EDC/QRIS simulator, Rp101.000 → sama |
| Tiket KDS aktif | 3 → 3. Satu antre, satu diracik dan satu siap diantar | 3 → 3. Identitas, status, revisi dan item sama pada titik PITR |
| Selisih snapshot per record | 0 | 0 |
| Waktu restore hingga rekonsiliasi | 0,74 detik dari verifikasi target/dekripsi sampai pembandingan snapshot | 3,72 detik dari penyalinan base backup sampai replay, promosi dan pembandingan snapshot |

- **PITR.** `pg_verifybackup` lulus. Server membaca WAL `000000010000000000000002` dan `000000010000000000000003` dari arsip, berhenti di `kopihub_task038_good` pada 28 Desember 2026 15:44:51 UTC lalu beralih ke timeline 2. Tagihan uji `DRILL11` kembali ke Rp44.000 dan tiket ke revisi 2. Perubahan sesudah titik itu menaikkan tagihan ke Rp99.000 dan revisi tiket ke 3 di sumber. Keduanya tidak terbawa ke staging. Tidak ada selisih yang perlu diselesaikan dalam drill.
- **Kontrol kegagalan.** Restore ditolak pada database sumber, klaster dengan identitas salah, dan staging yang sudah berisi data. Arsip terenkripsi yang sengaja dirusak ditolak saat dekripsi. Database staging untuk uji tersebut tetap kosong dan dump sementara dibersihkan.
- **Regresi aplikasi.** `composer ci:check` lulus dengan 119 tes dan 1.615 asersi pada PostgreSQL 18.7 dengan database dan role khusus `kopihub_test`.
- **Jejak snapshot.** SHA-256 JSON sumber dan staging sama per jalur. Snapshot logis `265601A465397DD0620795DE396415288FA187F6AA3CFB5C8FEA048C7740C4FC`. Snapshot PITR `56CB596B72DCA855BB3412C6E5AE7480FB987E93343C884D99F63823B6291032`.
- **Gerbang pilot.** Drill memakai fixture sintetis sebagai pembanding. Pengukuran belum mencakup transfer off-site, penyalaan aplikasi outlet, atau rekonsiliasi dengan bukti kasir outlet dan laporan penyedia. Jadwal, retensi 30 hari, backup/WAL off-site dan RPO 15 menit masih harus dibuktikan pada infrastruktur target. Untuk pilot, ulangi restore dari artefak off-site, ukur durasinya dan cocokkan dengan bukti kasir serta penyedia sesuai kanal yang aktif. BL-034 tetap terbuka.
