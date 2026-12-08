<?php

namespace Tests\Feature\Penerimaan;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Services\PenerimaanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenerimaanManagementTest extends TestCase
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

    private function buatPemasok(array $override = []): Pemasok
    {
        return Pemasok::create(array_merge([
            'nama' => 'PT Pemasok Uji',
            'kontak' => '081200000000',
            'pengguna_id' => null,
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

    private function dataValid(int $pemasokId, string $kodeBarang, array $override = []): array
    {
        return array_merge([
            'no_faktur' => 'FAK-' . strtoupper(uniqid()),
            'pemasok_id' => $pemasokId,
            'tanggal' => now()->toDateString(),
            'status_bayar' => 'tunai',
            'jatuh_tempo' => null,
            'details' => [[
                'kode_barang' => $kodeBarang,
                'jumlah_faktur' => 10,
                'jumlah_baik' => 8,
                'jumlah_rusak' => 2,
                'catatan' => '2 barang rusak',
            ]],
        ], $override);
    }

    private function buatPengajuan(Pengguna $admin, Pemasok $pemasok, Barang $barang, array $override = []): Penerimaan
    {
        return app(PenerimaanService::class)->buatPengajuan(
            $this->dataValid($pemasok->id, $barang->kode, $override),
            $admin
        );
    }

    public function test_tamu_tidak_bisa_mengakses_penerimaan(): void
    {
        $this->get('/penerimaan')->assertRedirect('/login');
        $this->get('/penerimaan/tambah')->assertRedirect('/login');
        $this->post('/penerimaan', [])->assertRedirect('/login');
        $this->post('/penerimaan/1/verifikasi', ['keputusan' => 'setuju'])->assertRedirect('/login');
    }

    public function test_kasir_dan_pemasok_ditolak_403_pada_modul_penerimaan(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $barang = $this->buatBarang(['kode' => 'B791']);
        $penerimaan = $this->buatPengajuan($admin, $pemasok, $barang);

        foreach (['kasir', 'pemasok'] as $peran) {
            $pengguna = $this->buatPengguna($peran);

            $this->actingAs($pengguna)->get('/penerimaan')->assertForbidden();
            $this->actingAs($pengguna)->get('/penerimaan/tambah')->assertForbidden();
            $this->actingAs($pengguna)->post('/penerimaan', [])->assertForbidden();
            $this->actingAs($pengguna)
                ->post('/penerimaan/' . $penerimaan->id . '/verifikasi', ['keputusan' => 'setuju'])
                ->assertForbidden();
        }
    }

    public function test_pemilik_bisa_melihat_tetapi_tidak_bisa_membuat_pengajuan(): void
    {
        $pemilik = $this->buatPengguna('pemilik');

        $this->actingAs($pemilik)->get('/penerimaan')->assertOk();
        $this->actingAs($pemilik)->get('/penerimaan/tambah')->assertForbidden();
        $this->actingAs($pemilik)->post('/penerimaan', [])->assertForbidden();
    }

    public function test_admin_gudang_membuat_pengajuan_menunggu_verifikasi_tanpa_mengubah_stok(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $barang = $this->buatBarang(['kode' => 'B801', 'stok' => 20]);

        $data = $this->dataValid($pemasok->id, 'B801', ['no_faktur' => 'FAK-BARU-001']);

        $this->actingAs($admin)
            ->get('/penerimaan/tambah')
            ->assertOk()
            ->assertSee('Pengajuan Penerimaan')
            ->assertSee('Rincian Barang');

        $response = $this->actingAs($admin)->post('/penerimaan', $data);

        $penerimaan = Penerimaan::where('no_faktur', 'FAK-BARU-001')->firstOrFail();

        $response->assertRedirect(route('penerimaan.show', $penerimaan));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('penerimaan', [
            'id' => $penerimaan->id,
            'status_verifikasi' => 'menunggu',
            'dibuat_oleh' => $admin->id,
            'diverifikasi_oleh' => null,
        ]);

        $this->assertDatabaseHas('detail_penerimaan', [
            'penerimaan_id' => $penerimaan->id,
            'kode_barang' => 'B801',
            'jumlah_faktur' => 10,
            'jumlah_baik' => 8,
            'jumlah_rusak' => 2,
        ]);

        $this->assertSame(20, (int) $barang->fresh()->stok);
        $this->assertDatabaseMissing('jejak_perubahan', ['aksi' => 'UPDATE_STOK_PENERIMAAN']);
    }

    public function test_validasi_jumlah_baik_rusak_harus_sama_dengan_faktur(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $this->buatBarang(['kode' => 'B811']);

        $data = $this->dataValid($pemasok->id, 'B811', [
            'no_faktur' => 'FAK-SALAH-001',
            'details' => [[
                'kode_barang' => 'B811',
                'jumlah_faktur' => 10,
                'jumlah_baik' => 5,
                'jumlah_rusak' => 2,
            ]],
        ]);

        $this->actingAs($admin)
            ->from('/penerimaan/tambah')
            ->post('/penerimaan', $data)
            ->assertRedirect('/penerimaan/tambah')
            ->assertSessionHasErrors('details.0.jumlah_baik');

        // Pastikan form tetap dapat dirender dengan old input dan pesan error.
        $this->actingAs($admin)
            ->get('/penerimaan/tambah')
            ->assertOk()
            ->assertSee('Periksa rincian barang');

        $this->assertDatabaseMissing('penerimaan', ['no_faktur' => 'FAK-SALAH-001']);
    }

    public function test_validasi_barang_ganda_dalam_satu_pengajuan_ditolak(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $this->buatBarang(['kode' => 'B812']);

        $data = $this->dataValid($pemasok->id, 'B812', [
            'no_faktur' => 'FAK-GANDA-001',
            'details' => [
                ['kode_barang' => 'B812', 'jumlah_faktur' => 2, 'jumlah_baik' => 2, 'jumlah_rusak' => 0],
                ['kode_barang' => 'B812', 'jumlah_faktur' => 3, 'jumlah_baik' => 3, 'jumlah_rusak' => 0],
            ],
        ]);

        $this->actingAs($admin)
            ->from('/penerimaan/tambah')
            ->post('/penerimaan', $data)
            ->assertSessionHasErrors('details.1.kode_barang');

        $this->assertDatabaseMissing('penerimaan', ['no_faktur' => 'FAK-GANDA-001']);
    }

    public function test_utang_wajib_jatuh_tempo_dan_nomor_faktur_harus_unik(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $this->buatBarang(['kode' => 'B813']);

        $tanpaJatuhTempo = $this->dataValid($pemasok->id, 'B813', [
            'no_faktur' => 'FAK-UTANG-001',
            'status_bayar' => 'utang',
        ]);

        $this->actingAs($admin)
            ->from('/penerimaan/tambah')
            ->post('/penerimaan', $tanpaJatuhTempo)
            ->assertSessionHasErrors('jatuh_tempo');

        $this->assertDatabaseMissing('penerimaan', ['no_faktur' => 'FAK-UTANG-001']);

        $this->buatPengajuan($admin, $pemasok, Barang::find('B813'), [
            'no_faktur' => 'FAK-UTANG-002',
            'status_bayar' => 'tunai',
        ]);

        $duplikat = $this->dataValid($pemasok->id, 'B813', ['no_faktur' => 'FAK-UTANG-002']);

        $this->actingAs($admin)
            ->from('/penerimaan/tambah')
            ->post('/penerimaan', $duplikat)
            ->assertSessionHasErrors('no_faktur');
    }

    public function test_barang_nonaktif_tidak_boleh_diajukan(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $this->buatBarang(['kode' => 'B814', 'aktif' => false]);

        $data = $this->dataValid($pemasok->id, 'B814', ['no_faktur' => 'FAK-NONAKTIF-001']);

        $this->actingAs($admin)
            ->from('/penerimaan/tambah')
            ->post('/penerimaan', $data)
            ->assertSessionHasErrors('details.0.kode_barang');
    }

    public function test_pemilik_menyetujui_menambah_stok_hanya_dari_jumlah_baik(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemilik = $this->buatPengguna('pemilik');
        $pemasok = $this->buatPemasok();
        $barang = $this->buatBarang(['kode' => 'B821', 'stok' => 20]);
        $penerimaan = $this->buatPengajuan($admin, $pemasok, $barang);

        $response = $this->actingAs($pemilik)
            ->post(route('penerimaan.verifikasi', $penerimaan), ['keputusan' => 'setuju']);

        $response->assertRedirect(route('penerimaan.show', $penerimaan));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('penerimaan', [
            'id' => $penerimaan->id,
            'status_verifikasi' => 'disetujui',
            'diverifikasi_oleh' => $pemilik->id,
        ]);

        // 8 barang baik bertambah; 2 barang rusak tidak menambah stok.
        $this->assertSame(28, (int) $barang->fresh()->stok);

        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pemilik->id,
            'tabel' => 'barang',
            'aksi' => 'UPDATE_STOK_PENERIMAAN',
            'nilai_lama' => 'kode=B821, stok=20',
            'nilai_baru' => 'kode=B821, stok=28',
            'alasan' => 'Verifikasi penerimaan ID ' . $penerimaan->id,
        ]);
    }

    public function test_pemilik_menolak_tidak_mengubah_stok(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemilik = $this->buatPengguna('pemilik');
        $pemasok = $this->buatPemasok();
        $barang = $this->buatBarang(['kode' => 'B831', 'stok' => 15]);
        $penerimaan = $this->buatPengajuan($admin, $pemasok, $barang);

        $this->actingAs($pemilik)
            ->post(route('penerimaan.verifikasi', $penerimaan), ['keputusan' => 'tolak'])
            ->assertRedirect(route('penerimaan.show', $penerimaan))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('penerimaan', [
            'id' => $penerimaan->id,
            'status_verifikasi' => 'ditolak',
            'diverifikasi_oleh' => $pemilik->id,
        ]);

        $this->assertSame(15, (int) $barang->fresh()->stok);
        $this->assertDatabaseMissing('jejak_perubahan', ['aksi' => 'UPDATE_STOK_PENERIMAAN']);
    }

    public function test_penerimaan_tidak_bisa_diverifikasi_dua_kali(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemilik = $this->buatPengguna('pemilik');
        $pemasok = $this->buatPemasok();
        $barang = $this->buatBarang(['kode' => 'B841', 'stok' => 10]);
        $penerimaan = $this->buatPengajuan($admin, $pemasok, $barang);

        $this->actingAs($pemilik)
            ->post(route('penerimaan.verifikasi', $penerimaan), ['keputusan' => 'setuju'])
            ->assertSessionHas('status');

        $stokSetelahSekali = (int) $barang->fresh()->stok;
        $this->assertSame(18, $stokSetelahSekali);

        $this->actingAs($pemilik)
            ->from(route('penerimaan.show', $penerimaan))
            ->post(route('penerimaan.verifikasi', $penerimaan), ['keputusan' => 'setuju'])
            ->assertRedirect(route('penerimaan.show', $penerimaan))
            ->assertSessionHasErrors('verifikasi');

        $this->assertSame($stokSetelahSekali, (int) $barang->fresh()->stok);
    }

    public function test_admin_gudang_tidak_bisa_menyetujui_penerimaan(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemasok = $this->buatPemasok();
        $barang = $this->buatBarang(['kode' => 'B851', 'stok' => 10]);
        $penerimaan = $this->buatPengajuan($admin, $pemasok, $barang);

        $this->actingAs($admin)
            ->post(route('penerimaan.verifikasi', $penerimaan), ['keputusan' => 'setuju'])
            ->assertForbidden();

        $this->assertSame(10, (int) $barang->fresh()->stok);
        $this->assertDatabaseHas('penerimaan', [
            'id' => $penerimaan->id,
            'status_verifikasi' => 'menunggu',
        ]);
    }

    public function test_daftar_penerimaan_bisa_dicari_dan_disaring(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemilik = $this->buatPengguna('pemilik');
        $pemasokA = $this->buatPemasok(['nama' => 'PT Alpha Sejahtera']);
        $pemasokB = $this->buatPemasok(['nama' => 'PT Beta Makmur']);
        $barang = $this->buatBarang(['kode' => 'B861']);

        $pending = $this->buatPengajuan($admin, $pemasokA, $barang, [
            'no_faktur' => 'FAK-ALPHA-001',
        ]);

        $disetujui = $this->buatPengajuan($admin, $pemasokB, $barang, [
            'no_faktur' => 'FAK-BETA-001',
        ]);

        $this->actingAs($pemilik)
            ->post(route('penerimaan.verifikasi', $disetujui), ['keputusan' => 'setuju']);

        // Habiskan flash message dari proses verifikasi sebelum menguji pencarian.
        $this->actingAs($pemilik)->get(route('penerimaan.show', $disetujui))->assertOk();

        $this->actingAs($pemilik)
            ->get('/penerimaan?q=ALPHA')
            ->assertOk()
            ->assertSee('FAK-ALPHA-001')
            ->assertDontSee('FAK-BETA-001');

        $this->actingAs($pemilik)
            ->get('/penerimaan?status=disetujui')
            ->assertOk()
            ->assertSee('FAK-BETA-001')
            ->assertDontSee('FAK-ALPHA-001');

        $this->assertNotSame($pending->id, $disetujui->id);
    }

    public function test_halaman_detail_menampilkan_rincian_dan_status(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemilik = $this->buatPengguna('pemilik');
        $pemasok = $this->buatPemasok(['nama' => 'PT Detail Uji']);
        $barang = $this->buatBarang(['kode' => 'B871', 'nama' => 'Beras Detail']);
        $penerimaan = $this->buatPengajuan($admin, $pemasok, $barang, [
            'no_faktur' => 'FAK-DETAIL-001',
        ]);

        $this->actingAs($pemilik)
            ->get(route('penerimaan.show', $penerimaan))
            ->assertOk()
            ->assertSee('FAK-DETAIL-001')
            ->assertSee('PT Detail Uji')
            ->assertSee('Beras Detail')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('2 barang rusak');
    }
}
