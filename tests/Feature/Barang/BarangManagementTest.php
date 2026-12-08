<?php

namespace Tests\Feature\Barang;

use App\Models\Barang;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BarangManagementTest extends TestCase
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
            'kode' => 'B' . random_int(100, 999),
            'nama' => 'Barang Uji',
            'kategori' => 'Sembako',
            'satuan' => 'Pcs',
            'harga_beli' => 1000,
            'harga_jual' => 1500,
            'stok' => 20,
            'stok_minimum' => 5,
            'aktif' => true,
        ], $override));
    }

    private function dataValid(array $override = []): array
    {
        return array_merge([
            'kode' => 'B900',
            'nama' => 'Kopi Bubuk',
            'kategori' => 'Minuman',
            'satuan' => 'Sachet',
            'harga_beli' => 2500,
            'harga_jual' => 3000,
            'stok' => 40,
            'stok_minimum' => 10,
        ], $override);
    }

    public function test_tamu_tidak_bisa_mengakses_modul_barang(): void
    {
        $this->get('/barang')->assertRedirect('/login');
        $this->get('/barang/tambah')->assertRedirect('/login');
        $this->post('/barang', $this->dataValid())->assertRedirect('/login');
    }

    public function test_kasir_dan_pemasok_ditolak_403(): void
    {
        foreach (['kasir', 'pemasok'] as $peran) {
            $pengguna = $this->buatPengguna($peran);

            $this->actingAs($pengguna)->get('/barang')->assertForbidden();
            $this->actingAs($pengguna)->get('/barang/tambah')->assertForbidden();
            $this->actingAs($pengguna)->post('/barang', $this->dataValid())->assertForbidden();
        }
    }

    public function test_pemilik_dan_admin_gudang_bisa_melihat_daftar_barang(): void
    {
        $this->buatBarang(['kode' => 'B101', 'nama' => 'Beras Uji']);

        foreach (['pemilik', 'admin_gudang'] as $peran) {
            $this->actingAs($this->buatPengguna($peran))
                ->get('/barang')
                ->assertOk()
                ->assertSee('Data Barang')
                ->assertSee('Beras Uji')
                ->assertSee('B101');
        }
    }

    public function test_daftar_menampilkan_stok_dan_indikator_minimum(): void
    {
        $this->buatBarang([
            'kode' => 'B102',
            'nama' => 'Gula Uji',
            'stok' => 2,
            'stok_minimum' => 10,
        ]);

        $this->actingAs($this->buatPengguna('pemilik'))
            ->get('/barang')
            ->assertOk()
            ->assertSee('Stok menipis')
            ->assertSee('min. 10');
    }

    public function test_pencarian_berdasarkan_kode_nama_kategori_dan_satuan(): void
    {
        $this->buatBarang(['kode' => 'B201', 'nama' => 'Kecap Manis', 'kategori' => 'Bumbu', 'satuan' => 'Botol']);
        $this->buatBarang(['kode' => 'B202', 'nama' => 'Sabun Mandi', 'kategori' => 'Kebersihan', 'satuan' => 'Batang']);

        $pemilik = $this->buatPengguna('pemilik');

        $this->actingAs($pemilik)
            ->get('/barang?q=Kecap')
            ->assertOk()
            ->assertSee('Kecap Manis')
            ->assertDontSee('Sabun Mandi');

        $this->actingAs($pemilik)
            ->get('/barang?q=B202')
            ->assertOk()
            ->assertSee('Sabun Mandi')
            ->assertDontSee('Kecap Manis');
    }

    public function test_filter_stok_menipis_hanya_menampilkan_barang_di_bawah_minimum(): void
    {
        $this->buatBarang(['kode' => 'B301', 'nama' => 'Barang Menipis', 'stok' => 1, 'stok_minimum' => 5]);
        $this->buatBarang(['kode' => 'B302', 'nama' => 'Barang Aman', 'stok' => 50, 'stok_minimum' => 5]);

        $this->actingAs($this->buatPengguna('pemilik'))
            ->get('/barang?status=menipis')
            ->assertOk()
            ->assertSee('Barang Menipis')
            ->assertDontSee('Barang Aman');
    }

    public function test_tambah_barang_berhasil_dan_mencatat_jejak(): void
    {
        $pengguna = $this->buatPengguna('admin_gudang');

        $this->actingAs($pengguna)
            ->post('/barang', $this->dataValid())
            ->assertRedirect('/barang')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('barang', [
            'kode' => 'B900',
            'nama' => 'Kopi Bubuk',
            'aktif' => 1,
        ]);

        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pengguna->id,
            'tabel' => 'barang',
            'aksi' => 'TAMBAH_BARANG',
        ]);
    }

    public function test_tambah_barang_menolak_harga_jual_di_bawah_harga_beli(): void
    {
        $this->actingAs($this->buatPengguna('pemilik'))
            ->from('/barang/tambah')
            ->post('/barang', $this->dataValid(['harga_beli' => 5000, 'harga_jual' => 4000]))
            ->assertRedirect('/barang/tambah')
            ->assertSessionHasErrors('harga_jual');

        $this->assertDatabaseMissing('barang', ['kode' => 'B900']);
    }

    public function test_tambah_barang_menolak_kode_ganda_dan_kode_tidak_valid(): void
    {
        $this->buatBarang(['kode' => 'B901']);

        $pemilik = $this->buatPengguna('pemilik');

        $this->actingAs($pemilik)
            ->from('/barang/tambah')
            ->post('/barang', $this->dataValid(['kode' => 'B901']))
            ->assertSessionHasErrors('kode');

        $this->actingAs($pemilik)
            ->from('/barang/tambah')
            ->post('/barang', $this->dataValid(['kode' => 'kode salah!']))
            ->assertSessionHasErrors('kode');
    }

    public function test_edit_barang_memperbarui_data_dan_mencatat_jejak(): void
    {
        $barang = $this->buatBarang(['kode' => 'B401', 'nama' => 'Nama Lama', 'harga_beli' => 1000, 'harga_jual' => 1500]);
        $pengguna = $this->buatPengguna('pemilik');

        $this->actingAs($pengguna)
            ->get('/barang/B401/edit')
            ->assertOk()
            ->assertSee('Nama Lama');

        $this->actingAs($pengguna)
            ->put('/barang/B401', [
                'nama' => 'Nama Baru',
                'kategori' => 'Sembako',
                'satuan' => 'Pcs',
                'harga_beli' => 1200,
                'harga_jual' => 1800,
                'stok_minimum' => 8,
            ])
            ->assertRedirect('/barang');

        $this->assertDatabaseHas('barang', [
            'kode' => 'B401',
            'nama' => 'Nama Baru',
            'harga_jual' => 1800,
            'stok_minimum' => 8,
        ]);

        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pengguna->id,
            'tabel' => 'barang',
            'aksi' => 'UBAH_HARGA',
        ]);

        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pengguna->id,
            'tabel' => 'barang',
            'aksi' => 'UBAH_BARANG',
        ]);
    }

    public function test_edit_barang_tidak_mengubah_stok(): void
    {
        $this->buatBarang(['kode' => 'B402', 'stok' => 33]);

        $this->actingAs($this->buatPengguna('pemilik'))
            ->put('/barang/B402', [
                'nama' => 'Barang Stok Tetap',
                'kategori' => 'Sembako',
                'satuan' => 'Pcs',
                'harga_beli' => 1000,
                'harga_jual' => 1500,
                'stok_minimum' => 5,
                'stok' => 999,
            ])
            ->assertRedirect('/barang');

        $this->assertSame(33, (int) Barang::find('B402')->stok);
    }

    public function test_menonaktifkan_dan_mengaktifkan_barang_tanpa_menghapus_data(): void
    {
        $barang = $this->buatBarang(['kode' => 'B501', 'aktif' => true]);
        $pengguna = $this->buatPengguna('admin_gudang');

        $this->actingAs($pengguna)
            ->patch('/barang/B501/status', ['aktif' => 0])
            ->assertRedirect();

        $this->assertDatabaseHas('barang', ['kode' => 'B501', 'aktif' => 0]);
        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pengguna->id,
            'aksi' => 'NONAKTIFKAN_BARANG',
        ]);

        $this->actingAs($pengguna)
            ->patch('/barang/B501/status', ['aktif' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('barang', ['kode' => 'B501', 'aktif' => 1]);
        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pengguna->id,
            'aksi' => 'AKTIFKAN_BARANG',
        ]);

        $this->assertSame(1, DB::table('barang')->where('kode', 'B501')->count());
    }

    public function test_filter_status_aktif_dan_nonaktif(): void
    {
        $this->buatBarang(['kode' => 'B601', 'nama' => 'Produk Alpha', 'aktif' => true]);
        $this->buatBarang(['kode' => 'B602', 'nama' => 'Produk Beta', 'aktif' => false]);

        $pemilik = $this->buatPengguna('pemilik');

        $this->actingAs($pemilik)
            ->get('/barang?status=aktif')
            ->assertOk()
            ->assertSee('Produk Alpha')
            ->assertDontSee('Produk Beta');

        $this->actingAs($pemilik)
            ->get('/barang?status=nonaktif')
            ->assertOk()
            ->assertSee('Produk Beta')
            ->assertDontSee('Produk Alpha');
    }

    public function test_tidak_ada_route_untuk_menghapus_barang(): void
    {
        $this->buatBarang(['kode' => 'B701']);

        $this->actingAs($this->buatPengguna('pemilik'))
            ->delete('/barang/B701')
            ->assertStatus(405);
    }
}
