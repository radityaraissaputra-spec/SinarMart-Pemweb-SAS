<?php

namespace Tests\Feature\Shift;

use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShiftManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-07 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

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

    private function buatShift(Pengguna $kasir, array $override = []): Shift
    {
        return Shift::create(array_merge([
            'kasir_id' => $kasir->id,
            'waktu_buka' => now()->subHours(4),
            'waktu_tutup' => null,
            'modal_awal' => 200000,
            'uang_fisik' => null,
            'selisih' => null,
            'terkunci' => false,
            'catatan_klarifikasi' => null,
        ], $override));
    }

    private function buatTransaksi(Shift $shift, string $no, string $metode, float $total, string $status = 'lunas'): Transaksi
    {
        return Transaksi::create([
            'no_transaksi' => $no,
            'shift_id' => $shift->id,
            'waktu' => now()->subHours(2),
            'subtotal' => $total,
            'diskon' => 0,
            'total' => $total,
            'metode_bayar' => $metode,
            'nominal_bayar' => $total,
            'kembalian' => 0,
            'status' => $status,
        ]);
    }

    public function test_tamu_tidak_bisa_mengakses_shift(): void
    {
        $this->get('/shift')->assertRedirect('/login');
        $this->get('/shift/1')->assertRedirect('/login');
    }

    public function test_pemilik_melihat_semua_shift_dan_kasir_hanya_miliknya(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $kasirA = $this->buatPengguna('kasir', ['nama' => 'Kasir Alfa']);
        $kasirB = $this->buatPengguna('kasir', ['nama' => 'Kasir Beta']);

        $this->buatShift($kasirA);
        $this->buatShift($kasirB);

        $this->actingAs($pemilik)
            ->get('/shift')
            ->assertOk()
            ->assertSee('Kasir Alfa')
            ->assertSee('Kasir Beta');

        $this->actingAs($kasirA)
            ->get('/shift')
            ->assertOk()
            ->assertSee('Kasir Alfa')
            ->assertDontSee('Kasir Beta');
    }

    public function test_kasir_tidak_bisa_membuka_shift_kasir_lain(): void
    {
        $kasirA = $this->buatPengguna('kasir');
        $kasirB = $this->buatPengguna('kasir');
        $shiftB = $this->buatShift($kasirB);

        $this->actingAs($kasirA)->get('/shift/' . $shiftB->id)->assertNotFound();
    }

    public function test_admin_gudang_tidak_bisa_mengakses_shift(): void
    {
        $admin = $this->buatPengguna('admin_gudang');
        $shift = $this->buatShift($this->buatPengguna('kasir'));

        $this->actingAs($admin)->get('/shift')->assertForbidden();
        $this->actingAs($admin)->get('/shift/' . $shift->id)->assertForbidden();
    }

    public function test_pemilik_tidak_bisa_menutup_shift(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $shift = $this->buatShift($this->buatPengguna('kasir'));

        $this->actingAs($pemilik)
            ->post('/shift/' . $shift->id . '/tutup', ['uang_fisik' => 200000])
            ->assertForbidden();

        $this->assertNull($shift->fresh()->waktu_tutup);
    }

    public function test_kasir_menutup_shift_sendiri_sesuai_data_transaksi(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $shift = $this->buatShift($kasir, ['modal_awal' => 200000]);

        $this->buatTransaksi($shift, 'TRX-SHIFT-1', 'tunai', 68000);
        $this->buatTransaksi($shift, 'TRX-SHIFT-2', 'qris', 10000);
        $this->buatTransaksi($shift, 'TRX-SHIFT-3', 'tunai', 5000, 'diduga_duplikat');

        $response = $this->actingAs($kasir)->post('/shift/' . $shift->id . '/tutup', [
            'uang_fisik' => 270000,
            'catatan_klarifikasi' => 'Selisih karena kembalian',
        ]);

        $response->assertRedirect(route('shift.show', $shift));
        $response->assertSessionHas('status');

        $shift = $shift->fresh();
        $this->assertTrue((bool) $shift->terkunci);
        $this->assertNotNull($shift->waktu_tutup);
        $this->assertSame(270000.0, (float) $shift->uang_fisik);
        $this->assertSame(2000.0, (float) $shift->selisih);
        $this->assertSame('Selisih karena kembalian', $shift->catatan_klarifikasi);

        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $kasir->id,
            'tabel' => 'shift',
            'aksi' => 'TUTUP_SHIFT',
        ]);
    }

    public function test_kasir_tidak_bisa_menutup_shift_kasir_lain(): void
    {
        $kasirA = $this->buatPengguna('kasir');
        $shiftB = $this->buatShift($this->buatPengguna('kasir'));

        $this->actingAs($kasirA)
            ->post('/shift/' . $shiftB->id . '/tutup', ['uang_fisik' => 200000])
            ->assertSessionHasErrors('shift');

        $this->assertNull($shiftB->fresh()->waktu_tutup);
    }

    public function test_shift_tertutup_tidak_bisa_ditutup_dua_kali(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $shift = $this->buatShift($kasir, [
            'waktu_tutup' => now()->subHour(),
            'uang_fisik' => 200000,
            'selisih' => 0,
            'terkunci' => true,
        ]);

        $this->actingAs($kasir)
            ->post('/shift/' . $shift->id . '/tutup', ['uang_fisik' => 300000])
            ->assertSessionHasErrors('shift');

        $this->assertSame(200000.0, (float) $shift->fresh()->uang_fisik);
    }

    public function test_uang_fisik_negatif_ditolak(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $shift = $this->buatShift($kasir);

        $this->actingAs($kasir)
            ->post('/shift/' . $shift->id . '/tutup', ['uang_fisik' => -1])
            ->assertSessionHasErrors('uang_fisik');

        $this->assertNull($shift->fresh()->waktu_tutup);
    }

    public function test_pemilik_mengisi_catatan_klarifikasi_shift_tertutup(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $shift = $this->buatShift($this->buatPengguna('kasir'), [
            'waktu_tutup' => now()->subHour(),
            'uang_fisik' => 308050,
            'selisih' => -5000,
            'terkunci' => true,
        ]);

        $this->actingAs($pemilik)
            ->post('/shift/' . $shift->id . '/klarifikasi', [
                'catatan_klarifikasi' => 'Ambil kas Rp5.000 tanpa bukti; perlu diklarifikasi.',
            ])
            ->assertRedirect(route('shift.show', $shift));

        $this->assertSame(
            'Ambil kas Rp5.000 tanpa bukti; perlu diklarifikasi.',
            $shift->fresh()->catatan_klarifikasi
        );

        $this->assertDatabaseHas('jejak_perubahan', [
            'tabel' => 'shift',
            'aksi' => 'KLARIFIKASI_SHIFT',
        ]);
    }

    public function test_catatan_klarifikasi_ditolak_untuk_shift_berjalan(): void
    {
        $pemilik = $this->buatPengguna('pemilik');
        $shift = $this->buatShift($this->buatPengguna('kasir'));

        $this->actingAs($pemilik)
            ->post('/shift/' . $shift->id . '/klarifikasi', ['catatan_klarifikasi' => 'Catatan'])
            ->assertSessionHasErrors('shift');

        $this->assertNull($shift->fresh()->catatan_klarifikasi);
    }

    public function test_ringkasan_shift_menghitung_metode_dan_selisih(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $shift = $this->buatShift($kasir, [
            'waktu_tutup' => now()->subHour(),
            'uang_fisik' => 280000,
            'selisih' => 2000,
            'terkunci' => true,
        ]);

        $this->buatTransaksi($shift, 'TRX-RING-1', 'tunai', 50000);
        $this->buatTransaksi($shift, 'TRX-RING-2', 'qris', 20000);
        $this->buatTransaksi($shift, 'TRX-RING-3', 'transfer', 10000);

        $this->actingAs($kasir)
            ->get('/shift/' . $shift->id)
            ->assertOk()
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 20.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 2.000');
    }
}
