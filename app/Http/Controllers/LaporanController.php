<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaporanController extends Controller
{
    private const JENIS = [
        'ringkasan',
        'barang',
        'stok',
        'penerimaan',
        'retur',
        'transaksi',
        'shift',
        'pemasok',
    ];

    public function index(Request $request): View
    {
        $jenis = (string) $request->query('jenis', 'ringkasan');

        if (! in_array($jenis, self::JENIS, true)) {
            $jenis = 'ringkasan';
        }

        $dari = (string) $request->query('dari', now()->startOfMonth()->toDateString());
        $sampai = (string) $request->query('sampai', now()->toDateString());
        $kataKunci = trim((string) $request->query('q', ''));

        try {
            $mulai = Carbon::parse($dari)->startOfDay();
            $akhir = Carbon::parse($sampai)->endOfDay();
        } catch (\Throwable) {
            $mulai = now()->startOfMonth()->startOfDay();
            $akhir = now()->endOfDay();
            $dari = $mulai->toDateString();
            $sampai = $akhir->toDateString();
        }

        if ($mulai->greaterThan($akhir)) {
            [$mulai, $akhir] = [$akhir->copy()->startOfDay(), $mulai->copy()->endOfDay()];
            [$dari, $sampai] = [$mulai->toDateString(), $akhir->toDateString()];
        }

        $judul = match ($jenis) {
            'barang' => 'Laporan Data Barang',
            'stok' => 'Laporan Stok',
            'penerimaan' => 'Laporan Penerimaan',
            'retur' => 'Laporan Retur',
            'transaksi' => 'Laporan Transaksi Penjualan',
            'shift' => 'Laporan Shift',
            'pemasok' => 'Laporan Pemasok',
            default => 'Ringkasan Laporan',
        };

        [$data, $ringkasan] = $this->bangunLaporan($jenis, $mulai, $akhir, $kataKunci);

        return view('laporan.index', compact(
            'jenis',
            'judul',
            'dari',
            'sampai',
            'kataKunci',
            'data',
            'ringkasan'
        ));
    }

    private function bangunLaporan(string $jenis, Carbon $mulai, Carbon $akhir, string $kataKunci): array
    {
        $waktu = [$mulai->toDateTimeString(), $akhir->toDateTimeString()];
        $tanggal = [$mulai->toDateString(), $akhir->toDateString()];

        return match ($jenis) {
            'barang' => $this->laporanBarang($kataKunci),
            'stok' => $this->laporanStok($kataKunci),
            'penerimaan' => $this->laporanPenerimaan($tanggal, $kataKunci),
            'retur' => $this->laporanRetur($waktu, $kataKunci),
            'transaksi' => $this->laporanTransaksi($waktu, $kataKunci),
            'shift' => $this->laporanShift($waktu, $kataKunci),
            'pemasok' => $this->laporanPemasok($kataKunci),
            default => $this->ringkasan($waktu, $tanggal),
        };
    }

    private function ringkasan(array $waktu, array $tanggal): array
    {
        $transaksi = Transaksi::query()
            ->where('status', 'lunas')
            ->whereBetween('waktu', $waktu);

        $totalPenjualan = (float) (clone $transaksi)->sum('total');
        $jumlahTransaksi = (clone $transaksi)->count();

        $labaKotor = (float) DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id', '=', 'detail_transaksi.transaksi_id')
            ->where('transaksi.status', 'lunas')
            ->whereBetween('transaksi.waktu', $waktu)
            ->selectRaw('COALESCE(SUM((detail_transaksi.harga_satuan - detail_transaksi.harga_beli) * detail_transaksi.jumlah), 0) as laba')
            ->value('laba');

        $terlaris = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id', '=', 'detail_transaksi.transaksi_id')
            ->join('barang', 'barang.kode', '=', 'detail_transaksi.kode_barang')
            ->where('transaksi.status', 'lunas')
            ->whereBetween('transaksi.waktu', $waktu)
            ->selectRaw('barang.kode, barang.nama, SUM(detail_transaksi.jumlah) as terjual, SUM(detail_transaksi.jumlah * detail_transaksi.harga_satuan) as omzet')
            ->groupBy('barang.kode', 'barang.nama')
            ->orderByDesc('terjual')
            ->limit(5)
            ->get();

        $stokMenipis = Barang::query()
            ->where('aktif', true)
            ->menipis()
            ->orderBy('stok')
            ->get(['kode', 'nama', 'stok', 'stok_minimum', 'satuan']);

        return [[[
            'total_penjualan' => $totalPenjualan,
            'jumlah_transaksi' => $jumlahTransaksi,
            'laba_kotor' => $labaKotor,
            'terlaris' => $terlaris,
            'stok_menipis' => $stokMenipis,
            'penerimaan_menunggu' => Penerimaan::where('status_verifikasi', 'menunggu')
                ->whereDate('tanggal', '>=', $tanggal[0])
                ->whereDate('tanggal', '<=', $tanggal[1])->count(),
            'retur_menunggu' => Retur::where('status', 'menunggu')
                ->whereBetween('waktu_pengajuan', $waktu)->count(),
            'shift_berjalan' => Shift::whereNull('waktu_tutup')->where('terkunci', false)->count(),
            'transaksi_duplikat' => Transaksi::where('status', 'diduga_duplikat')
                ->whereBetween('waktu', $waktu)->count(),
        ]], []];
    }

    private function laporanBarang(string $kataKunci): array
    {
        $data = Barang::query()
            ->cari($kataKunci)
            ->orderBy('kode')
            ->get();

        return [$data, [
            'total' => $data->count(),
            'aktif' => $data->where('aktif', true)->count(),
            'nonaktif' => $data->where('aktif', false)->count(),
            'nilai_stok' => (float) $data->sum(fn (Barang $barang) => $barang->stok * (float) $barang->harga_beli),
        ]];
    }

    private function laporanStok(string $kataKunci): array
    {
        $data = Barang::query()
            ->cari($kataKunci)
            ->orderBy('stok')
            ->get();

        return [$data, [
            'total' => $data->count(),
            'habis' => $data->where('stok', 0)->count(),
            'menipis' => $data->filter(fn (Barang $barang) => $barang->stokMenipis())->count(),
            'nilai_stok' => (float) $data->sum(fn (Barang $barang) => $barang->stok * (float) $barang->harga_beli),
        ]];
    }

    private function laporanPenerimaan(array $tanggal, string $kataKunci): array
    {
        $data = Penerimaan::query()
            ->with(['pemasok', 'detail.barang'])
            ->whereDate('tanggal', '>=', $tanggal[0])
            ->whereDate('tanggal', '<=', $tanggal[1])
            ->cari($kataKunci)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return [$data, [
            'total' => $data->count(),
            'menunggu' => $data->where('status_verifikasi', 'menunggu')->count(),
            'disetujui' => $data->where('status_verifikasi', 'disetujui')->count(),
            'nilai' => (float) $data->sum(function (Penerimaan $penerimaan) {
                return $penerimaan->detail->sum(
                    fn ($detail) => (int) $detail->jumlah_faktur * (float) ($detail->barang?->harga_beli ?? 0)
                );
            }),
        ]];
    }

    private function laporanRetur(array $waktu, string $kataKunci): array
    {
        $data = Retur::query()
            ->with(['transaksi.shift.kasir', 'barang', 'verifikator'])
            ->whereBetween('waktu_pengajuan', $waktu)
            ->cari($kataKunci)
            ->orderByDesc('waktu_pengajuan')
            ->orderByDesc('id')
            ->get();

        return [$data, [
            'total' => $data->count(),
            'menunggu' => $data->where('status', 'menunggu')->count(),
            'disetujui' => $data->where('status', 'disetujui')->count(),
            'ditolak' => $data->where('status', 'ditolak')->count(),
        ]];
    }

    private function laporanTransaksi(array $waktu, string $kataKunci): array
    {
        $data = Transaksi::query()
            ->with(['shift.kasir', 'detail'])
            ->whereBetween('waktu', $waktu)
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $like = '%' . $kataKunci . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('no_transaksi', 'like', $like)
                        ->orWhereHas('shift.kasir', fn ($kasir) => $kasir->where('nama', 'like', $like));
                });
            })
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->get();

        $lunas = $data->where('status', 'lunas');

        $laba = (float) DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id', '=', 'detail_transaksi.transaksi_id')
            ->where('transaksi.status', 'lunas')
            ->whereBetween('transaksi.waktu', $waktu)
            ->selectRaw('COALESCE(SUM((detail_transaksi.harga_satuan - detail_transaksi.harga_beli) * detail_transaksi.jumlah), 0) as laba')
            ->value('laba');

        return [$data, [
            'total' => $data->count(),
            'lunas' => $lunas->count(),
            'duplikat' => $data->where('status', 'diduga_duplikat')->count(),
            'penjualan' => (float) $lunas->sum('total'),
            'laba' => $laba,
        ]];
    }

    private function laporanShift(array $waktu, string $kataKunci): array
    {
        $data = Shift::query()
            ->with('kasir')
            ->withCount('transaksi')
            ->withSum(['transaksi as total_lunas' => fn ($q) => $q->where('status', 'lunas')], 'total')
            ->whereBetween('waktu_buka', $waktu)
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $like = '%' . $kataKunci . '%';
                $query->whereHas('kasir', fn ($kasir) => $kasir->where('nama', 'like', $like));
            })
            ->orderByDesc('waktu_buka')
            ->get();

        return [$data, [
            'total' => $data->count(),
            'berjalan' => $data->whereNull('waktu_tutup')->where('terkunci', false)->count(),
            'penjualan' => (float) $data->sum('total_lunas'),
            'selisih' => (float) $data->sum(fn (Shift $shift) => (float) ($shift->selisih ?? 0)),
        ]];
    }

    private function laporanPemasok(string $kataKunci): array
    {
        $data = Pemasok::query()
            ->withCount(['penerimaan', 'pesanan'])
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $like = '%' . $kataKunci . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('nama', 'like', $like)
                        ->orWhere('kontak', 'like', $like);
                });
            })
            ->orderBy('nama')
            ->get();

        return [$data, [
            'total' => $data->count(),
            'tertaut' => $data->whereNotNull('pengguna_id')->count(),
            'penerimaan' => (int) $data->sum('penerimaan_count'),
            'pesanan' => (int) $data->sum('pesanan_count'),
        ]];
    }
}
