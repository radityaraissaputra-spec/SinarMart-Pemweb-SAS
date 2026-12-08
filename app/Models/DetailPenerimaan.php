<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenerimaan extends Model
{
    protected $table = 'detail_penerimaan';

    public $timestamps = false;

    protected $fillable = [
        'penerimaan_id',
        'kode_barang',
        'jumlah_faktur',
        'jumlah_baik',
        'jumlah_rusak',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_faktur' => 'integer',
            'jumlah_baik' => 'integer',
            'jumlah_rusak' => 'integer',
        ];
    }

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class, 'penerimaan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang');
    }
}
