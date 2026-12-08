<?php

namespace App\Http\Controllers;

use App\Exceptions\VerifikasiPenerimaanException;
use App\Http\Requests\Penerimaan\StorePenerimaanRequest;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Services\PenerimaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenerimaanController extends Controller
{
    public function __construct(private readonly PenerimaanService $service)
    {
    }

    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');

        $query = Penerimaan::query()
            ->with(['pemasok', 'pembuat'])
            ->withCount('detail')
            ->cari($kataKunci);

        if (in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $query->where('status_verifikasi', $status);
        } else {
            $status = 'semua';
        }

        $penerimaan = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $ringkasan = [
            'total' => Penerimaan::count(),
            'menunggu' => Penerimaan::where('status_verifikasi', 'menunggu')->count(),
            'disetujui' => Penerimaan::where('status_verifikasi', 'disetujui')->count(),
            'ditolak' => Penerimaan::where('status_verifikasi', 'ditolak')->count(),
        ];

        return view('penerimaan.index', compact('penerimaan', 'ringkasan', 'kataKunci', 'status'));
    }

    public function create(): View
    {
        $pemasok = Pemasok::query()->orderBy('nama')->get();
        $barang = Barang::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['kode', 'nama', 'satuan', 'stok']);

        return view('penerimaan.create', compact('pemasok', 'barang'));
    }

    public function store(StorePenerimaanRequest $request): RedirectResponse
    {
        $penerimaan = $this->service->buatPengajuan(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('penerimaan.show', $penerimaan)
            ->with(
                'status',
                'Pengajuan penerimaan ' . $penerimaan->no_faktur
                . ' berhasil dibuat dan menunggu verifikasi pemilik.'
            );
    }

    public function show(Penerimaan $penerimaan): View
    {
        $penerimaan->load([
            'pemasok',
            'pembuat',
            'verifikator',
            'detail.barang',
        ]);

        $totalBaik = $penerimaan->detail->sum('jumlah_baik');
        $totalRusak = $penerimaan->detail->sum('jumlah_rusak');
        $totalFaktur = $penerimaan->detail->sum('jumlah_faktur');

        return view('penerimaan.show', compact(
            'penerimaan',
            'totalBaik',
            'totalRusak',
            'totalFaktur'
        ));
    }

    public function verifikasi(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
        ], [
            'keputusan.required' => 'Pilih keputusan verifikasi.',
            'keputusan.in' => 'Keputusan verifikasi tidak valid.',
        ]);

        if ($penerimaan->sudahDiverifikasi()) {
            return back()->withErrors([
                'verifikasi' => 'Penerimaan ini sudah diverifikasi sebelumnya.',
            ]);
        }

        $setuju = $validated['keputusan'] === 'setuju';

        try {
            $penerimaan = $this->service->verifikasi(
                $penerimaan,
                $request->user(),
                $setuju
            );
        } catch (VerifikasiPenerimaanException $exception) {
            return back()->withErrors([
                'verifikasi' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('penerimaan.show', $penerimaan)
            ->with(
                'status',
                $setuju
                    ? 'Penerimaan ' . $penerimaan->no_faktur . ' disetujui. Stok barang baik sudah ditambahkan oleh prosedur database.'
                    : 'Penerimaan ' . $penerimaan->no_faktur . ' ditolak. Stok tidak berubah.'
            );
    }
}
