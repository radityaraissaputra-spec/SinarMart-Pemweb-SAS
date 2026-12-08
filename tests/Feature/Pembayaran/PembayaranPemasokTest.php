<?php

namespace Tests\Feature\Pembayaran;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PembayaranPemasokTest extends TestCase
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

    private function buatPemasok(string $nama = 'PT Sumber Pangan'): Pemasok
    {
        return Pemasok::create([
            'nama' => $nama,
            'kontak' => '081200000000',
        ]);
    }

    private function buatBarang(): Barang
    {
        return Barang::create([
            'kode' => 'BYR-001',
            'nama' => 'Minyak Goreng',
            'kategori' => 'Sembako',
            'satuan' => 'botol',
            'harga_beli' => 15000,
            'harga_jual' => 18000,
            'stok' => 10,
            'stok_minimum' => 3,
            'aktif' => true,
        ]);
    }

    private function buatPenerimaan(
        Pemasok $pemasok,
        Pengguna $admin,
        array $override = []
    ): Penerimaan {
        return Penerimaan::create(array_merge([
            'no_faktur' => 'FKT-' . uniqid(),
            'pemasok_id' => $pemasok->id,
            'tanggal' => now()->subDays(10)->toDateString(),
            'status_verifikasi' => 'disetujui',
            'status_bayar' => 'utang',
            'jatuh_tempo' => now()->addDays(14)->toDateString(),
            'dibayar_pada' => null,
            'dibuat_oleh' => $admin->id,
            'diverifikasi_oleh' => $admin->id,
        ], $override));
    }

    private function tambahDetail(Penerimaan $penerimaan, int $jumlahFaktur): void
    {
        $penerimaan->detail()->create([
            'kode_barang' => 'BYR-001',
            'jumlah_faktur' => $jumlahFaktur,
            'jumlah_baik' => $jumlahFaktur,
            'jumlah_rusak' => 0,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/pembayaran')->assertRedirect('/login');
    }

    public function test_admin_gudang_dan_kasir_tidak_bisa_membuka_pembayaran(): void
    {
        foreach (['admin_gudang', 'kasir'] as $peran) {
            $this->actingAs($this->buatPengguna($peran))
                ->get('/pembayaran')
                ->assertForbidden();
        }
    }

    public function test_pemilik_melihat_status_bayar_dan_nilai_estimasi(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok('CV Sejahtera');
        $this->buatBarang();

        $utang = $this->buatPenerimaan($pemasok, $admin, [
            'no_faktur' => 'FKT-UTANG',
            'jatuh_tempo' => now()->subDays(2)->toDateString(),
        ]);
        $this->tambahDetail($utang, 4);

        $lunas = $this->buatPenerimaan($pemasok, $admin, [
            'no_faktur' => 'FKT-LUNAS',
            'status_bayar' => 'lunas',
            'dibayar_pada' => now()->subDay()->toDateString(),
        ]);
        $this->tambahDetail($lunas, 2);

        $this->actingAs($pemilik)
            ->get('/pembayaran')
            ->assertOk()
            ->assertSee('FKT-UTANG')
            ->assertSee('FKT-LUNAS')
            ->assertSee('CV Sejahtera')
            ->assertSee('Utang (terlambat)')
            ->assertSee('Rp 60.000')
            ->assertSee('Rp 30.000')
            ->assertViewHas('ringkasan', function (array $ringkasan) {
                return $ringkasan['utang'] === 1
                    && $ringkasan['lunas'] === 1
                    && $ringkasan['terlambat'] === 1
                    && $ringkasan['nilai_utang'] === 60000.0
                    && $ringkasan['nilai_lunas'] === 30000.0;
            });
    }

    public function test_filter_utang_dan_pencarian_pemasok(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok('UD Berkah');
        $this->buatBarang();

        $utang = $this->buatPenerimaan($pemasok, $admin, ['no_faktur' => 'FKT-CARI-UTANG']);
        $this->tambahDetail($utang, 1);

        $this->buatPenerimaan($pemasok, $admin, [
            'no_faktur' => 'FKT-CARI-LUNAS',
            'status_bayar' => 'lunas',
        ]);

        $this->actingAs($pemilik)
            ->get('/pembayaran?status=utang&q=Berkah')
            ->assertOk()
            ->assertSee('FKT-CARI-UTANG')
            ->assertDontSee('FKT-CARI-LUNAS');
    }

    public function test_pemilik_menandai_utang_lunas_dan_tercatat_jejak(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $this->buatBarang();
        $penerimaan = $this->buatPenerimaan($pemasok, $admin, ['no_faktur' => 'FKT-BAYAR']);

        $this->actingAs($pemilik)
            ->post('/pembayaran/' . $penerimaan->id . '/lunas')
            ->assertRedirect(route('pembayaran.index'))
            ->assertSessionHas('status');

        $penerimaan = $penerimaan->fresh();
        $this->assertSame('lunas', $penerimaan->status_bayar);
        $this->assertSame(now()->toDateString(), $penerimaan->dibayar_pada?->toDateString());

        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pemilik->id,
            'tabel' => 'penerimaan',
            'aksi' => 'UBAH_STATUS_BAYAR',
        ]);
    }

    public function test_faktur_lunas_tidak_bisa_ditandai_lunas_lagi(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $penerimaan = $this->buatPenerimaan($pemasok, $admin, [
            'status_bayar' => 'lunas',
            'dibayar_pada' => now()->subDays(3)->toDateString(),
        ]);

        $this->actingAs($pemilik)
            ->post('/pembayaran/' . $penerimaan->id . '/lunas')
            ->assertSessionHasErrors('pembayaran');

        $this->assertSame(
            now()->subDays(3)->toDateString(),
            $penerimaan->fresh()->dibayar_pada?->toDateString()
        );
    }

    public function test_admin_gudang_tidak_bisa_menandai_lunas(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $penerimaan = $this->buatPenerimaan($pemasok, $admin);

        $this->actingAs($admin)
            ->post('/pembayaran/' . $penerimaan->id . '/lunas')
            ->assertForbidden();

        $this->assertSame('utang', $penerimaan->fresh()->status_bayar);
    }

    public function test_filter_terlambat_hanya_menampilkan_utang_lewat_jatuh_tempo(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();

        $this->buatPenerimaan($pemasok, $admin, [
            'no_faktur' => 'FKT-LAMBAT',
            'jatuh_tempo' => now()->subDays(5)->toDateString(),
        ]);
        $this->buatPenerimaan($pemasok, $admin, [
            'no_faktur' => 'FKT-MASIH-LAMA',
            'jatuh_tempo' => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($pemilik)
            ->get('/pembayaran?status=terlambat')
            ->assertOk()
            ->assertSee('FKT-LAMBAT')
            ->assertDontSee('FKT-MASIH-LAMA');
    }
}
