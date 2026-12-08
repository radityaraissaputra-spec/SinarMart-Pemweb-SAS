<?php

namespace App\Http\Controllers;

use App\Exceptions\PesananException;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\PesananPemasok;
use App\Services\PesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesananPemasokController extends Controller
{
    public function __construct(private readonly PesananService $service)
    {
    }

    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');

        $query = PesananPemasok::query()
            ->with(['pemasok', 'barang', 'pembuat'])
            ->cari($kataKunci);

        if (in_array($status, ['diajukan', 'dikonfirmasi', 'dikirim', 'diterima', 'dibatalkan'], true)) {
            $query->where('status', $status);
        } else {
            $status = 'semua';
        }

        $pesanan = $query
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $ringkasan = [
            'total' => PesananPemasok::count(),
            'diajukan' => PesananPemasok::where('status', 'diajukan')->count(),
            'dikonfirmasi' => PesananPemasok::where('status', 'dikonfirmasi')->count(),
            'dikirim' => PesananPemasok::where('status', 'dikirim')->count(),
        ];

        return view('pesanan.index', compact('pesanan', 'ringkasan', 'kataKunci', 'status'));
    }

    public function create(): View
    {
        $pemasok = Pemasok::query()->orderBy('nama')->get();
        $barang = Barang::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['kode', 'nama', 'satuan', 'stok', 'stok_minimum']);

        return view('pesanan.create', compact('pemasok', 'barang'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pemasok_id' => ['required', 'integer', 'exists:pemasok,id'],
            'kode_barang' => ['required', 'string', 'exists:barang,kode'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'pemasok_id.required' => 'Pemasok wajib dipilih.',
            'pemasok_id.exists' => 'Pemasok tidak ditemukan.',
            'kode_barang.required' => 'Barang wajib dipilih.',
            'kode_barang.exists' => 'Barang tidak ditemukan.',
            'jumlah.required' => 'Jumlah pesanan wajib diisi.',
            'jumlah.integer' => 'Jumlah pesanan harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah pesanan minimal 1.',
        ]);

        try {
            $pesanan = $this->service->buat($validated, $request->user());
        } catch (PesananException $exception) {
            return back()->withInput()->withErrors(['pesanan' => $exception->getMessage()]);
        }

        return redirect()
            ->route('pesanan.show', $pesanan)
            ->with('status', 'Pesanan ' . $pesanan->no_pesanan . ' berhasil dibuat.');
    }

    public function show(PesananPemasok $pesanan): View
    {
        $pesanan->load(['pemasok', 'barang', 'pembuat', 'konfirmator']);

        return view('pesanan.show', compact('pesanan'));
    }
}
