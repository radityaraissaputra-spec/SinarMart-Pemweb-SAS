<?php

namespace App\Services;

use App\Exceptions\ReturException;
use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;

class ReturService
{
    /**
     * Mengajukan retur baru atas satu baris barang pada transaksi kasir.
     *
     * Retur belum mengubah stok. Stok hanya berubah saat pemilik menyetujui
     * dan barang dinyatakan layak jual.
     */
    public function ajukan(array $data, Pengguna $kasir): Retur
    {
        if ($kasir->peran !== 'kasir' || ! $kasir->aktif) {
            throw new ReturException('Hanya kasir aktif yang boleh mengajukan retur.');
        }

        return DB::transaction(function () use ($data, $kasir) {
            $transaksi = Transaksi::query()
                ->with('shift')
                ->lockForUpdate()
                ->find((int) $data['transaksi_id']);

            if ($transaksi === null) {
                throw new ReturException('Transaksi tidak ditemukan.');
            }

            if ($transaksi->shift === null || (int) $transaksi->shift->kasir_id !== (int) $kasir->id) {
                throw new ReturException('Transaksi ini bukan milik shift Anda.');
            }

            $batas = $transaksi->waktu->copy()->addDays(2);

            if (now()->greaterThan($batas)) {
                throw new ReturException('Pengajuan retur melewati batas 2 hari setelah transaksi.');
            }

            $detail = DetailTransaksi::query()
                ->where('transaksi_id', $transaksi->id)
                ->where('kode_barang', $data['kode_barang'])
                ->lockForUpdate()
                ->first();

            if ($detail === null) {
                throw new ReturException('Barang tersebut tidak ada pada transaksi ini.');
            }

            $sisa = $this->sisaYangBolehDiretur($transaksi->id, $detail->kode_barang, (int) $detail->jumlah);

            if ((int) $data['jumlah'] > $sisa) {
                throw new ReturException(
                    'Jumlah retur melebihi jumlah pembelian dikurangi retur yang sudah disetujui.'
                );
            }

            $sudahMenunggu = Retur::query()
                ->where('transaksi_id', $transaksi->id)
                ->where('kode_barang', $detail->kode_barang)
                ->where('status', 'menunggu')
                ->lockForUpdate()
                ->exists();

            if ($sudahMenunggu) {
                throw new ReturException(
                    'Sudah ada pengajuan retur yang menunggu verifikasi untuk barang ini pada transaksi yang sama.'
                );
            }

            $retur = Retur::create([
                'no_retur' => $this->buatNomorRetur(),
                'transaksi_id' => $transaksi->id,
                'kode_barang' => $detail->kode_barang,
                'jumlah' => (int) $data['jumlah'],
                'waktu_pengajuan' => now(),
                'alasan' => trim((string) $data['alasan']),
                'tindakan' => $data['tindakan'],
                'layak_jual' => (bool) ($data['layak_jual'] ?? false),
                'status' => 'menunggu',
                'disetujui_oleh' => null,
            ]);

            $this->catatJejak(
                $kasir->id,
                'retur',
                'AJUKAN_RETUR',
                null,
                $this->ringkasRetur($retur),
                'Mengajukan retur ' . $retur->no_retur . ' melalui web'
            );

            return $retur;
        });
    }

    /**
     * Menyetujui atau menolak retur. Hanya pemilik aktif.
     *
     * Stok bertambah hanya jika status disetujui DAN layak_jual = true.
     */
    public function verifikasi(Retur $retur, Pengguna $pemilik, bool $setuju): Retur
    {
        if ($pemilik->peran !== 'pemilik' || ! $pemilik->aktif) {
            throw new ReturException('Hanya pemilik aktif yang boleh memverifikasi retur.');
        }

        return DB::transaction(function () use ($retur, $pemilik, $setuju) {
            $data = Retur::query()
                ->whereKey($retur->getKey())
                ->lockForUpdate()
                ->first();

            if ($data === null) {
                throw new ReturException('Data retur tidak ditemukan.');
            }

            if ($data->status !== 'menunggu') {
                throw new ReturException('Retur ini sudah diverifikasi sebelumnya.');
            }

            if ($setuju) {
                $detail = DetailTransaksi::query()
                    ->where('transaksi_id', $data->transaksi_id)
                    ->where('kode_barang', $data->kode_barang)
                    ->first();

                if ($detail === null) {
                    throw new ReturException('Barang retur tidak ditemukan pada transaksi asal.');
                }

                $sisa = $this->sisaYangBolehDiretur(
                    (int) $data->transaksi_id,
                    $data->kode_barang,
                    (int) $detail->jumlah
                );

                if ((int) $data->jumlah > $sisa) {
                    throw new ReturException(
                        'Jumlah retur melebihi jumlah pembelian dikurangi retur yang sudah disetujui.'
                    );
                }
            }

            $data->status = $setuju ? 'disetujui' : 'ditolak';
            $data->disetujui_oleh = $pemilik->id;
            $data->save();

            $this->catatJejak(
                $pemilik->id,
                'retur',
                $setuju ? 'SETUJUI_RETUR' : 'TOLAK_RETUR',
                'status=menunggu',
                'status=' . $data->status . '; layak_jual=' . ($data->layak_jual ? 1 : 0),
                ($setuju ? 'Menyetujui' : 'Menolak') . ' retur ' . $data->no_retur . ' melalui web'
            );

            if ($setuju && $data->layak_jual) {
                $barang = Barang::query()
                    ->whereKey($data->kode_barang)
                    ->lockForUpdate()
                    ->first();

                if ($barang === null) {
                    throw new ReturException('Barang ' . $data->kode_barang . ' tidak ditemukan.');
                }

                $stokLama = (int) $barang->stok;
                $stokBaru = $stokLama + (int) $data->jumlah;

                $barang->stok = $stokBaru;
                $barang->save();

                $this->catatJejak(
                    $pemilik->id,
                    'barang',
                    'UPDATE_STOK_RETUR',
                    'kode=' . $barang->kode . ', stok=' . $stokLama,
                    'kode=' . $barang->kode . ', stok=' . $stokBaru,
                    'Retur ' . $data->no_retur . ' disetujui dan barang layak dijual'
                );
            }

            return $data;
        });
    }

    /**
     * Sisa jumlah yang masih boleh diretur untuk satu baris transaksi.
     */
    public function sisaYangBolehDiretur(int $transaksiId, string $kodeBarang, int $jumlahBeli): int
    {
        $sudahDisetujui = (int) Retur::query()
            ->where('transaksi_id', $transaksiId)
            ->where('kode_barang', $kodeBarang)
            ->where('status', 'disetujui')
            ->sum('jumlah');

        return max(0, $jumlahBeli - $sudahDisetujui);
    }

    private function buatNomorRetur(): string
    {
        for ($percobaan = 0; $percobaan < 10; $percobaan++) {
            $nomor = 'RTR-' . now()->format('Ymd-His') . '-'
                . str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);

            if (! Retur::query()->where('no_retur', $nomor)->exists()) {
                return $nomor;
            }
        }

        throw new ReturException('Gagal membuat nomor retur unik. Silakan coba lagi.');
    }

    private function ringkasRetur(Retur $retur): string
    {
        return 'no_retur=' . $retur->no_retur
            . '; transaksi_id=' . $retur->transaksi_id
            . '; kode_barang=' . $retur->kode_barang
            . '; jumlah=' . $retur->jumlah
            . '; tindakan=' . $retur->tindakan
            . '; layak_jual=' . ($retur->layak_jual ? 1 : 0);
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
