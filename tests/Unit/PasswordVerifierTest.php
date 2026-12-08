<?php

namespace Tests\Unit;

use App\Services\PasswordVerifier;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordVerifierTest extends TestCase
{
    public function test_verifikasi_sha256_lama_berhasil(): void
    {
        $verifier = new PasswordVerifier();
        $stored = hash('sha256', 'rahasia-lama');

        $this->assertTrue($verifier->verify('rahasia-lama', $stored));
    }

    public function test_verifikasi_sha256_lama_salah_ditolak(): void
    {
        $verifier = new PasswordVerifier();
        $stored = hash('sha256', 'rahasia-lama');

        $this->assertFalse($verifier->verify('password-salah', $stored));
    }

    public function test_verifikasi_bcrypt_berhasil(): void
    {
        $verifier = new PasswordVerifier();
        $stored = Hash::make('rahasia-baru');

        $this->assertTrue($verifier->verify('rahasia-baru', $stored));
    }

    public function test_verifikasi_bcrypt_salah_ditolak(): void
    {
        $verifier = new PasswordVerifier();
        $stored = Hash::make('rahasia-baru');

        $this->assertFalse($verifier->verify('password-salah', $stored));
    }

    public function test_deteksi_hash_sha256_lama(): void
    {
        $verifier = new PasswordVerifier();

        $this->assertTrue($verifier->isLegacySha256(str_repeat('a', 64)));
        $this->assertFalse($verifier->isLegacySha256(Hash::make('rahasia')));
    }
}
