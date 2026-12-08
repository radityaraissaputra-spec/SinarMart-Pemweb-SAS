<?php

namespace App\Http\Controllers\Pemasok;

use App\Exceptions\PesananException;
use App\Http\Controllers\Controller;
use App\Models\PesananPemasok;
use App\Services\PesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Diisi oleh middleware EnsurePemasokLinked, bukan dari input pengguna.
        $pemasok = $request->attributes->get('pemasok');

        $penerimaan = DB::table('penerimaan')
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('tanggal')
            ->limit(10)
            ->get();

        $detailPenerimaan = DB::table('detail_penerimaan')
            ->join('barang', 'barang.kode', '=', 'detail_penerimaan.kode_barang')
            ->whereIn('detail_penerimaan.penerimaan_id', $penerimaan->pluck('id')->all())
            ->select(
                'detail_penerimaan.penerimaan_id',
                'detail_penerimaan.kode_barang',
                'detail_penerimaan.jumlah_faktur',
                'detail_penerimaan.jumlah_baik',
                'detail_penerimaan.jumlah_rusak',
                'barang.nama',
                'barang.satuan',
                'barang.harga_beli'
            )
            ->get()
            ->groupBy('penerimaan_id');

        $pesanan = PesananPemasok::query()
            ->with('barang')
            ->where('pemasok_id', $pemasok->id)
            ->orderByDesc('tanggal_pesan')
            ->limit(20)
            ->get();

        $ringkasan = [
            'penerimaan' => DB::table('penerimaan')->where('pemasok_id', $pemasok->id)->count(),
            'penerimaan_menunggu' => DB::table('penerimaan')
                ->where('pemasok_id', $pemasok->id)
                ->where('status_verifikasi', 'menunggu')
                ->count(),
            'pesanan' => $pesanan->count(),
            'pesanan_diajukan' => $pesanan->where('status', 'diajukan')->count(),
            'nilai_utang' => (float) $penerimaan
                ->where('status_bayar', 'utang')
                ->sum(fn ($row) => $detailPenerimaan->get($row->id, collect())
                    ->sum(fn ($detail) => (int) $detail->jumlah_faktur * (float) $detail->harga_beli)),
        ];

        return view('pemasok.portal', compact(
            'pemasok',
            'penerimaan',
            'detailPenerimaan',
            'pesanan',
            'ringkasan'
        ));
    }

    public function konfirmasi(
        Request $request,
        PesananPemasok $pesanan,
        PesananService $service
    ): RedirectResponse {
        try {
            $service->konfirmasi($pesanan, $request->user());
        } catch (PesananException $exception) {
            return back()->withErrors(['pesanan' => $exception->getMessage()]);
        }

        return back()->with('status', 'Pesanan ' . $pesanan->no_pesanan . ' dikonfirmasi.');
    }

    public function kirim(
        Request $request,
        PesananPemasok $pesanan,
        PesananService $service
    ): RedirectResponse {
        try {
            $service->kirim($pesanan, $request->user());
        } catch (PesananException $exception) {
            return back()->withErrors(['pesanan' => $exception->getMessage()]);
        }

        return back()->with('status', 'Pesanan ' . $pesanan->no_pesanan . ' ditandai dikirim.');
    }
}
