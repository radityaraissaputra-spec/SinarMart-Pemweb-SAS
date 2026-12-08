<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';

    public $timestamps = false;

    protected $fillable = [
        'no_faktur',
        'pemasok_id',
        'tanggal',
        'status_verifikasi',
        'status_bayar',
        'jatuh_tempo',
        'dibayar_pada',
        'dibuat_oleh',
        'diverifikasi_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jatuh_tempo' => 'date',
            'dibayar_pada' => 'date',
        ];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'penerimaan_id');
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh');
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        $kataKunci = trim((string) $kataKunci);

        if ($kataKunci === '') {
            return $query;
        }

        $like = '%' . $kataKunci . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('no_faktur', 'like', $like)
                ->orWhereHas('pemasok', function (Builder $pemasok) use ($like) {
                    $pemasok->where('nama', 'like', $like);
                });
        });
    }

    public function sudahDiverifikasi(): bool
    {
        return $this->status_verifikasi !== 'menunggu';
    }

    public function labelStatus(): string
    {
        return match ($this->status_verifikasi) {
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => 'Menunggu verifikasi',
        };
    }

    public function badgeStatus(): string
    {
        return match ($this->status_verifikasi) {
            'disetujui' => 'badge-ok',
            'ditolak' => 'badge-danger',
            default => 'badge-warn',
        };
    }

    public function labelStatusBayar(): string
    {
        return match ($this->status_bayar) {
            'tunai' => 'Tunai',
            'utang' => 'Utang',
            'lunas' => 'Lunas',
            default => 'Belum diisi',
        };
    }
}
