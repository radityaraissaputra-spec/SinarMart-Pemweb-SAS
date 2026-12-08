<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retur extends Model
{
    protected $table = 'retur';

    public $timestamps = false;

    protected $fillable = [
        'no_retur',
        'transaksi_id',
        'kode_barang',
        'jumlah',
        'waktu_pengajuan',
        'alasan',
        'tindakan',
        'layak_jual',
        'status',
        'disetujui_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'waktu_pengajuan' => 'datetime',
            'layak_jual' => 'boolean',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'disetujui_oleh');
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        $kataKunci = trim((string) $kataKunci);

        if ($kataKunci === '') {
            return $query;
        }

        $like = '%' . $kataKunci . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('no_retur', 'like', $like)
                ->orWhereHas('transaksi', function (Builder $transaksi) use ($like) {
                    $transaksi->where('no_transaksi', 'like', $like);
                })
                ->orWhereHas('barang', function (Builder $barang) use ($like) {
                    $barang->where('kode', 'like', $like)
                        ->orWhere('nama', 'like', $like);
                });
        });
    }

    public function sudahDiverifikasi(): bool
    {
        return $this->status !== 'menunggu';
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => 'Menunggu verifikasi',
        };
    }

    public function badgeStatus(): string
    {
        return match ($this->status) {
            'disetujui' => 'badge-ok',
            'ditolak' => 'badge-danger',
            default => 'badge-warn',
        };
    }

    public function labelTindakan(): string
    {
        return match ($this->tindakan) {
            'uang_kembali' => 'Uang kembali',
            'tukar_barang' => 'Tukar barang',
            default => '-',
        };
    }

    public function labelLayakJual(): string
    {
        return $this->layak_jual ? 'Layak dijual' : 'Tidak layak dijual';
    }
}
