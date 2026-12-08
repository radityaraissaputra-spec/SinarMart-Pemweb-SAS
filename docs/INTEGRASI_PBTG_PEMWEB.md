# Integrasi PBTG (Desktop) dan Pemweb (Laravel)

Dokumen ini menjelaskan hubungan nyata antara aplikasi desktop **SinarMartPOS**
(PBTG) dan aplikasi web **SinarMart** (Pemweb). Isi dokumen ini disusun dari
pemeriksaan source code, bukan dari asumsi. Bagian yang belum tersedia
dituliskan apa adanya.

## 1. Fungsi masing-masing proyek

| Mata pelajaran | Proyek | Fungsi |
|---|---|---|
| PBO | Rancangan sistem (dokumen) | Perancangan kelas, use case, ERD, dan alur bisnis SinarMart |
| Basis Data | Struktur database + aturan bisnis | Skema MySQL, trigger, stored procedure, dan hak akses |
| PBTG | `SinarMartPOS` (Java Swing) | Aplikasi kasir desktop: login, shift, transaksi penjualan, pembayaran, struk, laporan, retur, penerimaan, pemasok |
| Pemweb | `sinar_mart_app` (Laravel 12) | Aplikasi pengelolaan & monitoring: barang, penerimaan + verifikasi, retur + persetujuan, shift, transaksi diduga duplikat, pesanan pemasok, pembayaran pemasok, laporan, dashboard analitik, portal pemasok |

Pembagian peran yang disepakati: **transaksi penjualan (POS) hanya ada di
desktop PBTG**, sedangkan **pengelolaan dan monitoring ada di web**. Web tidak
memiliki halaman kasir POS dan tidak membuat transaksi penjualan.

## 2. Alur bisnis yang sama

Kedua aplikasi mengikuti alur bisnis toko yang sama:

1. **Login** dengan peran `pemilik`, `admin_gudang`, `kasir`, dan `pemasok`.
2. **Shift kasir** dibuka, transaksi penjualan dicatat, lalu shift ditutup
   dengan perhitungan `selisih = uang_fisik − (modal_awal + penjualan tunai lunas)`.
3. **Penerimaan barang** dari pemasok diverifikasi sebelum stok bertambah
   (hanya `jumlah_baik` yang menambah stok).
4. **Retur** diajukan untuk transaksi tertentu dan disetujui pemilik; stok hanya
   bertambah bila barang layak jual.
5. **Pesanan pemasok** berstatus `diajukan → dikonfirmasi → dikirim`.
6. **Status bayar** faktur penerimaan (`tunai`, `utang`, `lunas`) dipantau.
7. **Laporan** penjualan, laba, stok, penerimaan, retur, shift, dan pemasok.
8. **Jejak perubahan** dicatat untuk aksi penting.

## 3. Perbedaan penyimpanan data

| Aspek | PBTG (desktop) | Pemweb (Laravel) |
|---|---|---|
| Penyimpanan | **File JSON lokal** melalui `Penyimpanan` dan `Json` (mis. `data/barang.json`) | **MySQL 8.4**, database `sinar_mart_laravel` |
| Koneksi database | **Tidak ada** JDBC/MySQL/HTTP | PDO/Eloquent ke MySQL |
| Sinkronisasi | Tidak ada | Tidak ada |
| Mode online/offline | Simulasi antrean kirim ulang dengan *idempotency key* (server simulasi internal, bukan MySQL) | Tidak ada |
| Sumber data awal | Data contoh (`DataAwal`) yang **diselaraskan** dengan isi `sinar_mart` | Dump `sinar_mart_laravel` |

**Penting:** meskipun data contoh PBTG diselaraskan nilainya dengan database,
PBTG **tidak membaca atau menulis ke MySQL**. Kedua aplikasi berjalan terpisah.

## 4. Perbedaan fitur

| Fitur | PBTG (desktop) | Pemweb |
|---|---|---|
| Login | Ada (akun demo, peran) | Ada (username + hash, upgrade SHA-256 → bcrypt) |
| Transaksi penjualan / POS | **Ada (hanya di sini)** | **Tidak ada** (read-only) |
| Cetak struk | Ada | Tidak ada |
| Shift buka | Ada | Tidak ada (shift dibuka dari desktop) |
| Shift tutup | Ada | Ada (memanggil `sp_tutup_shift`) |
| Klarifikasi selisih shift | Tidak | Ada (pemilik) |
| Data barang | Ada (tambah/ubah, stok) | Ada (CRUD, nonaktif, tanpa ubah stok manual) |
| Penerimaan + verifikasi | Ada (pencatatan) | Ada (pengajuan + verifikasi pemilik via SP) |
| Retur + persetujuan | Ada | Ada (pengajuan kasir + persetujuan pemilik) |
| Pesanan pemasok | Ada (pemasok) | Ada (admin buat, pemasok konfirmasi/kirim) |
| Pembayaran pemasok | Ada (pembayaran kasir) | Ada (pemantauan status + tandai lunas) |
| Transaksi diduga duplikat | Mencatat status | Menampilkan + alasan (tanpa ubah data) |
| Laporan | Ada (desktop, ekspor CSV) | Ada (8 jenis, filter tanggal/cari) |
| Dashboard analitik | Ada (ringkas) | Ada (pemilik/admin/kasir/pemasok) |
| Portal pemasok | Tidak | Ada (dibatasi data pemasok sendiri) |

## 5. Hubungan dengan database

- **Basis Data** mendefinisikan skema `sinar_mart` beserta trigger dan stored
  procedure (`sp_verifikasi_penerimaan`, `sp_tutup_shift`, dan lain-lain).
- **Pemweb** memakai database turunan `sinar_mart_laravel` yang **strukturnya
  sama** dengan skema Basis Data, sehingga stored procedure dan aturan bisnis
  dapat dipakai langsung.
- **PBTG** memakai struktur data yang **meniru** entitas skema tersebut dalam
  bentuk JSON lokal. Tidak ada pemetaan langsung (ORM/JDBC) ke MySQL.

## 6. Batasan integrasi yang benar-benar ada

1. **Tidak ada sinkronisasi langsung** antara PBTG dan MySQL/Pemweb. Tidak ada
   API, JDBC, HTTP client, webhook, atau message queue di source PBTG.
2. Data transaksi hasil PBTG **tidak otomatis muncul** di web, dan data web
   **tidak otomatis masuk** ke PBTG.
3. Kesamaan data hanya pada **nilai data contoh** yang disalin manual agar
   konsisten dengan skema Basis Data, bukan hasil sinkronisasi.
4. Antrean "kirim ulang" PBTG adalah **simulasi server internal**, bukan
   pengiriman ke Pemweb.
5. Pemweb mengasumsikan tabel `transaksi`/`shift` sudah berisi data (mis. dari
   PBTG atau impor). Bila kosong, dashboard tetap berjalan dengan nilai nol.
6. Jalur tulis MySQL untuk tutup shift/penerimaan/retur diuji dengan SQLite
   `:memory:`; prosedur MySQL tidak dijalankan pada data nyata agar database
   tidak berubah.

## 7. Rekomendasi pengembangan selanjutnya

1. Tambahkan **lapisan API** di Pemweb (mis. `POST /api/transaksi`) dengan
   autentikasi token agar PBTG dapat mengirim transaksi nyata ke MySQL.
2. Ganti simulasi antrean PBTG dengan **HTTP client** ke endpoint API tersebut,
   mempertahankan *idempotency key* yang sudah ada.
3. Sediakan mekanisme **impor/ekspor** JSON ↔ MySQL sebagai jembatan sementara
   bila API belum tersedia.
4. Tambahkan **sinkronisasi stok** dua arah dengan aturan konflik yang jelas.
5. Tambahkan bukti screenshot web dan presentasi dashboard agar dokumentasi
   visual Pemweb lengkap.

## 8. Kesimpulan

Keempat mata pelajaran konsisten: PBO merancang, Basis Data menetapkan skema dan
aturan, PBTG menjalankan transaksi kasir desktop, dan Pemweb mengelola serta
memonitor. Namun integrasi **teknis langsung** antara PBTG dan Pemweb **belum
ada**; yang ada adalah kesamaan alur bisnis dan struktur data. Dokumen ini tidak
mengklaim sinkronisasi yang belum diimplementasikan.
