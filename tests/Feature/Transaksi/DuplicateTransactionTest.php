<?php

namespace Tests\Feature\Transaksi;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DuplicateTransactionTest extends TestCase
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

    private function buatShift(Pengguna $kasir): Shift
    {
        return Shift::create([
            'kasir_id' => $kasir->id,
            'waktu_buka' => now()->subHours(2),
            'waktu_tutup' => null,
            'modal_awal' => 100000,
            'terkunci' => false,
        ]);
    }

    private function buatBarang(): Barang
    {
        return Barang::create([
            'kode' => 'DUP-001',
            'nama' => 'Kopi Sachet',
            'kategori' => 'Minuman',
            'satuan' => 'pcs',
            'harga_beli' => 2500,
            'harga_jual' => 4000,
            'stok' => 50,
            'stok_minimum' => 5,
            'aktif' => true,
        ]);
    }

    private function buatTransaksi(Shift $shift, string $no, string $status, int $menitLalu = 0): Transaksi
    {
        $transaksi = Transaksi::create([
            'no_transaksi' => $no,
            'kunci_idempoten' => $status === 'lunas' ? 'kunci-' . $no : null,
            'shift_id' => $shift->id,
            'waktu' => now()->subMinutes($menitLalu),
            'subtotal' => 8000,
            'diskon' => 0,
            'total' => 8000,
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 8000,
            'kembalian' => 0,
            'status' => $status,
        ]);

        $transaksi->detail()->create([
            'kode_barang' => 'DUP-001',
            'jumlah' => 2,
            'harga_satuan' => 4000,
            'harga_beli' => 2500,
        ]);

        return $transaksi;
    }

    public function test_tamu_tidak_bisa_mengakses_halaman_duplikat(): void
    {
        $this->get('/transaksi/duplikat')->assertRedirect('/login');
    }

    public function test_pemilik_melihat_transaksi_duplikat_beserta_alasan_pembanding(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $kasir = $this->buatPengguna('kasir', ['nama' => 'Kasir Duplikat']);
        $shift = $this->buatShift($kasir);
        $this->buatBarang();

        $this->buatTransaksi($shift, 'TRX-DUP-001', 'lunas', 30);
        $this->buatTransaksi($shift, 'TRX-DUP-002', 'diduga_duplikat', 28);
        $this->buatTransaksi($shift, 'TRX-DUP-003', 'lunas', 10);

        $this->actingAs($pemilik)
            ->get('/transaksi/duplikat')
            ->assertOk()
            ->assertSee('TRX-DUP-002')
            ->assertSee('sama dengan TRX-DUP-001')
            ->assertSee('Kasir Duplikat')
            ->assertViewHas('total', 1);
    }

    public function test_kasir_hanya_melihat_duplikat_pada_shift_miliknya(): void
    {
        $kasirA = $this->buatPengguna('kasir', ['nama' => 'Kasir Alfa']);
        $kasirB = $this->buatPengguna('kasir', ['nama' => 'Kasir Beta']);
        $shiftA = $this->buatShift($kasirA);
        $shiftB = $this->buatShift($kasirB);
        $this->buatBarang();

        $this->buatTransaksi($shiftA, 'TRX-A-1', 'lunas', 30);
        $this->buatTransaksi($shiftA, 'TRX-A-2', 'diduga_duplikat', 29);
        $this->buatTransaksi($shiftB, 'TRX-B-1', 'lunas', 30);
        $this->buatTransaksi($shiftB, 'TRX-B-2', 'diduga_duplikat', 29);

        $this->actingAs($kasirA)
            ->get('/transaksi/duplikat')
            ->assertOk()
            ->assertSee('TRX-A-2')
            ->assertDontSee('TRX-B-2')
            ->assertSee('Kasir Alfa')
            ->assertDontSee('Kasir Beta');
    }

    public function test_kasir_tidak_bisa_membuka_rincian_duplikat_milik_kasir_lain(): void
    {
        $kasirA = $this->buatPengguna('kasir');
        $kasirB = $this->buatPengguna('kasir');
        $shiftB = $this->buatShift($kasirB);
        $this->buatBarang();
        $duplikat = $this->buatTransaksi($shiftB, 'TRX-B-DUP', 'diduga_duplikat');

        $this->actingAs($kasirA)
            ->get('/transaksi/duplikat/' . $duplikat->id)
            ->assertNotFound();
    }

    public function test_rincian_duplikat_menampilkan_transaksi_pembanding_tanpa_mengubah_data(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $kasir = $this->buatPengguna('kasir');
        $shift = $this->buatShift($kasir);
        $this->buatBarang();

        $asli = $this->buatTransaksi($shift, 'TRX-ASLI', 'lunas', 20);
        $duplikat = $this->buatTransaksi($shift, 'TRX-KEMBAR', 'diduga_duplikat', 19);

        $sebelumJumlah = Transaksi::count();
        $sebelumStatus = $duplikat->status;

        $this->actingAs($pemilik)
            ->get('/transaksi/duplikat/' . $duplikat->id)
            ->assertOk()
            ->assertSee('TRX-KEMBAR')
            ->assertSee('TRX-ASLI')
            ->assertSee('Kopi Sachet')
            ->assertSee('tidak ada');

        $this->assertSame($sebelumJumlah, Transaksi::count());
        $this->assertSame($sebelumStatus, $duplikat->fresh()->status);
        $this->assertSame('lunas', $asli->fresh()->status);
        $this->assertDatabaseHas('detail_transaksi', [
            'transaksi_id' => $duplikat->id,
            'kode_barang' => 'DUP-001',
            'jumlah' => 2,
        ]);
    }

    public function test_admin_gudang_bisa_melihat_daftar_duplikat(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $kasir = $this->buatPengguna('kasir');
        $shift = $this->buatShift($kasir);
        $this->buatBarang();
        $this->buatTransaksi($shift, 'TRX-ADM-DUP', 'diduga_duplikat');

        $this->actingAs($admin)
            ->get('/transaksi/duplikat')
            ->assertOk()
            ->assertSee('TRX-ADM-DUP');
    }
}
