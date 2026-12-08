<?php

namespace App\Http\Controllers;

use App\Exceptions\ShiftException;
use App\Models\Shift;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(private readonly ShiftService $service)
    {
    }

    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $kataKunci = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');

        $query = Shift::query()
            ->with('kasir')
            ->withCount('transaksi')
            ->withSum(['transaksi as total_lunas' => function ($q) {
                $q->where('status', 'lunas');
            }], 'total');

        if ($pengguna->peran === 'kasir') {
            $query->where('kasir_id', $pengguna->id);
        }

        if ($kataKunci !== '') {
            $like = '%' . $kataKunci . '%';
            $query->where(function ($q) use ($like) {
                $q->where('id', 'like', $like)
                    ->orWhereHas('kasir', function ($kasir) use ($like) {
                        $kasir->where('nama', 'like', $like)
                            ->orWhere('username', 'like', $like);
                    });
            });
        }

        if ($status === 'berjalan') {
            $query->whereNull('waktu_tutup')->where('terkunci', false);
        } elseif ($status === 'tertutup') {
            $query->where(function ($q) {
                $q->whereNotNull('waktu_tutup')->orWhere('terkunci', true);
            });
        } else {
            $status = 'semua';
        }

        $shift = $query
            ->orderByDesc('waktu_buka')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $ringkasanQuery = Shift::query();

        if ($pengguna->peran === 'kasir') {
            $ringkasanQuery->where('kasir_id', $pengguna->id);
        }

        $ringkasan = [
            'total' => (clone $ringkasanQuery)->count(),
            'berjalan' => (clone $ringkasanQuery)->whereNull('waktu_tutup')->where('terkunci', false)->count(),
            'tertutup' => (clone $ringkasanQuery)->where(function ($q) {
                $q->whereNotNull('waktu_tutup')->orWhere('terkunci', true);
            })->count(),
        ];

        return view('shift.index', compact('shift', 'ringkasan', 'kataKunci', 'status'));
    }

    public function show(Request $request, Shift $shift): View
    {
        $this->pastikanBolehLihat($request, $shift);

        $shift->load([
            'kasir',
            'transaksi' => fn ($q) => $q->orderByDesc('waktu'),
            'transaksi.detail.barang',
        ]);

        $ringkasan = $this->service->ringkasan($shift);

        $jejak = DB::table('jejak_perubahan')
            ->where('tabel', 'shift')
            ->where(function ($q) use ($shift) {
                $q->where('alasan', 'like', '%shift #' . $shift->id . '%')
                    ->orWhere('nilai_baru', 'like', '%shift #' . $shift->id . '%');
            })
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('shift.show', compact('shift', 'ringkasan', 'jejak'));
    }

    public function tutup(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'uang_fisik' => ['required', 'numeric', 'min:0'],
            'catatan_klarifikasi' => ['nullable', 'string', 'max:1000'],
        ], [
            'uang_fisik.required' => 'Uang fisik wajib diisi.',
            'uang_fisik.numeric' => 'Uang fisik harus berupa angka.',
            'uang_fisik.min' => 'Uang fisik tidak boleh negatif.',
        ]);

        try {
            $shift = $this->service->tutup(
                $shift,
                $request->user(),
                (float) $validated['uang_fisik'],
                $validated['catatan_klarifikasi'] ?? null
            );
        } catch (ShiftException $exception) {
            return back()->withInput()->withErrors(['shift' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shift.show', $shift)
            ->with('status', 'Shift #' . $shift->id . ' berhasil ditutup dan terkunci.');
    }

    public function klarifikasi(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_klarifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $shift = $this->service->klarifikasi(
                $shift,
                $request->user(),
                $validated['catatan_klarifikasi'] ?? null
            );
        } catch (ShiftException $exception) {
            return back()->withInput()->withErrors(['shift' => $exception->getMessage()]);
        }

        return redirect()
            ->route('shift.show', $shift)
            ->with('status', 'Catatan klarifikasi shift #' . $shift->id . ' diperbarui.');
    }

    private function pastikanBolehLihat(Request $request, Shift $shift): void
    {
        $pengguna = $request->user();

        if ($pengguna->peran === 'kasir' && (int) $shift->kasir_id !== (int) $pengguna->id) {
            abort(404);
        }
    }
}
