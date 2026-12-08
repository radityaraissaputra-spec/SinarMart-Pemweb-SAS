<?php

namespace App\Services;

use App\Exceptions\PembayaranException;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

class PembayaranService
{
    /**
     * Menandai penerimaan berstatus utang menjadi lunas.
     * Perubahan dicatat pada jejak_perubahan sesuai permintaan soal.
     */
    public function tandaiLunas(Penerimaan $penerimaan, Pengguna $pemilik): Penerimaan
    {
        if ($pemilik->peran !== 'pemilik' || ! $pemilik->aktif) {
            throw new PembayaranException('Hanya pemilik aktif yang boleh mengubah status pembayaran.');
        }

        return DB::transaction(function () use ($penerimaan, $pemilik) {
            $data = Penerimaan::query()
                ->whereKey($penerimaan->getKey())
                ->lockForUpdate()
                ->first();

            if ($data === null) {
                throw new PembayaranException('Data penerimaan tidak ditemukan.');
            }

            if ($data->status_bayar !== 'utang') {
                throw new PembayaranException(
                    'Hanya penerimaan berstatus utang yang dapat ditandai lunas.'
                );
            }

            $lama = $data->status_bayar . '; dibayar_pada=' . ($data->dibayar_pada?->toDateString() ?? 'null');

            $data->status_bayar = 'lunas';
            $data->dibayar_pada = now()->toDateString();
            $data->save();

            DB::table('jejak_perubahan')->insert([
                'pengguna_id' => $pemilik->id,
                'tabel' => 'penerimaan',
                'aksi' => 'UBAH_STATUS_BAYAR',
                'nilai_lama' => $lama,
                'nilai_baru' => 'lunas; dibayar_pada=' . $data->dibayar_pada?->toDateString(),
                'alasan' => 'Menandai pembayaran faktur ' . $data->no_faktur . ' lunas melalui web',
            ]);

            return $data;
        });
    }
}
