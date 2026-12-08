<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $table = 'shift';

    public $timestamps = false;

    protected $fillable = [
        'kasir_id',
        'waktu_buka',
        'waktu_tutup',
        'modal_awal',
        'uang_fisik',
        'selisih',
        'terkunci',
        'catatan_klarifikasi',
    ];

    protected $appends = [];

    public function berjalan(): bool
    {
        return $this->waktu_tutup === null && ! $this->terkunci;
    }

    public function labelStatus(): string
    {
        if ($this->terkunci) {
            return 'Terkunci';
        }

        return $this->waktu_tutup === null ? 'Berjalan' : 'Selesai';
    }

    public function badgeStatus(): string
    {
        if ($this->terkunci) {
            return 'badge-danger';
        }

        return $this->waktu_tutup === null ? 'badge-ok' : '';
    }

    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'terkunci' => 'boolean',
        ];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'shift_id');
    }
}
