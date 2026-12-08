<?php

namespace Tests\Feature\Pesanan;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\PesananPemasok;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PesananPemasokTest extends TestCase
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

    private function buatBarang(string $kode = 'PSN-001', bool $aktif = true): Barang
    {
        return Barang::create([
            'kode' => $kode,
            'nama' => 'Barang ' . $kode,
            'kategori' => 'Sembako',
            'satuan' => 'pcs',
            'harga_beli' => 5000,
            'harga_jual' => 7000,
            'stok' => 3,
            'stok_minimum' => 10,
            'aktif' => $aktif,
        ]);
    }

    private function buatPemasok(?Pengguna $pengguna = null, string $nama = 'PT Sumber Rejeki'): Pemasok
    {
        return Pemasok::create([
            'nama' => $nama,
            'kontak' => '08123456789',
            'pengguna_id' => $pengguna?->id,
        ]);
    }

    private function buatPesanan(Pemasok $pemasok, Pengguna $admin, array $override = []): PesananPemasok
    {
        return PesananPemasok::create(array_merge([
            'no_pesanan' => 'PSN-TEST-' . uniqid(),
            'pemasok_id' => $pemasok->id,
            'kode_barang' => 'PSN-001',
            'jumlah' => 20,
            'status' => 'diajukan',
            'tanggal_pesan' => now()->subHour(),
            'dibuat_oleh' => $admin->id,
        ], $override));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/pesanan')->assertRedirect('/login');
        $this->get('/pesanan/tambah')->assertRedirect('/login');
    }

    public function test_admin_gudang_membuat_pesanan_dengan_nomor_otomatis(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $this->buatBarang();

        $response = $this->actingAs($admin)->post('/pesanan', [
            'pemasok_id' => $pemasok->id,
            'kode_barang' => 'PSN-001',
            'jumlah' => 25,
            'catatan' => 'Stok menipis',
        ]);

        $pesanan = PesananPemasok::first();

        $this->assertNotNull($pesanan);
        $response->assertRedirect(route('pesanan.show', $pesanan));
        $this->assertSame('diajukan', $pesanan->status);
        $this->assertSame(25, (int) $pesanan->jumlah);
        $this->assertSame($admin->id, (int) $pesanan->dibuat_oleh);
        $this->assertMatchesRegularExpression('/^PSN-\d{8}-\d{4}$/', $pesanan->no_pesanan);
        $this->assertSame('Stok menipis', $pesanan->catatan);

        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $admin->id,
            'tabel' => 'pesanan_pemasok',
            'aksi' => 'BUAT_PESANAN',
        ]);
    }

    public function test_pemilik_dan_kasir_tidak_bisa_membuat_pesanan(): void
    {
        $pemasok = $this->buatPemasok();
        $this->buatBarang();

        foreach (['pemilik', 'kasir'] as $peran) {
            $pengguna = $this->buatPengguna($peran);

            $this->actingAs($pengguna)
                ->get('/pesanan/tambah')
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->post('/pesanan', [
                    'pemasok_id' => $pemasok->id,
                    'kode_barang' => 'PSN-001',
                    'jumlah' => 5,
                ])
                ->assertForbidden();
        }

        $this->assertSame(0, PesananPemasok::count());
    }

    public function test_barang_nonaktif_tidak_dapat_dipesan(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $this->buatBarang('PSN-NONAKTIF', false);

        $this->actingAs($admin)
            ->post('/pesanan', [
                'pemasok_id' => $pemasok->id,
                'kode_barang' => 'PSN-NONAKTIF',
                'jumlah' => 5,
            ])
            ->assertSessionHasErrors('pesanan');

        $this->assertSame(0, PesananPemasok::count());
    }

    public function test_pemilik_melihat_daftar_dan_rincian_pesanan(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok(null, 'CV Makmur');
        $this->buatBarang();
        $pesanan = $this->buatPesanan($pemasok, $admin);

        $this->actingAs($pemilik)
            ->get('/pesanan')
            ->assertOk()
            ->assertSee($pesanan->no_pesanan)
            ->assertSee('CV Makmur')
            ->assertSee('Diajukan');

        $this->actingAs($pemilik)
            ->get('/pesanan/' . $pesanan->id)
            ->assertOk()
            ->assertSee($pesanan->no_pesanan)
            ->assertSee('Barang PSN-001');
    }

    public function test_pemasok_mengonfirmasi_dan_menandai_dikirim(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasokUser = $this->buatPengguna('pemasok', ['nama' => 'Akun Pemasok']);
        $pemasok = $this->buatPemasok($pemasokUser);
        $this->buatBarang();
        $pesanan = $this->buatPesanan($pemasok, $admin);

        $this->actingAs($pemasokUser)
            ->post('/portal/pesanan/' . $pesanan->id . '/konfirmasi')
            ->assertRedirect();

        $pesanan = $pesanan->fresh();
        $this->assertSame('dikonfirmasi', $pesanan->status);
        $this->assertNotNull($pesanan->tanggal_konfirmasi);
        $this->assertSame($pemasokUser->id, (int) $pesanan->dikonfirmasi_oleh);

        $this->actingAs($pemasokUser)
            ->post('/portal/pesanan/' . $pesanan->id . '/kirim')
            ->assertRedirect();

        $this->assertSame('dikirim', $pesanan->fresh()->status);
        $this->assertDatabaseHas('jejak_perubahan', [
            'tabel' => 'pesanan_pemasok',
            'aksi' => 'KIRIM_PESANAN',
        ]);
    }

    public function test_pesanan_belum_dikonfirmasi_tidak_bisa_ditandai_dikirim(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasokUser = $this->buatPengguna('pemasok');
        $pemasok = $this->buatPemasok($pemasokUser);
        $this->buatBarang();
        $pesanan = $this->buatPesanan($pemasok, $admin);

        $this->actingAs($pemasokUser)
            ->post('/portal/pesanan/' . $pesanan->id . '/kirim')
            ->assertSessionHasErrors('pesanan');

        $this->assertSame('diajukan', $pesanan->fresh()->status);
    }

    public function test_pemasok_lain_tidak_bisa_mengonfirmasi_pesanan_milik_pemasok_tertaut_lain(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasokAUser = $this->buatPengguna('pemasok');
        $pemasokBUser = $this->buatPengguna('pemasok');
        $pemasokA = $this->buatPemasok($pemasokAUser, 'Pemasok A');
        $this->buatPemasok($pemasokBUser, 'Pemasok B');
        $this->buatBarang();

        $pesanan = $this->buatPesanan($pemasokA, $admin);

        $this->actingAs($pemasokBUser)
            ->post('/portal/pesanan/' . $pesanan->id . '/konfirmasi')
            ->assertSessionHasErrors('pesanan');

        $this->assertSame('diajukan', $pesanan->fresh()->status);
    }

    public function test_portal_pemasok_hanya_menampilkan_pesanan_miliknya(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasokAUser = $this->buatPengguna('pemasok');
        $pemasokBUser = $this->buatPengguna('pemasok');
        $pemasokA = $this->buatPemasok($pemasokAUser, 'Pemasok Alfa');
        $pemasokB = $this->buatPemasok($pemasokBUser, 'Pemasok Beta');
        $this->buatBarang();

        $this->buatPesanan($pemasokA, $admin, ['no_pesanan' => 'PSN-ALFA-0001']);
        $this->buatPesanan($pemasokB, $admin, ['no_pesanan' => 'PSN-BETA-0001']);

        $this->actingAs($pemasokAUser)
            ->get('/portal')
            ->assertOk()
            ->assertSee('PSN-ALFA-0001')
            ->assertDontSee('PSN-BETA-0001')
            ->assertSee('Konfirmasi');
    }

    public function test_pemasok_tanpa_tautan_data_ditolak_middleware(): void
    {
        $pemasokUser = $this->buatPengguna('pemasok');

        $this->actingAs($pemasokUser)->get('/portal')->assertForbidden();
    }
}
