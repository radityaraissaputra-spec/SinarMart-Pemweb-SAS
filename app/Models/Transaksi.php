<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    public $timestamps = false;

    protected $fillable = [
        'no_transaksi',
        'kunci_idempoten',
        'shift_id',
        'waktu',
        'subtotal',
        'diskon',
        'total',
        'metode_bayar',
        'nominal_bayar',
        'kembalian',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'total' => 'decimal:2',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function retur(): HasMany
    {
        return $this->hasMany(Retur::class, 'transaksi_id');
    }

    public function didugaDuplikat(): bool
    {
        return $this->status === 'diduga_duplikat';
    }

    public function labelStatus(): string
    {
        return $this->didugaDuplikat() ? 'Diduga duplikat' : 'Lunas';
    }

    /**
     * Sidik jari rincian barang: kode dan jumlah yang diurutkan.
     * Dipakai untuk membandingkan dua transaksi tanpa mengubah data.
     */
    public function sidikJariDetail(): string
    {
        $baris = $this->detail
            ->map(fn (DetailTransaksi $detail) => $detail->kode_barang . ':' . (int) $detail->jumlah)
            ->sort()
            ->values()
            ->all();

        return implode('|', $baris);
    }
}
