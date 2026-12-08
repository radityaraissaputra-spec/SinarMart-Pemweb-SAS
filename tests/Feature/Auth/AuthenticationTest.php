<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    private function buatPengguna(array $override = []): Pengguna
    {
        return Pengguna::create(array_merge([
            'nama' => 'Pengguna Uji',
            'username' => 'uji-' . uniqid(),
            'password_hash' => hash('sha256', 'rahasia123'),
            'peran' => 'pemilik',
            'aktif' => true,
        ], $override));
    }

    public function test_halaman_login_dapat_ditampilkan(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false);
    }

    public function test_logout_hanya_menerima_post(): void
    {
        $this->get('/logout')->assertMethodNotAllowed();
    }

    public function test_login_sha256_lama_berhasil_dan_diupgrade_ke_bcrypt(): void
    {
        $pengguna = $this->buatPengguna();

        $response = $this->post('/login', [
            'username' => $pengguna->username,
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($pengguna);

        $pengguna->refresh();

        $this->assertFalse((bool) preg_match('/^[0-9a-f]{64}$/i', $pengguna->password_hash));
        $this->assertTrue(Hash::check('rahasia123', $pengguna->password_hash));
    }

    public function test_login_bcrypt_berhasil(): void
    {
        $pengguna = $this->buatPengguna([
            'password_hash' => Hash::make('rahasia123'),
        ]);

        $response = $this->post('/login', [
            'username' => $pengguna->username,
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($pengguna);
        $this->assertTrue(Hash::check('rahasia123', $pengguna->fresh()->password_hash));
    }

    public function test_login_akun_nonaktif_ditolak(): void
    {
        $pengguna = $this->buatPengguna(['aktif' => false]);

        $response = $this->from('/login')->post('/login', [
            'username' => $pengguna->username,
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_password_salah_memberi_pesan_umum(): void
    {
        $pengguna = $this->buatPengguna();

        $response = $this->from('/login')->post('/login', [
            'username' => $pengguna->username,
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertSame(
            'Username atau password salah.',
            session('errors')->first('username')
        );
        $this->assertGuest();
    }

    public function test_logout_menghapus_autentikasi(): void
    {
        $pengguna = $this->buatPengguna();

        $response = $this->actingAs($pengguna)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_rate_limit_setelah_lima_percobaan(): void
    {
        $pengguna = $this->buatPengguna();

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'username' => $pengguna->username,
                'password' => 'password-salah',
            ])->assertSessionHasErrors('username');
        }

        $response = $this->from('/login')->post('/login', [
            'username' => $pengguna->username,
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan login',
            session('errors')->first('username')
        );
        $this->assertGuest();
    }
}
