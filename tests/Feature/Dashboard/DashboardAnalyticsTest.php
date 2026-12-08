<?php

namespace Tests\Feature\Dashboard;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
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
            'kode' => 'DSH-001',
            'nama' => 'Beras Premium',
            'kategori' => 'Sembako',
            'satuan' => 'karung',
            'harga_beli' => 60000,
            'harga_jual' => 75000,
            'stok' => 30,
            'stok_minimum' => 5,
            'aktif' => true,
        ], $override));
    }

    private function buatTransaksi(Pengguna $kasir, string $no, string $waktu, float $total): Transaksi
    {
        $shift = Shift::create([
            'kasir_id' => $kasir->id,
            'waktu_buka' => $waktu,
            'waktu_tutup' => null,
            'modal_awal' => 100000,
            'terkunci' => false,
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
            'status' => 'lunas',
        ]);

        $transaksi->detail()->create([
            'kode_barang' => 'DSH-001',
            'jumlah' => 2,
            'harga_satuan' => 75000,
            'harga_beli' => 60000,
        ]);

        return $transaksi;
    }

    public function test_dashboard_pemilik_menampilkan_penjualan_dan_laba_hari_ini(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $kasir = $this->buatPengguna('kasir', ['nama' => 'Kasir Dashboard']);
        $this->buatBarang();
        $this->buatBarang([
            'kode' => 'DSH-MINIM',
            'nama' => 'Sabun Mandi',
            'stok' => 1,
            'stok_minimum' => 5,
        ]);
        Pemasok::create(['nama' => 'Pemasok Dashboard']);

        $this->buatTransaksi($kasir, 'TRX-DSH-1', now()->toDateTimeString(), 150000);

        $this->actingAs($pemilik)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Penjualan Hari Ini')
            ->assertSee('Rp 150.000')
            ->assertSee('Laba Kotor Hari Ini')
            ->assertSee('Rp 30.000')
            ->assertSee('Beras Premium')
            ->assertSee('Sabun Mandi')
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['penjualan_hari_ini'] === 150000.0
                    && $ringkasan['transaksi_hari_ini'] === 1
                    && $ringkasan['laba_hari_ini'] === 30000.0
                    && $ringkasan['stok_menipis'] === 1
                    && $ringkasan['pemasok'] === 1;
            });
    }

    public function test_dashboard_admin_gudang_menampilkan_stok_dan_penerimaan(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $this->buatBarang([
            'kode' => 'DSH-HABIS',
            'nama' => 'Garam Halus',
            'stok' => 0,
            'stok_minimum' => 3,
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin Gudang')
            ->assertSee('Garam Halus')
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['total_barang'] === 1
                    && $ringkasan['stok_habis'] === 1
                    && $ringkasan['stok_menipis'] === 1;
            });
    }

    public function test_dashboard_tidak_bisa_diakses_kasir_dan_pemasok(): void
    {
        foreach (['kasir', 'pemasok'] as $peran) {
            $this->actingAs($this->buatPengguna($peran))
                ->get('/dashboard')
                ->assertForbidden();
        }
    }

    public function test_info_kasir_menampilkan_shift_aktif_dan_transaksi_sendiri(): void
    {
        $kasir = $this->buatPengguna('kasir', ['nama' => 'Kasir Info']);
        $kasirLain = $this->buatPengguna('kasir');
        $this->buatBarang();

        $this->buatTransaksi($kasir, 'TRX-INFO-1', now()->toDateTimeString(), 150000);
        $this->buatTransaksi($kasirLain, 'TRX-INFO-LAIN', now()->toDateTimeString(), 90000);

        $this->actingAs($kasir)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Shift Aktif')
            ->assertSee('TRX-INFO-1')
            ->assertDontSee('TRX-INFO-LAIN')
            ->assertSee('Rp 150.000');
    }

    public function test_kasir_tidak_bisa_membuka_dashboard_admin_atau_pemilik(): void
    {
        $this->actingAs($this->buatPengguna('kasir'))
            ->get('/dashboard')
            ->assertForbidden();
    }
}
