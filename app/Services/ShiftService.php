<?php

namespace App\Services;

use App\Exceptions\ShiftException;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    /**
     * Ringkasan penjualan dan kas untuk satu shift.
     * Semua angka dihitung dari tabel transaksi, bukan nilai statis.
     */
    public function ringkasan(Shift $shift): array
    {
        $transaksi = Transaksi::query()
            ->where('shift_id', $shift->id)
            ->get();

        $lunas = $transaksi->where('status', 'lunas');

        $tunai = (float) $lunas->where('metode_bayar', 'tunai')->sum('total');
        $qris = (float) $lunas->where('metode_bayar', 'qris')->sum('total');
        $transfer = (float) $lunas->where('metode_bayar', 'transfer')->sum('total');
        $totalPenjualan = (float) $lunas->sum('total');
        $uangSeharusnya = (float) $shift->modal_awal + $tunai;

        $selisih = $shift->selisih !== null
            ? (float) $shift->selisih
            : ($shift->uang_fisik !== null ? (float) $shift->uang_fisik - $uangSeharusnya : null);

        return [
            'jumlah_transaksi' => $transaksi->count(),
            'transaksi_lunas' => $lunas->count(),
            'transaksi_duplikat' => $transaksi->where('status', 'diduga_duplikat')->count(),
            'penjualan_tunai' => $tunai,
            'penjualan_qris' => $qris,
            'penjualan_transfer' => $transfer,
            'total_penjualan' => $totalPenjualan,
            'uang_seharusnya' => $uangSeharusnya,
            'selisih' => $selisih,
        ];
    }

    /**
     * Menutup shift melalui sp_tutup_shift pada MySQL.
     *
     * Prosedur memiliki START TRANSACTION/COMMIT sendiri sehingga TIDAK boleh
     * dibungkus DB::transaction. Pada SQLite (test) dipakai fallback dengan
     * logika yang sama.
     */
    public function tutup(
        Shift $shift,
        Pengguna $kasir,
        float $uangFisik,
        ?string $catatan = null
    ): Shift {
        if ($kasir->peran !== 'kasir' || ! $kasir->aktif) {
            throw new ShiftException('Hanya kasir aktif yang boleh menutup shift.');
        }

        if ((int) $shift->kasir_id !== (int) $kasir->id) {
            throw new ShiftException('Shift ini bukan milik Anda.');
        }

        if ($shift->waktu_tutup !== null || $shift->terkunci) {
            throw new ShiftException('Shift ini sudah ditutup sebelumnya.');
        }

        if ($uangFisik < 0) {
            throw new ShiftException('Uang fisik tidak boleh bernilai negatif.');
        }

        if (DB::getDriverName() === 'mysql') {
            try {
                DB::select('CALL sp_tutup_shift(?, ?, ?)', [
                    (int) $shift->id,
                    round($uangFisik, 2),
                    now()->format('Y-m-d H:i:s'),
                ]);
            } catch (QueryException $exception) {
                $pesan = $exception->errorInfo[2]
                    ?? 'Penutupan shift gagal diproses oleh database.';

                throw new ShiftException((string) $pesan, 0, $exception);
            }
        } else {
            $this->tutupFallback($shift, $uangFisik);
        }

        $shift->refresh();

        $catatan = $catatan === null ? null : trim($catatan);

        if ($catatan !== null && $catatan !== '') {
            DB::table('shift')
                ->where('id', $shift->id)
                ->update(['catatan_klarifikasi' => $catatan]);

            $shift->refresh();
        }

        $this->catatJejak(
            $kasir->id,
            'shift',
            'TUTUP_SHIFT',
            'waktu_tutup=null, terkunci=0',
            'waktu_tutup=' . $shift->waktu_tutup?->format('Y-m-d H:i:s')
                . ', uang_fisik=' . $shift->uang_fisik
                . ', selisih=' . $shift->selisih,
            'Menutup shift #' . $shift->id . ' melalui web'
        );

        return $shift;
    }

    private function tutupFallback(Shift $shift, float $uangFisik): void
    {
        DB::transaction(function () use ($shift, $uangFisik) {
            $data = Shift::query()
                ->whereKey($shift->getKey())
                ->lockForUpdate()
                ->first();

            if ($data === null) {
                throw new ShiftException('Shift tidak ditemukan.');
            }

            if ($data->waktu_tutup !== null || $data->terkunci) {
                throw new ShiftException('Shift ini sudah ditutup sebelumnya.');
            }

            $tunai = (float) Transaksi::query()
                ->where('shift_id', $data->id)
                ->where('metode_bayar', 'tunai')
                ->where('status', 'lunas')
                ->sum('total');

            $seharusnya = (float) $data->modal_awal + $tunai;

            $data->waktu_tutup = now();
            $data->uang_fisik = round($uangFisik, 2);
            $data->selisih = round($uangFisik - $seharusnya, 2);
            $data->terkunci = true;
            $data->save();
        });
    }

    /**
     * Catatan klarifikasi selisih hanya boleh diisi pemilik.
     * Shift harus sudah ditutup agar catatan merujuk pada rekap yang terkunci.
     */
    public function klarifikasi(Shift $shift, Pengguna $pemilik, ?string $catatan): Shift
    {
        if ($pemilik->peran !== 'pemilik' || ! $pemilik->aktif) {
            throw new ShiftException('Hanya pemilik aktif yang boleh mengisi catatan klarifikasi.');
        }

        if ($shift->waktu_tutup === null && ! $shift->terkunci) {
            throw new ShiftException('Shift belum ditutup; catatan klarifikasi belum dapat diisi.');
        }

        $catatan = $catatan === null ? null : trim($catatan);
        $lama = $shift->catatan_klarifikasi;

        $shift->catatan_klarifikasi = $catatan === '' ? null : $catatan;
        $shift->save();

        $this->catatJejak(
            $pemilik->id,
            'shift',
            'KLARIFIKASI_SHIFT',
            'catatan_klarifikasi=' . ($lama ?: 'null'),
            'catatan_klarifikasi=' . ($shift->catatan_klarifikasi ?: 'null'),
            'Memperbarui catatan klarifikasi shift #' . $shift->id
        );

        return $shift;
    }

    private function catatJejak(
        ?int $penggunaId,
        string $tabel,
        string $aksi,
        ?string $nilaiLama,
        ?string $nilaiBaru,
        string $alasan
    ): void {
        DB::table('jejak_perubahan')->insert([
            'pengguna_id' => $penggunaId,
            'tabel' => $tabel,
            'aksi' => $aksi,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan' => $alasan,
        ]);
    }
}
