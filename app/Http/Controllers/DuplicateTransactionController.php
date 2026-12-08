<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DuplicateTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $kataKunci = trim((string) $request->query('q', ''));

        $query = Transaksi::query()
            ->with(['shift.kasir', 'detail'])
            ->where('status', 'diduga_duplikat');

        if ($pengguna->peran === 'kasir') {
            $query->whereHas('shift', function ($shift) use ($pengguna) {
                $shift->where('kasir_id', $pengguna->id);
            });
        }

        if ($kataKunci !== '') {
            $like = '%' . $kataKunci . '%';
            $query->where(function ($q) use ($like) {
                $q->where('no_transaksi', 'like', $like)
                    ->orWhereHas('shift.kasir', function ($kasir) use ($like) {
                        $kasir->where('nama', 'like', $like);
                    });
            });
        }

        $transaksi = $query
            ->orderByDesc('waktu')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $alasan = [];

        foreach ($transaksi as $item) {
            $alasan[$item->id] = $this->alasanDuplikat($item);
        }

        $total = Transaksi::query()
            ->when($pengguna->peran === 'kasir', function ($q) use ($pengguna) {
                $q->whereHas('shift', fn ($shift) => $shift->where('kasir_id', $pengguna->id));
            })
            ->where('status', 'diduga_duplikat')
            ->count();

        return view('transaksi.duplikat', compact('transaksi', 'alasan', 'kataKunci', 'total'));
    }

    public function show(Request $request, Transaksi $transaksi): View
    {
        $pengguna = $request->user();

        if ($pengguna->peran === 'kasir'
            && (int) ($transaksi->shift?->kasir_id ?? 0) !== (int) $pengguna->id) {
            abort(404);
        }

        $transaksi->load(['shift.kasir', 'detail.barang', 'retur']);

        $kembar = $this->cariKembaran($transaksi);

        return view('transaksi.duplikat_show', [
            'transaksi' => $transaksi,
            'kembar' => $kembar,
            'alasan' => $this->alasanDuplikat($transaksi, $kembar),
        ]);
    }

    private function alasanDuplikat(Transaksi $transaksi, ?Transaksi $kembar = null): string
    {
        $kembar ??= $this->cariKembaran($transaksi);

        if ($kembar !== null) {
            $selisih = abs($transaksi->waktu->diffInMinutes($kembar->waktu));

            return 'Total dan rincian barang sama dengan ' . $kembar->no_transaksi
                . ', waktu berbeda ' . $selisih . ' menit, kasir dan shift sama.';
        }

        if ($transaksi->kunci_idempoten === null) {
            return 'Ditandai diduga duplikat oleh proses sinkronisasi PBTG: transaksi tanpa kunci idempoten. '
                . 'Tidak ada transaksi pembanding identik yang masih tersimpan saat ini.';
        }

        return 'Ditandai diduga duplikat oleh proses sinkronisasi PBTG. '
            . 'Tidak ada transaksi pembanding identik yang masih tersimpan saat ini.';
    }

    private function cariKembaran(Transaksi $transaksi): ?Transaksi
    {
        $sidikJari = $transaksi->sidikJariDetail();

        $kandidat = Transaksi::query()
            ->with('detail')
            ->whereKeyNot($transaksi->id)
            ->where('shift_id', $transaksi->shift_id)
            ->where('total', $transaksi->total)
            ->whereBetween('waktu', [
                $transaksi->waktu->copy()->subMinutes(10),
                $transaksi->waktu->copy()->addMinutes(10),
            ])
            ->orderBy('waktu')
            ->get();

        return $kandidat->first(fn (Transaksi $item) => $item->sidikJariDetail() === $sidikJari);
    }
}
