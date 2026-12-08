# PROGRESS — Finalisasi SAS SinarMart (Pemweb)

Terakhir diperbarui: 7 Desember 2026

Dokumen ini mencatat progres kerja pada proyek Pemweb `sinar_mart_app` dan
persiapan pengumpulan. Tidak ada klaim fitur tanpa bukti pengujian.

## Ringkasan status

| Tahap | Status |
|---|---|
| Autentikasi & hak akses (4 peran) | SELESAI |
| Data Barang (CRUD, nonaktif, jejak) | SELESAI |
| Penerimaan + verifikasi pemilik | SELESAI |
| Retur + persetujuan pemilik | SELESAI |
| Shift (lihat, tutup via SP, klarifikasi) | SELESAI |
| Transaksi diduga duplikat | SELESAI |
| Pesanan pemasok | SELESAI |
| Pembayaran pemasok | SELESAI |
| Laporan (8 jenis) | SELESAI |
| Dashboard analitik (pemilik/admin/kasir) | SELESAI |
| Portal pemasok (scoped + konfirmasi/kirim) | SELESAI |
| Dokumentasi integrasi PBTG–Pemweb | SELESAI (`docs/INTEGRASI_PBTG_PEMWEB.md`) |
| Screenshot web manual | SELESAI (23 screenshot nyata) |
| Video demo aplikasi | SELESAI (2:07, mp4, tanpa audio) |
| Presentasi dashboard PPTX/PDF | BELUM ADA |
| File Excel uji coba dari guru | BELUM ADA |

## Hasil pengujian terakhir

- `php artisan test`: **116 passed, 539 assertions, 0 failed**
- `php artisan route:list`: 38 route aplikasi
- `php artisan view:cache`: berhasil
- `php -l` seluruh file baru/ubah: tidak ada error sintaks
- Pemeriksaan MySQL read-only: tabel `shift`, `pesanan_pemasok`, `penerimaan`
  ada; jumlah baris tidak berubah (`shift=2`, `transaksi=4`,
  `pesanan_pemasok=0`, `penerimaan=1`, `barang=5`, `retur=0`,
  `stok B001=45`)

## File yang ditambahkan/diubah (modul baru)

- `app/Models/PesananPemasok.php`, `app/Models/Pemasok.php` (relasi pengguna)
- `app/Exceptions/ShiftException.php`, `PesananException.php`, `PembayaranException.php`
- `app/Services/ShiftService.php`, `PesananService.php`, `PembayaranService.php`
- `app/Http/Controllers/ShiftController.php`
- `app/Http/Controllers/DuplicateTransactionController.php`
- `app/Http/Controllers/PesananPemasokController.php`
- `app/Http/Controllers/PembayaranController.php`
- `app/Http/Controllers/LaporanController.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/Kasir/InfoController.php`
- `app/Http/Controllers/Pemasok/PortalController.php`
- `resources/views/` (shift, transaksi/duplikat, pesanan, pembayaran, laporan, dashboard, kasir)
- `routes/web.php`
- `tests/TestCase.php` (skema SQLite untuk tabel baru)
- `tests/Feature/Shift/ShiftManagementTest.php`
- `tests/Feature/Transaksi/DuplicateTransactionTest.php`
- `tests/Feature/Pesanan/PesananPemasokTest.php`
- `tests/Feature/Pembayaran/PembayaranPemasokTest.php`
- `tests/Feature/Laporan/LaporanTest.php`
- `tests/Feature/Dashboard/DashboardAnalyticsTest.php`
- `README.md` (diperbarui)
- `docs/INTEGRASI_PBTG_PEMWEB.md` (baru)

## Catatan teknis penting

- Shift ditutup dengan memanggil `sp_tutup_shift` **langsung** (prosedur punya
  transaksi internal), tidak dibungkus `DB::transaction`.
- Fallback SQLite meniru rumus selisih untuk pengujian.
- Nilai faktur pembayaran pemasok **estimasi** dari `barang.harga_beli`.
- Transaksi duplikat hanya ditampilkan, tidak diubah/dihapus.
- Tidak ada migration/seeder; skema dari dump SQL.

## Langkah berikutnya (aman, belum dikerjakan)

1. Sinkronkan source & dokumentasi ke `SAS Pemweb/01_Source_Code` dan
   `03_Dokumentasi`.
2. Perbarui `SAS Pemweb/DAFTAR_KELENGKAPAN.txt` dan `LAPORAN_AKHIR.md`.
3. Siapkan folder PBTG dari paket `dist`.
4. Presentasi PPTX/PDF dashboard dan Excel uji coba tetap **BELUM ADA**
   dan tidak dipalsukan; perlu dibuat/disediakan pemilik proyek.
5. ZIP/pengiriman final menunggu persetujuan pengguna.

## Video demo (7 Desember 2026)

- Direkam langsung dari aplikasi yang berjalan memakai Chrome + Playwright
  (headless) di `http://127.0.0.1:8000`.
- Hasil: `03_Dokumentasi/Demo_SinarMart_Pemweb.mp4` (2:07, 1440x900).
- 23 screenshot bersih: `03_Dokumentasi/bukti-screenshot/`.
- Panduan/narasi: `03_Dokumentasi/PANDUAN_VIDEO_DEMO.md`.
- Login tidak dieksekusi POST (agar hash password tidak berubah); sesi auth
  dibuat langsung, seluruh halaman setelahnya adalah halaman asli.
- Hanya halaman GET/read-only; tidak ada tombol simpan/verifikasi diklik.
- Video belum bersuara; narasi perlu ditambahkan sendiri.
