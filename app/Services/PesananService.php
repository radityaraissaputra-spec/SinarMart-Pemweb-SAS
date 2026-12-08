<?php

namespace App\Services;

use App\Exceptions\PesananException;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\PesananPemasok;
use Illuminate\Support\Facades\DB;

class PesananService
{
    /**
     * Admin gudang membuat pesanan restok untuk satu barang.
     * Skema pesanan_pemasok menyimpan satu barang per baris.
     */
    public function buat(array $data, Pengguna $admin): PesananPemasok
    {
        if ($admin->peran !== 'admin_gudang' || ! $admin->aktif) {
            throw new PesananException('Hanya admin gudang aktif yang boleh membuat pesanan.');
        }

        $pemasok = Pemasok::query()->find((int) $data['pemasok_id']);

        if ($pemasok === null) {
            throw new PesananException('Pemasok tidak ditemukan.');
        }

        $barang = Barang::query()->find((string) $data['kode_barang']);

        if ($barang === null) {
            throw new PesananException('Barang tidak ditemukan.');
        }

        if (! $barang->aktif) {
            throw new PesananException('Barang nonaktif tidak dapat dipesan.');
        }

        if ((int) $data['jumlah'] <= 0) {
            throw new PesananException('Jumlah pesanan harus lebih dari nol.');
        }

        return DB::transaction(function () use ($data, $admin, $pemasok) {
            $pesanan = PesananPemasok::create([
                'no_pesanan' => $this->buatNomorPesanan(),
                'pemasok_id' => $pemasok->id,
                'kode_barang' => $data['kode_barang'],
                'jumlah' => (int) $data['jumlah'],
                'status' => 'diajukan',
                'tanggal_pesan' => now(),
                'tanggal_konfirmasi' => null,
                'no_faktur_pemasok' => null,
                'penerimaan_id' => null,
                'dibuat_oleh' => $admin->id,
                'dikonfirmasi_oleh' => null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $this->catatJejak(
                $admin->id,
                'pesanan_pemasok',
                'BUAT_PESANAN',
                null,
                $this->ringkasPesanan($pesanan),
                'Membuat pesanan ' . $pesanan->no_pesanan . ' melalui web'
            );

            return $pesanan;
        });
    }

    /**
     * Pemasok hanya boleh mengonfirmasi pesanan miliknya sendiri.
     */
    public function konfirmasi(PesananPemasok $pesanan, Pengguna $pemasokUser): PesananPemasok
    {
        $pemasok = $this->pemasokMilik($pesanan, $pemasokUser);

        return DB::transaction(function () use ($pesanan, $pemasokUser, $pemasok) {
            $data = PesananPemasok::query()
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->first();

            if ($data === null) {
                throw new PesananException('Pesanan tidak ditemukan.');
            }

            if ((int) $data->pemasok_id !== (int) $pemasok->id) {
                throw new PesananException('Pesanan ini bukan milik pemasok Anda.');
            }

            if ($data->status !== 'diajukan') {
                throw new PesananException('Pesanan ini tidak berada pada status diajukan.');
            }

            $data->status = 'dikonfirmasi';
            $data->tanggal_konfirmasi = now();
            $data->dikonfirmasi_oleh = $pemasokUser->id;
            $data->save();

            $this->catatJejak(
                $pemasokUser->id,
                'pesanan_pemasok',
                'KONFIRMASI_PESANAN',
                'status=diajukan',
                'status=dikonfirmasi',
                'Pemasok mengonfirmasi pesanan ' . $data->no_pesanan
            );

            return $data;
        });
    }

    /**
     * Pemasok menandai pesanan sudah dikirim.
     */
    public function kirim(PesananPemasok $pesanan, Pengguna $pemasokUser): PesananPemasok
    {
        $pemasok = $this->pemasokMilik($pesanan, $pemasokUser);

        return DB::transaction(function () use ($pesanan, $pemasokUser, $pemasok) {
            $data = PesananPemasok::query()
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->first();

            if ($data === null) {
                throw new PesananException('Pesanan tidak ditemukan.');
            }

            if ((int) $data->pemasok_id !== (int) $pemasok->id) {
                throw new PesananException('Pesanan ini bukan milik pemasok Anda.');
            }

            if ($data->status !== 'dikonfirmasi') {
                throw new PesananException('Pesanan harus dikonfirmasi sebelum ditandai dikirim.');
            }

            $data->status = 'dikirim';
            $data->save();

            $this->catatJejak(
                $pemasokUser->id,
                'pesanan_pemasok',
                'KIRIM_PESANAN',
                'status=dikonfirmasi',
                'status=dikirim',
                'Pemasok menandai pesanan ' . $data->no_pesanan . ' dikirim'
            );

            return $data;
        });
    }

    private function pemasokMilik(PesananPemasok $pesanan, Pengguna $pemasokUser): Pemasok
    {
        if ($pemasokUser->peran !== 'pemasok' || ! $pemasokUser->aktif) {
            throw new PesananException('Hanya akun pemasok aktif yang boleh mengubah pesanan.');
        }

        $pemasok = $pemasokUser->pemasok;

        if ($pemasok === null) {
            throw new PesananException('Akun pemasok ini belum terhubung ke data pemasok.');
        }

        if ((int) $pesanan->pemasok_id !== (int) $pemasok->id) {
            throw new PesananException('Pesanan ini bukan milik pemasok Anda.');
        }

        return $pemasok;
    }

    private function buatNomorPesanan(): string
    {
        $prefix = 'PSN-' . now()->format('Ymd') . '-';

        for ($percobaan = 0; $percobaan < 20; $percobaan++) {
            $nomor = $prefix . str_pad((string) (PesananPemasok::query()->count() + 1 + $percobaan), 4, '0', STR_PAD_LEFT);

            if (! PesananPemasok::query()->where('no_pesanan', $nomor)->exists()) {
                return $nomor;
            }
        }

        throw new PesananException('Gagal membuat nomor pesanan unik.');
    }

    private function ringkasPesanan(PesananPemasok $pesanan): string
    {
        return 'no_pesanan=' . $pesanan->no_pesanan
            . '; pemasok_id=' . $pesanan->pemasok_id
            . '; kode_barang=' . $pesanan->kode_barang
            . '; jumlah=' . $pesanan->jumlah;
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
