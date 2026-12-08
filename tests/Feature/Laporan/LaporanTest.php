<?php

namespace Tests\Feature\Laporan;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\PesananPemasok;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    private function buatPengguna(string $peran, array $override = []): Pengguna
    {
        return Pengguna::create(array_merge([
            'nama' => 'Pengguna ' . $peran,
            'username' => $peran . '-' . uniqid(),
            'password_hash' => Hash::make('rahasia123'),
            'peran' => $peran,
            'aktif' => true,
        ], $override));
    }

    private function buatBarang(array $override = []): Barang
    {
        return Barang::create(array_merge([
            'kode' => 'LAP-001',
            'nama' => 'Gula Pasir',
            'kategori' => 'Sembako',
            'satuan' => 'kg',
            'harga_beli' => 12000,
            'harga_jual' => 15000,
            'stok' => 20,
            'stok_minimum' => 5,
            'aktif' => true,
        ], $override));
    }

    private function buatTransaksi(
        Pengguna $kasir,
        string $no,
        string $waktu,
        float $total,
        string $status = 'lunas'
    ): Transaksi {
        $shift = Shift::create([
            'kasir_id' => $kasir->id,
            'waktu_buka' => $waktu,
            'waktu_tutup' => now(),
            'modal_awal' => 100000,
            'uang_fisik' => 200000,
            'selisih' => 0,
            'terkunci' => true,
        ]);

        $transaksi = Transaksi::create([
            'no_transaksi' => $no,
            'shift_id' => $shift->id,
            'waktu' => $waktu,
            'subtotal' => $total,
            'diskon' => 0,
            'total' => $total,
            'metode_bayar' => 'tunai',
            'nominal_bayar' => $total,
            'kembalian' => 0,
            'status' => $status,
        ]);

        $transaksi->detail()->create([
            'kode_barang' => 'LAP-001',
            'jumlah' => 2,
            'harga_satuan' => 15000,
            'harga_beli' => 12000,
        ]);

        return $transaksi;
    }

    public function test_tamu_dan_peran_selain_pemilik_ditolak(): void
    {
        $this->get('/laporan')->assertRedirect('/login');

        foreach (['admin_gudang', 'kasir', 'pemasok'] as $peran) {
            $this->actingAs($this->buatPengguna($peran))
                ->get('/laporan')
                ->assertForbidden();
        }
    }

    public function test_ringkasan_laporan_menghitung_penjualan_dan_laba(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $kasir = $this->buatPengguna('kasir');
        $this->buatBarang();

        $this->buatTransaksi($kasir, 'TRX-LAP-1', now()->toDateTimeString(), 30000);
        $this->buatTransaksi($kasir, 'TRX-LAP-DUP', now()->toDateTimeString(), 30000, 'diduga_duplikat');
        $this->buatTransaksi($kasir, 'TRX-LAMA', now()->subMonth()->toDateTimeString(), 50000);

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=ringkasan&dari=' . now()->toDateString() . '&sampai=' . now()->toDateString())
            ->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Rp 30.000')
            ->assertSee('Rp 6.000')
            ->assertSee('Gula Pasir')
            ->assertViewHas('data', function (array $data) {
                $ringkasan = $data[0];

                return $ringkasan['total_penjualan'] === 30000.0
                    && $ringkasan['jumlah_transaksi'] === 1
                    && $ringkasan['laba_kotor'] === 6000.0
                    && $ringkasan['transaksi_duplikat'] === 1;
            });
    }

    public function test_laporan_barang_dan_stok_memakai_data_terkini(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $this->buatBarang();
        $this->buatBarang([
            'kode' => 'LAP-HABIS',
            'nama' => 'Kecap Manis',
            'stok' => 0,
            'stok_minimum' => 2,
        ]);

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=barang')
            ->assertOk()
            ->assertSee('Gula Pasir')
            ->assertSee('Kecap Manis');

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=stok')
            ->assertOk()
            ->assertSee('Habis')
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['total'] === 2
                    && $ringkasan['habis'] === 1
                    && $ringkasan['menipis'] === 1;
            });
    }

    public function test_laporan_transaksi_memfilter_rentang_tanggal(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $kasir = $this->buatPengguna('kasir', ['nama' => 'Kasir Laporan']);
        $this->buatBarang();

        $this->buatTransaksi($kasir, 'TRX-HARI-INI', now()->toDateTimeString(), 30000);
        $this->buatTransaksi($kasir, 'TRX-BULAN-LALU', now()->subMonth()->toDateTimeString(), 40000);

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=transaksi&dari=' . now()->toDateString() . '&sampai=' . now()->toDateString())
            ->assertOk()
            ->assertSee('TRX-HARI-INI')
            ->assertDontSee('TRX-BULAN-LALU')
            ->assertSee('Kasir Laporan');
    }

    public function test_laporan_penerimaan_retur_shift_dan_pemasok(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $admin = $this->buatPengguna('admin_gudang');
        $kasir = $this->buatPengguna('kasir', ['nama' => 'Kasir Laporan']);
        $this->buatBarang();

        $pemasok = Pemasok::create([
            'nama' => 'Pemasok Laporan',
            'kontak' => '0812',
        ]);

        $penerimaan = Penerimaan::create([
            'no_faktur' => 'FKT-LAP-1',
            'pemasok_id' => $pemasok->id,
            'tanggal' => now()->toDateString(),
            'status_verifikasi' => 'menunggu',
            'status_bayar' => 'utang',
            'dibuat_oleh' => $admin->id,
        ]);
        $penerimaan->detail()->create([
            'kode_barang' => 'LAP-001',
            'jumlah_faktur' => 10,
            'jumlah_baik' => 10,
            'jumlah_rusak' => 0,
        ]);

        $transaksi = $this->buatTransaksi($kasir, 'TRX-LAP-RETUR', now()->toDateTimeString(), 30000);

        Retur::create([
            'no_retur' => 'RTR-LAP-1',
            'transaksi_id' => $transaksi->id,
            'kode_barang' => 'LAP-001',
            'jumlah' => 1,
            'waktu_pengajuan' => now(),
            'alasan' => 'Rusak',
            'tindakan' => 'tukar',
            'layak_jual' => false,
            'status' => 'menunggu',
        ]);

        PesananPemasok::create([
            'no_pesanan' => 'PSN-LAP-1',
            'pemasok_id' => $pemasok->id,
            'kode_barang' => 'LAP-001',
            'jumlah' => 5,
            'status' => 'diajukan',
            'tanggal_pesan' => now(),
            'dibuat_oleh' => $admin->id,
        ]);

        $rentang = 'dari=' . now()->toDateString() . '&sampai=' . now()->toDateString();

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=penerimaan&' . $rentang)
            ->assertOk()
            ->assertSee('FKT-LAP-1')
            ->assertSee('Pemasok Laporan');

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=retur&' . $rentang)
            ->assertOk()
            ->assertSee('RTR-LAP-1')
            ->assertSee('Menunggu');

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=shift&' . $rentang)
            ->assertOk()
            ->assertSee('Kasir Laporan');

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=pemasok')
            ->assertOk()
            ->assertSee('Pemasok Laporan')
            ->assertSee('Belum tertaut');
    }

    public function test_jenis_laporan_tidak_dikenal_dikembalikan_ke_ringkasan(): void
    {
        $pemilik = $this->buatPengguna('pemilik');

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=tidak-ada')
            ->assertOk()
            ->assertSee('Ringkasan Laporan')
            ->assertViewHas('jenis', 'ringkasan');
    }

    public function test_pencarian_laporan_barang(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $this->buatBarang();
        $this->buatBarang([
            'kode' => 'LAP-LAIN',
            'nama' => 'Teh Celup',
        ]);

        $this->actingAs($pemilik)
            ->get('/laporan?jenis=barang&q=Teh')
            ->assertOk()
            ->assertSee('Teh Celup')
            ->assertDontSee('Gula Pasir');
    }
}
