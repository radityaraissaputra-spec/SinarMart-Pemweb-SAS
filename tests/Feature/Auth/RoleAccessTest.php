<?php

namespace Tests\Feature\Auth;

use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAccessTest extends TestCase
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

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/kasir')->assertRedirect('/login');
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_pemilik_dan_admin_gudang_bisa_membuka_dashboard(): void
    {
        $this->actingAs($this->buatPengguna('pemilik'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Pemilik');

        $this->actingAs($this->buatPengguna('admin_gudang'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin Gudang');
    }

    public function test_kasir_hanya_bisa_membuka_halaman_kasir(): void
    {
        $kasir = $this->buatPengguna('kasir');

        $this->actingAs($kasir)->get('/dashboard')->assertForbidden();
        $this->actingAs($kasir)->get('/kasir')->assertOk()->assertSee('aplikasi desktop PBTG');
        $this->actingAs($kasir)->get('/portal')->assertForbidden();
    }

    public function test_admin_gudang_tidak_bisa_membuka_halaman_kasir(): void
    {
        $this->actingAs($this->buatPengguna('admin_gudang'))
            ->get('/kasir')
            ->assertForbidden();
    }

    public function test_pemasok_tertaut_hanya_melihat_datanya_sendiri(): void
    {
        $pemasokUser = $this->buatPengguna('pemasok');

        $pemasokSendiri = Pemasok::create([
            'nama' => 'PT Milik Sendiri',
            'kontak' => '08123456789',
            'pengguna_id' => $pemasokUser->id,
        ]);

        $pemasokLain = Pemasok::create([
            'nama' => 'PT Milik Orang Lain',
            'kontak' => '08999999999',
            'pengguna_id' => null,
        ]);

        DB::table('penerimaan')->insert([
            'no_faktur' => 'FAK-SENDIRI',
            'pemasok_id' => $pemasokSendiri->id,
            'tanggal' => '2026-12-01',
            'status_verifikasi' => 'terverifikasi',
            'status_bayar' => 'lunas',
            'dibuat_oleh' => $pemasokUser->id,
        ]);

        DB::table('penerimaan')->insert([
            'no_faktur' => 'FAK-ORANG-LAIN',
            'pemasok_id' => $pemasokLain->id,
            'tanggal' => '2026-12-02',
            'status_verifikasi' => 'menunggu',
            'status_bayar' => '',
            'dibuat_oleh' => $pemasokUser->id,
        ]);

        $response = $this->actingAs($pemasokUser)->get('/portal');

        $response->assertOk();
        $response->assertSee('PT Milik Sendiri');
        $response->assertSee('FAK-SENDIRI');
        $response->assertDontSee('FAK-ORANG-LAIN');
    }

    public function test_pemasok_belum_tertaut_ditolak(): void
    {
        $pemasokUser = $this->buatPengguna('pemasok');

        $this->actingAs($pemasokUser)
            ->get('/portal')
            ->assertForbidden();
    }

    public function test_pemilik_tidak_bisa_membuka_portal_pemasok(): void
    {
        $this->actingAs($this->buatPengguna('pemilik'))
            ->get('/portal')
            ->assertForbidden();
    }

    public function test_pengguna_nonaktif_dipaksa_logout(): void
    {
        $pengguna = $this->buatPengguna('pemilik', ['aktif' => false]);

        $this->actingAs($pengguna)
            ->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_kasir_melihat_shift_baca_saja(): void
    {
        $kasir = $this->buatPengguna('kasir');

        DB::table('shift')->insert([
            'kasir_id' => $kasir->id,
            'waktu_buka' => '2026-12-06 08:00:00',
            'waktu_tutup' => null,
            'modal_awal' => 100000,
            'uang_fisik' => null,
            'selisih' => null,
            'terkunci' => false,
        ]);

        $this->actingAs($kasir)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Berjalan');
    }

    public function test_kasir_hanya_melihat_transaksi_dari_shift_sendiri(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $kasirLain = $this->buatPengguna('kasir');

        $shiftSendiri = DB::table('shift')->insertGetId([
            'kasir_id' => $kasir->id,
            'waktu_buka' => now()->subHour(),
            'waktu_tutup' => null,
            'modal_awal' => 100000,
            'uang_fisik' => null,
            'selisih' => null,
            'terkunci' => false,
        ]);

        $shiftLain = DB::table('shift')->insertGetId([
            'kasir_id' => $kasirLain->id,
            'waktu_buka' => now()->subHour(),
            'waktu_tutup' => null,
            'modal_awal' => 100000,
            'uang_fisik' => null,
            'selisih' => null,
            'terkunci' => false,
        ]);

        DB::table('transaksi')->insert([
            [
                'no_transaksi' => 'TX-MILIK-SAYA',
                'shift_id' => $shiftSendiri,
                'waktu' => now(),
                'total' => 125000,
                'metode_bayar' => 'tunai',
                'status' => 'lunas',
            ],
            [
                'no_transaksi' => 'TX-KASIR-LAIN',
                'shift_id' => $shiftLain,
                'waktu' => now(),
                'total' => 999000,
                'metode_bayar' => 'qris',
                'status' => 'lunas',
            ],
        ]);

        $response = $this->actingAs($kasir)->get('/kasir');

        $response->assertOk();
        $response->assertSee('TX-MILIK-SAYA');
        $response->assertDontSee('TX-KASIR-LAIN');
        $response->assertDontSee('999.000');
        $response->assertSee('125.000');
    }
}
