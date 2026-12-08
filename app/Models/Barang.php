<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';

    protected $primaryKey = 'kode';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kode',
        'nama',
        'kategori',
        'satuan',
        'harga_beli',
        'harga_jual',
        'stok',
        'stok_minimum',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function scopeCari(Builder $query, ?string $kataKunci): Builder
    {
        if ($kataKunci === null || trim($kataKunci) === '') {
            return $query;
        }

        $like = '%' . trim($kataKunci) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('kode', 'like', $like)
                ->orWhere('nama', 'like', $like)
                ->orWhere('kategori', 'like', $like)
                ->orWhere('satuan', 'like', $like);
        });
    }

    public function scopeMenipis(Builder $query): Builder
    {
        return $query->whereColumn('stok', '<', 'stok_minimum');
    }

    public function stokMenipis(): bool
    {
        return $this->stok < $this->stok_minimum;
    }
}
