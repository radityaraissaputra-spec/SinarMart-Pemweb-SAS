<?php

namespace App\Services;

use Illuminate\Support\Facades\Hash;

class PasswordVerifier
{
    /**
     * Hash lama SinarMart berupa SHA-256 hex 64 karakter tanpa salt.
     */
    public function isLegacySha256(string $storedHash): bool
    {
        return (bool) preg_match('/^[0-9a-f]{64}$/i', $storedHash);
    }

    /**
     * Verifikasi SHA-256 lama dengan hash_equals, atau bcrypt/argon via Hash::check.
     */
    public function verify(string $plainPassword, string $storedHash): bool
    {
        if ($this->isLegacySha256($storedHash)) {
            return hash_equals(
                strtolower($storedHash),
                hash('sha256', $plainPassword)
            );
        }

        return Hash::check($plainPassword, $storedHash);
    }
}
