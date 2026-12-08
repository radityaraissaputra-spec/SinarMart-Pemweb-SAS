<?php

namespace Tests\Feature\Retur;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReturManagementTest extends TestCase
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

    private function buatBarang(string $kode, int $stok = 20, array $override = []): Barang
    {
        return Barang::create(array_merge([
            'kode' => $kode,
            'nama' => 'Barang ' . $kode,
            'kategori' => 'Sembako',
            'satuan' => 'Pcs',
            'harga_beli' => 1000,
            'harga_jual' => 1500,
            'stok' => $stok,
            'stok_minimum' => 5,
            'aktif' => true,
        ], $override));
    }

    private function buatShift(Pengguna $kasir, $waktuBuka = null): int
    {
        return DB::table('shift')->insertGetId([
            'kasir_id' => $kasir->id,
            'waktu_buka' => $waktuBuka ?? now()->subHour(),
            'waktu_tutup' => null,
            'modal_awal' => 100000,
            'uang_fisik' => null,
            'selisih' => null,
            'terkunci' => false,
        ]);
    }

    private function buatTransaksi(int $shiftId, string $noTransaksi, $waktu = null): Transaksi
    {
        $id = DB::table('transaksi')->insertGetId([
            'no_transaksi' => $noTransaksi,
            'shift_id' => $shiftId,
            'waktu' => $waktu ?? now(),
            'total' => 50000,
            'metode_bayar' => 'tunai',
            'status' => 'lunas',
        ]);

        return Transaksi::findOrFail($id);
    }

    private function tambahDetail(Transaksi $transaksi, string $kodeBarang, int $jumlah): void
    {
        DB::table('detail_transaksi')->insert([
            'transaksi_id' => $transaksi->id,
            'kode_barang' => $kodeBarang,
            'jumlah' => $jumlah,
            'harga_satuan' => 1500,
            'harga_beli' => 1000,
        ]);
    }

    private function buatReturLangsung(
        Transaksi $transaksi,
        string $kodeBarang,
        int $jumlah,
        bool $layakJual = true,
        string $status = 'menunggu',
        ?Pengguna $verifikator = null
    ): Retur {
        return Retur::create([
            'no_retur' => 'RTR-T-' . uniqid(),
            'transaksi_id' => $transaksi->id,
            'kode_barang' => $kodeBarang,
            'jumlah' => $jumlah,
            'waktu_pengajuan' => now(),
            'alasan' => 'Barang rusak dari pembeli',
            'tindakan' => 'uang_kembali',
            'layak_jual' => $layakJual,
            'status' => $status,
            'disetujui_oleh' => $verifikator?->id,
        ]);
    }

    private function dataRetur(Transaksi $transaksi, string $kodeBarang, array $override = []): array
    {
        return array_merge([
            'transaksi_id' => $transaksi->id,
            'kode_barang' => $kodeBarang,
            'jumlah' => 2,
            'alasan' => 'Kemasan rusak saat diterima pembeli',
            'tindakan' => 'uang_kembali',
            'layak_jual' => '1',
        ], $override);
    }

    public function test_tamu_tidak_bisa_mengakses_retur(): void
    {
        $this->get('/retur')->assertRedirect('/login');
        $this->get('/retur/tambah')->assertRedirect('/login');
        $this->post('/retur', [])->assertRedirect('/login');
        $this->post('/retur/1/verifikasi', ['keputusan' => 'setuju'])->assertRedirect('/login');
    }

    public function test_pembatasan_peran_pada_modul_retur(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $pemilik = $this->buatPengguna('pemilik');
        $pemasok = $this->buatPengguna('pemasok');
        $kasir = $this->buatPengguna('kasir');

        $this->actingAs($pemasok)->get('/retur')->assertForbidden();
        $this->actingAs($pemasok)->get('/retur/tambah')->assertForbidden();

        $this->actingAs($admin)->get('/retur')->assertOk();
        $this->actingAs($admin)->get('/retur/tambah')->assertForbidden();
        $this->actingAs($admin)->post('/retur', [])->assertForbidden();

        $this->actingAs($pemilik)->get('/retur')->assertOk();
        $this->actingAs($pemilik)->get('/retur/tambah')->assertForbidden();
        $this->actingAs($pemilik)->post('/retur', [])->assertForbidden();

        $this->actingAs($kasir)->get('/retur')->assertOk();
        $this->actingAs($kasir)->get('/retur/tambah')->assertOk();
    }

    public function test_kasir_mengajukan_retur_valid_tanpa_mengubah_stok(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $barang = $this->buatBarang('B901', 20);
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-001');
        $this->tambahDetail($transaksi, 'B901', 10);

        $response = $this->actingAs($kasir)
            ->post('/retur', $this->dataRetur($transaksi, 'B901', ['jumlah' => 3]));

        $retur = Retur::query()->firstOrFail();

        $response->assertRedirect(route('retur.show', $retur));
        $response->assertSessionHas('status');

        $this->assertStringStartsWith('RTR-', $retur->no_retur);
        $this->assertDatabaseHas('retur', [
            'id' => $retur->id,
            'transaksi_id' => $transaksi->id,
            'kode_barang' => 'B901',
            'jumlah' => 3,
            'status' => 'menunggu',
            'layak_jual' => 1,
            'disetujui_oleh' => null,
        ]);

        $this->assertSame(20, (int) $barang->fresh()->stok);
        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $kasir->id,
            'tabel' => 'retur',
            'aksi' => 'AJUKAN_RETUR',
        ]);
    }

    public function test_transaksi_tidak_ditemukan_ditolak(): void
    {
        $kasir = $this->buatPengguna('kasir');

        $this->actingAs($kasir)
            ->from('/retur/tambah')
            ->post('/retur', [
                'transaksi_id' => 999999,
                'kode_barang' => 'B902',
                'jumlah' => 1,
                'alasan' => 'Barang rusak',
                'tindakan' => 'uang_kembali',
                'layak_jual' => '0',
            ])
            ->assertRedirect('/retur/tambah')
            ->assertSessionHasErrors('transaksi_id');

        $this->assertSame(0, Retur::count());
    }

    public function test_pengajuan_melewati_batas_dua_hari_ditolak(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $this->buatBarang('B903');
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-LAMA', now()->subDays(3));
        $this->tambahDetail($transaksi, 'B903', 5);

        $this->actingAs($kasir)
            ->from('/retur/tambah')
            ->post('/retur', $this->dataRetur($transaksi, 'B903'))
            ->assertRedirect('/retur/tambah')
            ->assertSessionHasErrors('transaksi_id');

        $this->assertSame(0, Retur::count());
    }

    public function test_jumlah_retur_melebihi_jumlah_pembelian_ditolak(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $this->buatBarang('B904');
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-002');
        $this->tambahDetail($transaksi, 'B904', 5);

        $this->actingAs($kasir)
            ->from('/retur/tambah')
            ->post('/retur', $this->dataRetur($transaksi, 'B904', ['jumlah' => 6]))
            ->assertRedirect('/retur/tambah')
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(0, Retur::count());
    }

    public function test_jumlah_retur_dikurangi_retur_yang_sudah_disetujui(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $pemilik = $this->buatPengguna('pemilik');
        $this->buatBarang('B905');
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-003');
        $this->tambahDetail($transaksi, 'B905', 10);

        $this->buatReturLangsung($transaksi, 'B905', 8, true, 'disetujui', $pemilik);

        $this->actingAs($kasir)
            ->from('/retur/tambah')
            ->post('/retur', $this->dataRetur($transaksi, 'B905', ['jumlah' => 3]))
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(1, Retur::count());

        $this->actingAs($kasir)
            ->post('/retur', $this->dataRetur($transaksi, 'B905', ['jumlah' => 2]))
            ->assertSessionHas('status');

        $this->assertSame(2, Retur::count());
    }

    public function test_pengajuan_retur_ganda_untuk_barang_yang_sama_ditolak(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $this->buatBarang('B906');
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-004');
        $this->tambahDetail($transaksi, 'B906', 10);

        $this->buatReturLangsung($transaksi, 'B906', 2);

        $this->actingAs($kasir)
            ->from('/retur/tambah')
            ->post('/retur', $this->dataRetur($transaksi, 'B906', ['jumlah' => 1]))
            ->assertRedirect('/retur/tambah')
            ->assertSessionHasErrors('kode_barang');

        $this->assertSame(1, Retur::count());
    }

    public function test_kasir_dan_admin_gudang_tidak_bisa_menyetujui_retur(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $admin = $this->buatPengguna('admin_gudang');
        $this->buatBarang('B907', 15);
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-005');
        $this->tambahDetail($transaksi, 'B907', 5);
        $retur = $this->buatReturLangsung($transaksi, 'B907', 2);

        $this->actingAs($kasir)
            ->post(route('retur.verifikasi', $retur), ['keputusan' => 'setuju'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('retur.verifikasi', $retur), ['keputusan' => 'setuju'])
            ->assertForbidden();

        $this->assertDatabaseHas('retur', [
            'id' => $retur->id,
            'status' => 'menunggu',
            'disetujui_oleh' => null,
        ]);
        $this->assertSame(15, (int) Barang::find('B907')->stok);
    }

    public function test_pemilik_menyetujui_retur_layak_jual_menambah_stok(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $pemilik = $this->buatPengguna('pemilik');
        $barang = $this->buatBarang('B908', 10);
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-006');
        $this->tambahDetail($transaksi, 'B908', 5);
        $retur = $this->buatReturLangsung($transaksi, 'B908', 3, true);

        $response = $this->actingAs($pemilik)
            ->post(route('retur.verifikasi', $retur), ['keputusan' => 'setuju']);

        $response->assertRedirect(route('retur.show', $retur));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('retur', [
            'id' => $retur->id,
            'status' => 'disetujui',
            'disetujui_oleh' => $pemilik->id,
        ]);

        $this->assertSame(13, (int) $barang->fresh()->stok);

        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pemilik->id,
            'tabel' => 'barang',
            'aksi' => 'UPDATE_STOK_RETUR',
            'nilai_lama' => 'kode=B908, stok=10',
            'nilai_baru' => 'kode=B908, stok=13',
        ]);
    }

    public function test_pemilik_menyetujui_retur_tidak_layak_jual_tidak_menambah_stok(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $pemilik = $this->buatPengguna('pemilik');
        $barang = $this->buatBarang('B909', 10);
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-007');
        $this->tambahDetail($transaksi, 'B909', 5);
        $retur = $this->buatReturLangsung($transaksi, 'B909', 3, false);

        $this->actingAs($pemilik)
            ->post(route('retur.verifikasi', $retur), ['keputusan' => 'setuju'])
            ->assertRedirect(route('retur.show', $retur))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('retur', [
            'id' => $retur->id,
            'status' => 'disetujui',
            'disetujui_oleh' => $pemilik->id,
        ]);
        $this->assertDatabaseHas('jejak_perubahan', [
            'tabel' => 'retur',
            'aksi' => 'SETUJUI_RETUR',
        ]);
        $this->assertDatabaseMissing('jejak_perubahan', ['aksi' => 'UPDATE_STOK_RETUR']);
        $this->assertSame(10, (int) $barang->fresh()->stok);
    }

    public function test_pemilik_menolak_retur_tidak_mengubah_stok(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $pemilik = $this->buatPengguna('pemilik');
        $barang = $this->buatBarang('B910', 10);
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-008');
        $this->tambahDetail($transaksi, 'B910', 5);
        $retur = $this->buatReturLangsung($transaksi, 'B910', 2, true);

        $this->actingAs($pemilik)
            ->post(route('retur.verifikasi', $retur), ['keputusan' => 'tolak'])
            ->assertRedirect(route('retur.show', $retur))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('retur', [
            'id' => $retur->id,
            'status' => 'ditolak',
            'disetujui_oleh' => $pemilik->id,
        ]);
        $this->assertDatabaseHas('jejak_perubahan', [
            'tabel' => 'retur',
            'aksi' => 'TOLAK_RETUR',
        ]);
        $this->assertDatabaseMissing('jejak_perubahan', ['aksi' => 'UPDATE_STOK_RETUR']);
        $this->assertSame(10, (int) $barang->fresh()->stok);
    }

    public function test_retur_tidak_bisa_diverifikasi_dua_kali(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $pemilik = $this->buatPengguna('pemilik');
        $barang = $this->buatBarang('B911', 10);
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-009');
        $this->tambahDetail($transaksi, 'B911', 5);
        $retur = $this->buatReturLangsung($transaksi, 'B911', 2, true);

        $this->actingAs($pemilik)
            ->post(route('retur.verifikasi', $retur), ['keputusan' => 'setuju'])
            ->assertSessionHas('status');

        $stokSetelahSekali = (int) $barang->fresh()->stok;
        $this->assertSame(12, $stokSetelahSekali);

        $this->actingAs($pemilik)
            ->from(route('retur.show', $retur))
            ->post(route('retur.verifikasi', $retur), ['keputusan' => 'setuju'])
            ->assertRedirect(route('retur.show', $retur))
            ->assertSessionHasErrors('verifikasi');

        $this->assertSame($stokSetelahSekali, (int) $barang->fresh()->stok);
    }

    public function test_kasir_tidak_bisa_mengakses_retur_kasir_lain(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $kasirLain = $this->buatPengguna('kasir');
        $this->buatBarang('B912');
        $shiftLain = $this->buatShift($kasirLain);
        $transaksiLain = $this->buatTransaksi($shiftLain, 'TRX-KASIR-LAIN');
        $this->tambahDetail($transaksiLain, 'B912', 5);
        $returLain = $this->buatReturLangsung($transaksiLain, 'B912', 2);

        $this->actingAs($kasir)
            ->get(route('retur.show', $returLain))
            ->assertNotFound();

        $this->actingAs($kasir)
            ->get('/retur')
            ->assertOk()
            ->assertDontSee($returLain->no_retur);
    }

    public function test_daftar_dan_detail_retur_menampilkan_status_alasan_dan_riwayat(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $pemilik = $this->buatPengguna('pemilik');
        $this->buatBarang('B913', 10, ['nama' => 'Beras Retur']);
        $shift = $this->buatShift($kasir);
        $transaksi = $this->buatTransaksi($shift, 'TRX-RETUR-010');
        $this->tambahDetail($transaksi, 'B913', 10);

        $pertama = $this->buatReturLangsung($transaksi, 'B913', 2, true, 'disetujui', $pemilik);
        $kedua = $this->buatReturLangsung($transaksi, 'B913', 1, false);

        $this->actingAs($kasir)
            ->get('/retur?q=' . urlencode($kedua->no_retur))
            ->assertOk()
            ->assertSee($kedua->no_retur)
            ->assertDontSee($pertama->no_retur);

        $this->actingAs($pemilik)
            ->get('/retur?status=disetujui')
            ->assertOk()
            ->assertSee($pertama->no_retur)
            ->assertDontSee($kedua->no_retur);

        $this->actingAs($kasir)
            ->get(route('retur.show', $kedua))
            ->assertOk()
            ->assertSee($kedua->no_retur)
            ->assertSee('TRX-RETUR-010')
            ->assertSee('Beras Retur')
            ->assertSee('Barang rusak dari pembeli')
            ->assertSee('Menunggu verifikasi')
            ->assertSee($pertama->no_retur);
    }
}
