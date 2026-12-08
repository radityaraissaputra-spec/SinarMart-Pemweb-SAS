<?php

namespace App\Http\Controllers;

use App\Exceptions\PembayaranException;
use App\Models\Penerimaan;
use App\Services\PembayaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function __construct(private readonly PembayaranService $service)
    {
    }

    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');

        $base = Penerimaan::query()
            ->with('pemasok')
            ->select('penerimaan.*')
            ->selectSub(function ($sub) {
                $sub->from('detail_penerimaan')
                    ->join('barang', 'barang.kode', '=', 'detail_penerimaan.kode_barang')
                    ->whereColumn('detail_penerimaan.penerimaan_id', 'penerimaan.id')
                    ->selectRaw('COALESCE(SUM(detail_penerimaan.jumlah_faktur * barang.harga_beli), 0)');
            }, 'nilai_estimasi');

        if ($kataKunci !== '') {
            $like = '%' . $kataKunci . '%';
            $base->where(function ($q) use ($like) {
                $q->where('no_faktur', 'like', $like)
                    ->orWhereHas('pemasok', fn ($pemasok) => $pemasok->where('nama', 'like', $like));
            });
        }

        if (in_array($status, ['utang', 'lunas', 'tunai'], true)) {
            $base->where('status_bayar', $status);
        } elseif ($status === 'terlambat') {
            $base->where('status_bayar', 'utang')
                ->whereNotNull('jatuh_tempo')
                ->whereDate('jatuh_tempo', '<', now()->toDateString());
        } else {
            $status = 'semua';
        }

        $pembayaran = (clone $base)
            ->orderByRaw("CASE WHEN status_bayar = 'utang' THEN 0 ELSE 1 END")
            ->orderBy('jatuh_tempo')
            ->orderByDesc('tanggal')
            ->paginate(10)
            ->withQueryString();

        $semua = (clone $base)->get();

        $ringkasan = [
            'total' => $semua->count(),
            'utang' => $semua->where('status_bayar', 'utang')->count(),
            'lunas' => $semua->where('status_bayar', 'lunas')->count(),
            'nilai_utang' => (float) $semua->where('status_bayar', 'utang')->sum('nilai_estimasi'),
            'nilai_lunas' => (float) $semua->where('status_bayar', 'lunas')->sum('nilai_estimasi'),
            'terlambat' => $semua->filter(function ($row) {
                return $row->status_bayar === 'utang'
                    && $row->jatuh_tempo !== null
                    && $row->jatuh_tempo->lt(now()->startOfDay());
            })->count(),
        ];

        return view('pembayaran.index', compact(
            'pembayaran',
            'ringkasan',
            'kataKunci',
            'status'
        ));
    }

    public function lunas(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        try {
            $penerimaan = $this->service->tandaiLunas($penerimaan, $request->user());
        } catch (PembayaranException $exception) {
            return back()->withErrors(['pembayaran' => $exception->getMessage()]);
        }

        return redirect()
            ->route('pembayaran.index')
            ->with('status', 'Faktur ' . $penerimaan->no_faktur . ' ditandai lunas.');
    }
}
