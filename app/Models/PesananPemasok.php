<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesananPemasok extends Model
{
    protected $table = 'pesanan_pemasok';

    public $timestamps = false;

    protected $fillable = [
        'no_pesanan',
        'pemasok_id',
        'kode_barang',
        'jumlah',
        'status',
        'tanggal_pesan',
        'tanggal_konfirmasi',
        'no_faktur_pemasok',
        'penerimaan_id',
        'dibuat_oleh',
        'dikonfirmasi_oleh',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'tanggal_pesan' => 'datetime',
            'tanggal_konfirmasi' => 'datetime',
        ];
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dikonfirmasi_oleh');
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        $kataKunci = trim((string) $kataKunci);

        if ($kataKunci === '') {
            return $query;
        }

        $like = '%' . $kataKunci . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('no_pesanan', 'like', $like)
                ->orWhere('kode_barang', 'like', $like)
                ->orWhereHas('pemasok', function (Builder $pemasok) use ($like) {
                    $pemasok->where('nama', 'like', $like);
                })
                ->orWhereHas('barang', function (Builder $barang) use ($like) {
                    $barang->where('nama', 'like', $like);
                });
        });
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'dikonfirmasi' => 'Dikonfirmasi pemasok',
            'dikirim' => 'Dikirim',
            'diterima' => 'Diterima',
            'dibatalkan' => 'Dibatalkan',
            default => 'Diajukan',
        };
    }

    public function badgeStatus(): string
    {
        return match ($this->status) {
            'dikonfirmasi' => 'badge-warn',
            'dikirim' => 'badge-ok',
            'diterima' => 'badge-ok',
            'dibatalkan' => 'badge-danger',
            default => '',
        };
    }

    public function bisaDikonfirmasi(): bool
    {
        return $this->status === 'diajukan';
    }

    public function bisaDikirim(): bool
    {
        return $this->status === 'dikonfirmasi';
    }
}
