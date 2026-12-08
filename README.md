# SinarMart — Aplikasi Web Manajemen Toko (Laravel)

Dokumen ini menjelaskan fitur yang **benar-benar ada** pada source code, cara
menjalankan, serta batasannya. Bagian yang belum tersedia dicantumkan secara
terbuka agar tidak menimbulkan klaim berlebihan.

## 1. Identitas proyek

| Item | Keterangan |
|---|---|
| Nama aplikasi | SinarMart (web admin) |
| Framework | Laravel 12 |
| Bahasa | PHP 8.3 |
| Basis data | MySQL 8.4, database `sinar_mart_laravel` (klon dari `sinar_mart_uji`) |
| Tampilan | Blade + CSS statis `public/css/sinar.css`, responsif |
| POS penjualan | **Tidak ada di web**; transaksi kasir dilakukan di aplikasi desktop PBTG |

## 2. Fitur yang sudah diimplementasikan

### 2.1 Autentikasi
- Login memakai **username** dan kolom `pengguna.password_hash`.
- Mendukung dua format hash:
  - **SHA-256 legacy** (64 karakter hex) diverifikasi dengan `hash_equals`.
  - **bcrypt/argon** diverifikasi dengan `Hash::check`.
- Hash SHA-256 yang berhasil login **otomatis di-upgrade ke bcrypt** (`Hash::make`).
- Akun dengan `aktif = 0` ditolak saat login dan dipaksa logout oleh middleware.
- Pesan gagal login seragam: `Username atau password salah.`
- Rate limit **5 percobaan per menit** per kombinasi username + IP.
- Session ID di-regenerate setelah login.
- Logout hanya menerima **POST + CSRF**, lalu session di-invalidate dan token CSRF dibuat ulang.
- Tidak ada fitur remember-me dan tidak ada reset password.

### 2.2 Hak akses (4 peran)
| Peran | Halaman yang boleh dibuka |
|---|---|
| `pemilik` | dashboard analitik, barang, penerimaan + verifikasi, retur + verifikasi, pesanan, transaksi duplikat, shift (semua), klarifikasi selisih shift, pembayaran, laporan |
| `admin_gudang` | dashboard stok, barang, penerimaan (pengajuan), retur (lihat), pesanan (daftar + buat), transaksi duplikat |
| `kasir` | `/kasir` (info PBTG, shift sendiri, transaksi read-only), retur (ajukan), shift sendiri + tutup shift, transaksi duplikat milik sendiri |
| `pemasok` | `/portal` (pesanan, penerimaan, status bayar milik pemasok yang tertaut) |

- Tamu diarahkan ke `/login`.
- Peran yang salah menerima **HTTP 403**.
- Portal pemasok menolak akun yang `pemasok.pengguna_id`-nya kosong.
- Semua query portal dibatasi `pemasok_id` milik akun (mencegah IDOR).
- Kasir hanya melihat shift/transaksi/duplikat miliknya; data kasir lain 404.

### 2.3 Modul Data Barang (`/barang`)
Hanya untuk `pemilik` dan `admin_gudang`; `kasir` dan `pemasok` menerima 403.

- Daftar, pencarian, filter status/stok menipis, paginasi 10 baris.
- Tambah barang dengan validasi kode unik dan harga jual ≥ harga beli.
- Edit barang; kode tidak dapat diubah dan **stok tidak dapat diubah dari form**.
- Aktif/nonaktif tanpa menghapus data. Tidak ada route `DELETE`.
- Indikator `Stok menipis` bila `stok < stok_minimum`.
- Jejak perubahan: `TAMBAH_BARANG`, `UBAH_BARANG`, `UBAH_HARGA`,
  `AKTIFKAN_BARANG`, `NONAKTIFKAN_BARANG`.

### 2.4 Modul Penerimaan Barang (`/penerimaan`)
- `admin_gudang` membuat pengajuan; `pemilik` memverifikasi setujui/tolak.
- Validasi nomor faktur unik, tanggal ≤ hari ini, status bayar, jatuh tempo,
  minimal 1 baris, barang aktif & tidak duplikat, serta
  `jumlah_baik + jumlah_rusak = jumlah_faktur`.
- **Setujui** memanggil stored procedure `sp_verifikasi_penerimaan` (menambah stok
  hanya dari `jumlah_baik`, mencatat jejak, mengisi `diverifikasi_oleh`).
- **Tolak** mengubah status tanpa mengubah stok.
- Prosedur memiliki transaksi sendiri; pemanggilannya **tidak** dibungkus
  `DB::transaction`. Pada test SQLite dipakai fallback yang meniru logika prosedur.

### 2.5 Modul Retur Barang (`/retur`)
- Kasir mengajukan retur dari transaksi shift-nya sendiri.
- Admin gudang melihat; hanya pemilik yang menyetujui/menolak.
- Validasi: maksimal 2 hari setelah transaksi, barang ada pada transaksi,
  jumlah tidak melebihi pembelian dikurangi retur disetujui, tidak ada retur
  `menunggu` ganda, alasan/tindakan/layak jual wajib.
- Pengajuan tidak mengubah stok. Persetujuan menambah stok **hanya bila
  `layak_jual = 1`**. Penolakan tidak mengubah stok.
- Jejak: `AJUKAN_RETUR`, `SETUJUI_RETUR`, `UPDATE_STOK_RETUR`, `TOLAK_RETUR`.
- Tidak ada stored procedure retur; perubahan stok memakai `DB::transaction`.

### 2.6 Modul Shift (`/shift`)
- Pemilik melihat semua shift; kasir hanya shift miliknya (404 untuk shift lain).
- Ringkasan per shift: modal awal, penjualan tunai/QRIS/transfer, total penjualan,
  uang seharusnya, uang fisik, selisih, jumlah transaksi, transaksi duplikat.
- **Tutup shift oleh kasir** memanggil `sp_tutup_shift` langsung pada MySQL.
  Prosedur memiliki `START TRANSACTION`/`COMMIT` sendiri sehingga tidak dibungkus
  transaksi aplikasi. Pada SQLite test dipakai fallback dengan rumus yang sama:
  `selisih = uang_fisik − (modal_awal + penjualan tunai lunas)`.
- Shift yang sudah ditutup tidak dapat ditutup dua kali; uang fisik negatif ditolak.
- **Catatan klarifikasi** hanya dapat diisi pemilik setelah shift ditutup.
- Jejak: `TUTUP_SHIFT`, `KLARIFIKASI_SHIFT`.

### 2.7 Transaksi Diduga Duplikat (`/transaksi/duplikat`)
- Menampilkan transaksi berstatus `diduga_duplikat` (data dari kolom
  `transaksi.status`, bukan hasil hitung ulang yang mengubah data).
- Alasan penandaan dihitung dari data nyata:
  - bila ada transaksi pembanding pada shift yang sama, total sama, rincian
    barang sama, dan waktu dalam rentang 10 menit → nomor pembanding dan selisih
    waktu ditampilkan;
  - bila tidak ada pembanding tersimpan → dijelaskan bahwa penanda berasal dari
    proses sinkronisasi PBTG.
- Halaman rincian membandingkan kedua transaksi. **Tidak ada aksi ubah/hapus**;
  koreksi penjualan tetap melalui retur.
- Pemilik/admin melihat semua; kasir hanya milik shift sendiri.

### 2.8 Pesanan Pemasok (`/pesanan`)
- Admin gudang membuat pesanan restok **satu barang per baris** dengan nomor
  otomatis `PSN-YYYYMMDD-nnnn`.
- Status: `diajukan → dikonfirmasi → dikirim` (pemasok), lalu penerimaan fisik
  dicatat terpisah oleh admin gudang. Status `diterima`/`dibatalkan` tersedia
  pada skema dan filter.
- Pemasok mengonfirmasi dan menandai dikirim **hanya untuk pesanan miliknya**
  (dicek dari relasi `pemasok.pengguna_id`, bukan input pengguna).
- Pemilik/admin dapat melihat daftar dan rincian; pembuatan hanya admin gudang.
- Jejak: `BUAT_PESANAN`, `KONFIRMASI_PESANAN`, `KIRIM_PESANAN`.

### 2.9 Pembayaran Pemasok (`/pembayaran`)
- Pemilik memantau status bayar faktur penerimaan: `tunai`, `utang`, `lunas`.
- Filter status dan pencarian nomor faktur/nama pemasok, termasuk filter
  **lewat jatuh tempo**.
- Nilai faktur dihitung dari `Σ(jumlah_faktur × barang.harga_beli)` karena
  `detail_penerimaan` tidak menyimpan harga per baris. Nilai ini **estimasi**
  dan diberi label demikian pada halaman.
- Pemilik dapat menandai faktur `utang` menjadi `lunas`; perubahan dicatat pada
  `jejak_perubahan` (`UBAH_STATUS_BAYAR`). Tidak ada tabel pembayaran terpisah.

### 2.10 Laporan (`/laporan`)
Hanya pemilik. Jenis laporan: ringkasan penjualan & laba, data barang, stok,
penerimaan, retur, transaksi, shift, dan pemasok. Dilengkapi filter tanggal
dan pencarian. Semua angka dihitung dari basis data (tidak ada angka statis).
Laba kotor dihitung dari `(harga_satuan − harga_beli) × jumlah` pada transaksi lunas.

### 2.11 Dashboard analitik
- **Pemilik** (`/dashboard`): penjualan hari ini, jumlah transaksi, laba kotor
  hari ini/bulan ini, penjualan bulan ini, stok menipis, penerimaan menunggu,
  retur menunggu, shift berjalan, transaksi duplikat, jumlah pemasok, pesanan
  diajukan, barang terlaris bulan ini, stok di bawah minimum, serta daftar
  penerimaan/retur/transaksi terbaru.
- **Admin gudang** (`/dashboard`): total/aktif/nonaktif barang, stok menipis &
  habis, penerimaan menunggu/bulan ini, pesanan diajukan/dikirim, barang yang
  perlu dipesan, penerimaan dan pesanan terbaru.
- **Kasir** (`/kasir`): ringkasan shift aktif, penjualan hari ini, transaksi
  duplikat, riwayat shift dan transaksi read-only miliknya.

### 2.12 Halaman yang tersedia
- `/login`, `POST /login`, `POST /logout`
- `/dashboard`, `/kasir`, `/portal`
- `/barang`, `/barang/tambah`, `POST /barang`, `/barang/{kode}/edit`,
  `PUT /barang/{kode}`, `PATCH /barang/{kode}/status`
- `/penerimaan`, `/penerimaan/tambah`, `POST /penerimaan`, `/penerimaan/{id}`,
  `POST /penerimaan/{id}/verifikasi`
- `/retur`, `/retur/tambah`, `POST /retur`, `/retur/{id}`,
  `POST /retur/{id}/verifikasi`
- `/pesanan`, `/pesanan/tambah`, `POST /pesanan`, `/pesanan/{id}`
- `/portal/pesanan/{id}/konfirmasi`, `/portal/pesanan/{id}/kirim`
- `/transaksi/duplikat`, `/transaksi/duplikat/{id}`
- `/shift`, `/shift/{id}`, `POST /shift/{id}/tutup`, `POST /shift/{id}/klarifikasi`
- `/pembayaran`, `POST /pembayaran/{id}/lunas`
- `/laporan`

Total **38 route** aplikasi (di luar route vendor).

### 2.13 Keamanan dasar
- CSRF aktif pada seluruh form web.
- Query memakai query builder/Eloquent (prepared statement).
- Password hash tidak pernah ditampilkan pada view (`$hidden`).
- Middleware `auth`, `aktif`, `role:*`, dan `pemasok.tertaut` terdaftar di
  `bootstrap/app.php`.
- Otorisasi modul memakai middleware peran, pengecekan kepemilikan data pada
  controller/service, dan `authorize()` pada FormRequest.

## 3. Batasan yang jujur

- Aplikasi web **bukan** pengganti aplikasi desktop PBTG untuk transaksi penjualan.
- Shift hanya dapat **ditutup** dari web; shift baru tetap dibuka dari aplikasi
  desktop PBTG.
- Transaksi diduga duplikat hanya **ditampilkan**; aplikasi tidak mengubah atau
  menghapus transaksi.
- Status pembayaran pemasok berasal dari kolom `penerimaan.status_bayar`; tidak
  ada pencatatan pembayaran parsial atau tabel pembayaran tersendiri.
- Nilai faktur penerimaan bersifat estimasi karena detail penerimaan tidak
  menyimpan harga per baris.
- **Presentasi dashboard (.pptx/.pdf) dan file Excel uji coba belum tersedia**;
  dokumen ini tidak memalsukannya. Screenshot dan video demo sudah tersedia
  di folder `03_Dokumentasi`.
- Jalur tulis MySQL untuk tutup shift/penerimaan/retur tidak diuji dengan data
  MySQL nyata agar database tidak berubah; pengujian otomatis memakai SQLite
  `:memory:` dengan skema dan logika yang sama.

## 4. Struktur folder penting

```
app/
  Exceptions/ (ReturException, VerifikasiPenerimaanException,
               ShiftException, PesananException, PembayaranException)
  Http/Controllers/
    Auth/AuthenticatedSessionController.php
    BarangController.php
    DashboardController.php
    DuplicateTransactionController.php
    Kasir/InfoController.php
    LaporanController.php
    Pemasok/PortalController.php
    PembayaranController.php
    PenerimaanController.php
    PesananPemasokController.php
    ReturController.php
    ShiftController.php
  Http/Middleware/EnsureActive.php, EnsureRole.php, EnsurePemasokLinked.php
  Http/Requests/ (Barang, Penerimaan, Retur)
  Models/ (Barang, DetailPenerimaan, DetailTransaksi, Pemasok, Penerimaan,
           Pengguna, PesananPemasok, Retur, Shift, Transaksi)
  Services/ (PasswordVerifier, PenerimaanService, ReturService,
             ShiftService, PesananService, PembayaranService)
resources/views/
  auth, barang, penerimaan, retur, pesanan, pembayaran, laporan, shift,
  transaksi, dashboard, kasir, pemasok, layouts
routes/web.php
bootstrap/app.php
config/auth.php
public/css/sinar.css
tests/ (unit + feature test)
docs/INTEGRASI_PBTG_PEMWEB.md
```

## 5. Cara menjalankan

1. Masuk ke folder source code.
2. `composer install`
3. Salin `.env.example` menjadi `.env`, lalu `php artisan key:generate`.
4. Atur koneksi database pada `.env` (MySQL, database kosong).
5. Impor `02_Database/sinar_mart_database.sql` ke database tersebut.
6. `php artisan serve`

**Penting:** jangan menjalankan `php artisan migrate` atau `db:seed`.
Skema SinarMart berasal dari dump SQL, sedangkan folder `database/migrations`
masih berisi migration bawaan Laravel (`users`, `cache`, `jobs`) yang tidak
sesuai dengan skema MySQL tersebut.

Jalankan pengujian otomatis dengan:

```
php artisan test
```

Test memakai SQLite `:memory:` dan tidak menyentuh MySQL.

## 6. Akun pengguna

Dump database berisi 3 akun pada tabel `pengguna` (peran `pemilik`,
`admin_gudang`, `kasir`). **Password tidak dicantumkan** dalam dokumentasi ini.
Akun pemasok belum ada karena kedua baris `pemasok` belum memiliki `pengguna_id`.

## 7. Hasil pengujian

Lihat `03_Dokumentasi/TABEL_PENGUJIAN.md`. Ringkasnya: **116 test otomatis lulus
(539 assertion, 0 gagal)** pada 7 Desember 2026. Cakupan baru meliputi modul
shift, transaksi duplikat, pesanan pemasok, pembayaran pemasok, laporan, dan
dashboard analitik. Bukti pendukung: 23 screenshot nyata di
`03_Dokumentasi/bukti-screenshot/` dan video demo
`03_Dokumentasi/Demo_SinarMart_Pemweb.mp4` (2:07, tanpa audio).

## 8. Integrasi dengan PBTG

Lihat `docs/INTEGRASI_PBTG_PEMWEB.md`. Ringkasnya: kedua aplikasi memakai
database yang sama, tetapi tidak ada API/komunikasi langsung. PBTG menulis
transaksi dan shift; web membaca data tersebut dan menulis penerimaan, retur,
pesanan, status bayar, serta penutupan shift.
