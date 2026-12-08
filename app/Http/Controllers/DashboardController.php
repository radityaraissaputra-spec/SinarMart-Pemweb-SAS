<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PesananPemasok;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $pengguna = $request->user();

        if ($pengguna->peran === 'pemilik') {
            return view('dashboard.pemilik', $this->dataPemilik($pengguna));
        }

        return view('dashboard.gudang', $this->dataGudang($pengguna));
    }

    private function dataPemilik($pengguna): array
    {
        $awalHari = now()->startOfDay();
        $akhirHari = now()->endOfDay();
        $awalBulan = now()->startOfMonth();
        $akhirBulan = now()->endOfMonth();

        $hariIni = [$awalHari->toDateTimeString(), $akhirHari->toDateTimeString()];
        $bulanIni = [$awalBulan->toDateTimeString(), $akhirBulan->toDateTimeString()];

        $ringkasan = [
            'total_barang' => Barang::count(),
            'barang_aktif' => Barang::where('aktif', true)->count(),
            'stok_menipis' => Barang::where('aktif', true)->menipis()->count(),
            'penjualan_hari_ini' => (float) Transaksi::where('status', 'lunas')
                ->whereBetween('waktu', $hariIni)->sum('total'),
            'transaksi_hari_ini' => Transaksi::whereBetween('waktu', $hariIni)->count(),
            'laba_hari_ini' => $this->labaKotor($hariIni),
            'penjualan_bulan_ini' => (float) Transaksi::where('status', 'lunas')
                ->whereBetween('waktu', $bulanIni)->sum('total'),
            'transaksi_bulan_ini' => Transaksi::whereBetween('waktu', $bulanIni)->count(),
            'laba_bulan_ini' => $this->labaKotor($bulanIni),
            'penerimaan_menunggu' => Penerimaan::where('status_verifikasi', 'menunggu')->count(),
            'retur_menunggu' => Retur::where('status', 'menunggu')->count(),
            'shift_berjalan' => Shift::whereNull('waktu_tutup')->where('terkunci', false)->count(),
            'transaksi_duplikat' => Transaksi::where('status', 'diduga_duplikat')->count(),
            'pemasok' => Pemasok::count(),
            'pesanan_diajukan' => PesananPemasok::where('status', 'diajukan')->count(),
        ];

        $terlaris = DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id', '=', 'detail_transaksi.transaksi_id')
            ->join('barang', 'barang.kode', '=', 'detail_transaksi.kode_barang')
            ->where('transaksi.status', 'lunas')
            ->whereBetween('transaksi.waktu', $bulanIni)
            ->selectRaw('barang.kode, barang.nama, SUM(detail_transaksi.jumlah) as terjual, SUM(detail_transaksi.jumlah * detail_transaksi.harga_satuan) as omzet')
            ->groupBy('barang.kode', 'barang.nama')
            ->orderByDesc('terjual')
            ->limit(5)
            ->get();

        $stokMenipis = Barang::query()
            ->where('aktif', true)
            ->menipis()
            ->orderBy('stok')
            ->limit(8)
            ->get(['kode', 'nama', 'stok', 'stok_minimum', 'satuan']);

        $penerimaanTerbaru = Penerimaan::query()
            ->with('pemasok')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $returTerbaru = Retur::query()
            ->with(['barang', 'transaksi'])
            ->orderByDesc('waktu_pengajuan')
            ->limit(5)
            ->get();

        $transaksiTerbaru = Transaksi::query()
            ->with('shift.kasir')
            ->orderByDesc('waktu')
            ->limit(5)
            ->get();

        return compact(
            'pengguna',
            'ringkasan',
            'terlaris',
            'stokMenipis',
            'penerimaanTerbaru',
            'returTerbaru',
            'transaksiTerbaru'
        );
    }

    private function dataGudang($pengguna): array
    {
        $ringkasan = [
            'total_barang' => Barang::count(),
            'barang_aktif' => Barang::where('aktif', true)->count(),
            'barang_nonaktif' => Barang::where('aktif', false)->count(),
            'stok_menipis' => Barang::where('aktif', true)->menipis()->count(),
            'stok_habis' => Barang::where('aktif', true)->where('stok', 0)->count(),
            'penerimaan_menunggu' => Penerimaan::where('status_verifikasi', 'menunggu')->count(),
            'penerimaan_bulan_ini' => Penerimaan::whereBetween('tanggal', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])->count(),
            'pesanan_diajukan' => PesananPemasok::where('status', 'diajukan')->count(),
            'pesanan_dikirim' => PesananPemasok::where('status', 'dikirim')->count(),
        ];

        $stokMenipis = Barang::query()
            ->where('aktif', true)
            ->menipis()
            ->orderBy('stok')
            ->limit(10)
            ->get(['kode', 'nama', 'stok', 'stok_minimum', 'satuan']);

        $penerimaanTerbaru = Penerimaan::query()
            ->with('pemasok')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $pesananTerbaru = PesananPemasok::query()
            ->with(['pemasok', 'barang'])
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return compact(
            'pengguna',
            'ringkasan',
            'stokMenipis',
            'penerimaanTerbaru',
            'pesananTerbaru'
        );
    }

    private function labaKotor(array $rentang): float
    {
        return (float) DB::table('detail_transaksi')
            ->join('transaksi', 'transaksi.id', '=', 'detail_transaksi.transaksi_id')
            ->where('transaksi.status', 'lunas')
            ->whereBetween('transaksi.waktu', $rentang)
            ->selectRaw('COALESCE(SUM((detail_transaksi.harga_satuan - detail_transaksi.harga_beli) * detail_transaksi.jumlah), 0) as laba')
            ->value('laba');
    }
}
