<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    /**
     * Tabel autentikasi SinarMart.
     *
     * Skema ini tidak memiliki email, remember_token, maupun timestamps.
     */
    protected $table = 'pengguna';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'username',
        'password_hash',
        'peran',
        'aktif',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    /**
     * Kolom kata sandi pada skema SinarMart bernama password_hash.
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function pemasok()
    {
        return $this->hasOne(Pemasok::class, 'pengguna_id');
    }

    public function dashboardRoute(): string
    {
        return match ($this->peran) {
            'kasir' => route('kasir'),
            'pemasok' => route('portal'),
            default => route('dashboard'),
        };
    }
}
