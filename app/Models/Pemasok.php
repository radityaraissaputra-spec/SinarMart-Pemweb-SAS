<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pemasok extends Model
{
    protected $table = 'pemasok';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'kontak',
        'pengguna_id',
    ];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function penerimaan()
    {
        return $this->hasMany(Penerimaan::class, 'pemasok_id');
    }

    public function pesanan()
    {
        return $this->hasMany(PesananPemasok::class, 'pemasok_id');
    }
}
