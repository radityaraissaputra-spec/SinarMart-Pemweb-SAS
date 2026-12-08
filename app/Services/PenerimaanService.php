<?php

namespace App\Services;

use App\Exceptions\VerifikasiPenerimaanException;
use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PenerimaanService
{
    /**
     * Membuat pengajuan penerimaan beserta detailnya.
     *
     * Tidak ada stored procedure pada proses ini, sehingga aman memakai
     * transaksi Laravel biasa.
     */
    public function buatPengajuan(array $data, Pengguna $pembuat): Penerimaan
    {
        return DB::transaction(function () use ($data, $pembuat) {
            $penerimaan = Penerimaan::create([
                'no_faktur' => trim((string) $data['no_faktur']),
                'pemasok_id' => (int) $data['pemasok_id'],
                'tanggal' => $data['tanggal'],
                'status_verifikasi' => 'menunggu',
                'status_bayar' => $data['status_bayar'],
                'jatuh_tempo' => $data['jatuh_tempo'] ?? null,
                'dibayar_pada' => null,
                'dibuat_oleh' => $pembuat->id,
                'diverifikasi_oleh' => null,
            ]);

            foreach ($data['details'] as $detail) {
                DetailPenerimaan::create([
                    'penerimaan_id' => $penerimaan->id,
                    'kode_barang' => $detail['kode_barang'],
                    'jumlah_faktur' => (int) $detail['jumlah_faktur'],
                    'jumlah_baik' => (int) $detail['jumlah_baik'],
                    'jumlah_rusak' => (int) $detail['jumlah_rusak'],
                    'catatan' => $detail['catatan'] ?? null,
                ]);
            }

            return $penerimaan->load('detail');
        });
    }

    /**
     * Menyetujui atau menolak penerimaan.
     *
     * Di MySQL, stok hanya berubah melalui stored procedure
     * sp_verifikasi_penerimaan. Prosedur tersebut memiliki START TRANSACTION
     * dan COMMIT sendiri, sehingga pemanggilannya TIDAK dibungkus
     * DB::transaction.
     *
     * Di SQLite (khusus automated test) prosedur tidak tersedia, sehingga
     * logika yang sama dijalankan sebagai fallback. Fallback ini tidak pernah
     * dipakai pada koneksi MySQL.
     */
    public function verifikasi(Penerimaan $penerimaan, Pengguna $pemilik, bool $setuju): Penerimaan
    {
        if ($pemilik->peran !== 'pemilik' || ! $pemilik->aktif) {
            throw new VerifikasiPenerimaanException('Hanya pemilik aktif yang boleh memverifikasi.');
        }

        if (DB::getDriverName() === 'mysql') {
            try {
                // Nilai sudah berupa integer, sehingga aman disisipkan langsung.
                DB::select(sprintf(
                    'CALL sp_verifikasi_penerimaan(%d, %d, %d)',
                    (int) $penerimaan->id,
                    (int) $pemilik->id,
                    $setuju ? 1 : 0
                ));
            } catch (QueryException $exception) {
                $pesan = $exception->errorInfo[2]
                    ?? 'Verifikasi penerimaan gagal diproses oleh database.';

                throw new VerifikasiPenerimaanException((string) $pesan, 0, $exception);
            }

            return $penerimaan->refresh();
        }

        $this->verifikasiFallback($penerimaan, $pemilik, $setuju);

        return $penerimaan->refresh();
    }

    private function verifikasiFallback(Penerimaan $penerimaan, Pengguna $pemilik, bool $setuju): void
    {
        DB::transaction(function () use ($penerimaan, $pemilik, $setuju) {
            $data = Penerimaan::query()
                ->whereKey($penerimaan->getKey())
                ->lockForUpdate()
                ->first();

            if ($data === null) {
                throw new VerifikasiPenerimaanException('Data penerimaan tidak ditemukan.');
            }

            if ($data->status_verifikasi !== 'menunggu') {
                throw new VerifikasiPenerimaanException('Penerimaan sudah diverifikasi sebelumnya.');
            }

            if ($setuju) {
                $detail = DetailPenerimaan::query()
                    ->where('penerimaan_id', $data->id)
                    ->lockForUpdate()
                    ->get();

                if ($detail->isEmpty()) {
                    throw new VerifikasiPenerimaanException('Detail penerimaan masih kosong.');
                }

                foreach ($detail as $baris) {
                    $barang = Barang::query()
                        ->whereKey($baris->kode_barang)
                        ->lockForUpdate()
                        ->first();

                    if ($barang === null) {
                        throw new VerifikasiPenerimaanException(
                            'Barang ' . $baris->kode_barang . ' tidak ditemukan.'
                        );
                    }

                    $stokLama = (int) $barang->stok;
                    $stokBaru = $stokLama + (int) $baris->jumlah_baik;

                    $barang->stok = $stokBaru;
                    $barang->save();

                    DB::table('jejak_perubahan')->insert([
                        'pengguna_id' => $pemilik->id,
                        'tabel' => 'barang',
                        'aksi' => 'UPDATE_STOK_PENERIMAAN',
                        'nilai_lama' => 'kode=' . $baris->kode_barang . ', stok=' . $stokLama,
                        'nilai_baru' => 'kode=' . $baris->kode_barang . ', stok=' . $stokBaru,
                        'alasan' => 'Verifikasi penerimaan ID ' . $data->id,
                    ]);
                }
            }

            $data->status_verifikasi = $setuju ? 'disetujui' : 'ditolak';
            $data->diverifikasi_oleh = $pemilik->id;
            $data->save();
        });
    }
}
