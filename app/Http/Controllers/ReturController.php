<?php

namespace App\Http\Controllers;

use App\Exceptions\ReturException;
use App\Http\Requests\Retur\StoreReturRequest;
use App\Models\Retur;
use App\Models\Transaksi;
use App\Services\ReturService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReturController extends Controller
{
    public function __construct(private readonly ReturService $service)
    {
    }

    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $kataKunci = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');

        $query = Retur::query()
            ->with(['transaksi.shift.kasir', 'barang', 'verifikator'])
            ->cari($kataKunci);

        if ($pengguna->peran === 'kasir') {
            $query->whereHas('transaksi.shift', function ($shift) use ($pengguna) {
                $shift->where('kasir_id', $pengguna->id);
            });
        }

        if (in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'semua';
        }

        $retur = $query
            ->orderByDesc('waktu_pengajuan')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $ringkasanQuery = Retur::query();

        if ($pengguna->peran === 'kasir') {
            $ringkasanQuery->whereHas('transaksi.shift', function ($shift) use ($pengguna) {
                $shift->where('kasir_id', $pengguna->id);
            });
        }

        $ringkasan = [
            'total' => (clone $ringkasanQuery)->count(),
            'menunggu' => (clone $ringkasanQuery)->where('status', 'menunggu')->count(),
            'disetujui' => (clone $ringkasanQuery)->where('status', 'disetujui')->count(),
            'ditolak' => (clone $ringkasanQuery)->where('status', 'ditolak')->count(),
        ];

        return view('retur.index', compact('retur', 'ringkasan', 'kataKunci', 'status'));
    }

    public function create(Request $request): View
    {
        $pengguna = $request->user();

        $transaksi = Transaksi::query()
            ->with(['shift', 'detail.barang'])
            ->whereHas('shift', function ($shift) use ($pengguna) {
                $shift->where('kasir_id', $pengguna->id);
            })
            ->where('waktu', '>=', now()->subDays(2))
            ->orderByDesc('waktu')
            ->get();

        $idTransaksi = $transaksi->pluck('id')->all();

        $disetujui = Retur::query()
            ->whereIn('transaksi_id', $idTransaksi)
            ->where('status', 'disetujui')
            ->selectRaw('transaksi_id, kode_barang, SUM(jumlah) as total')
            ->groupBy('transaksi_id', 'kode_barang')
            ->get()
            ->keyBy(fn (Retur $row) => $row->transaksi_id . '|' . $row->kode_barang);

        $menunggu = Retur::query()
            ->whereIn('transaksi_id', $idTransaksi)
            ->where('status', 'menunggu')
            ->get()
            ->keyBy(fn (Retur $row) => $row->transaksi_id . '|' . $row->kode_barang);

        $pilihanTransaksi = $transaksi
            ->map(function (Transaksi $item) use ($disetujui, $menunggu) {
                $daftarBarang = $item->detail
                    ->map(function ($detail) use ($item, $disetujui, $menunggu) {
                        $kunci = $item->id . '|' . $detail->kode_barang;
                        $terpakai = (int) ($disetujui->get($kunci)?->total ?? 0);
                        $sisa = max(0, (int) $detail->jumlah - $terpakai);

                        return [
                            'kode' => $detail->kode_barang,
                            'nama' => $detail->barang?->nama ?? $detail->kode_barang,
                            'satuan' => $detail->barang?->satuan ?? '',
                            'jumlah' => (int) $detail->jumlah,
                            'sisa' => $sisa,
                            'menunggu' => $menunggu->has($kunci),
                        ];
                    })
                    ->filter(fn (array $baris) => $baris['sisa'] > 0)
                    ->values()
                    ->all();

                return [
                    'id' => $item->id,
                    'no_transaksi' => $item->no_transaksi,
                    'waktu' => $item->waktu?->format('d/m/Y H:i') ?? '-',
                    'total' => (float) $item->total,
                    'items' => $daftarBarang,
                ];
            })
            ->filter(fn (array $item) => count($item['items']) > 0)
            ->values();

        return view('retur.create', compact('pilihanTransaksi'));
    }

    public function store(StoreReturRequest $request): RedirectResponse
    {
        try {
            $retur = $this->service->ajukan($request->validated(), $request->user());
        } catch (ReturException $exception) {
            return back()
                ->withInput()
                ->withErrors(['retur' => $exception->getMessage()]);
        }

        return redirect()
            ->route('retur.show', $retur)
            ->with(
                'status',
                'Pengajuan retur ' . $retur->no_retur . ' berhasil dibuat dan menunggu verifikasi pemilik.'
            );
    }

    public function show(Request $request, Retur $retur): View
    {
        $retur->load(['transaksi.shift.kasir', 'barang', 'verifikator']);

        $pengguna = $request->user();

        if ($pengguna->peran === 'kasir'
            && (int) ($retur->transaksi?->shift?->kasir_id ?? 0) !== (int) $pengguna->id) {
            abort(404);
        }

        $detail = $retur->transaksi?->detail()
            ->where('kode_barang', $retur->kode_barang)
            ->first();

        $jumlahBeli = (int) ($detail?->jumlah ?? 0);
        $sisaSaatIni = $this->service->sisaYangBolehDiretur(
            (int) $retur->transaksi_id,
            $retur->kode_barang,
            $jumlahBeli
        );

        $riwayat = Retur::query()
            ->with(['barang', 'verifikator'])
            ->where('transaksi_id', $retur->transaksi_id)
            ->orderByDesc('waktu_pengajuan')
            ->orderByDesc('id')
            ->get();

        $jejak = DB::table('jejak_perubahan')
            ->where('alasan', 'like', '%' . $retur->no_retur . '%')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('retur.show', compact(
            'retur',
            'detail',
            'jumlahBeli',
            'sisaSaatIni',
            'riwayat',
            'jejak'
        ));
    }

    public function verifikasi(Request $request, Retur $retur): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
        ], [
            'keputusan.required' => 'Pilih keputusan verifikasi.',
            'keputusan.in' => 'Keputusan verifikasi tidak valid.',
        ]);

        if ($retur->sudahDiverifikasi()) {
            return back()->withErrors([
                'verifikasi' => 'Retur ini sudah diverifikasi sebelumnya.',
            ]);
        }

        $setuju = $validated['keputusan'] === 'setuju';

        try {
            $retur = $this->service->verifikasi($retur, $request->user(), $setuju);
        } catch (ReturException $exception) {
            return back()->withErrors([
                'verifikasi' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('retur.show', $retur)
            ->with(
                'status',
                $setuju
                    ? 'Retur ' . $retur->no_retur . ' disetujui.'
                        . ($retur->layak_jual
                            ? ' Stok bertambah karena barang dinyatakan layak dijual.'
                            : ' Stok tidak berubah karena barang tidak layak dijual.')
                    : 'Retur ' . $retur->no_retur . ' ditolak. Stok tidak berubah.'
            );
    }
}
