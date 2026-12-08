<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\ShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InfoController extends Controller
{
    public function __invoke(Request $request): View
    {
        $kasirId = $request->user()->id;

        $shifts = DB::table('shift')
            ->where('kasir_id', $kasirId)
            ->orderByDesc('waktu_buka')
            ->limit(10)
            ->get();

        // Ringkasan baca-saja; hanya transaksi pada shift milik kasir ini.
        $ringkasan = DB::table('transaksi')
            ->join('shift', 'transaksi.shift_id', '=', 'shift.id')
            ->where('shift.kasir_id', $kasirId)
            ->whereDate('transaksi.waktu', today())
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(transaksi.total), 0) as total')
            ->first();

        $transaksi = DB::table('transaksi')
            ->join('shift', 'transaksi.shift_id', '=', 'shift.id')
            ->where('shift.kasir_id', $kasirId)
            ->orderByDesc('transaksi.waktu')
            ->limit(10)
            ->select(
                'transaksi.no_transaksi',
                'transaksi.waktu',
                'transaksi.total',
                'transaksi.metode_bayar',
                'transaksi.status',
            )
            ->get();

        $shiftAktif = Shift::query()
            ->where('kasir_id', $kasirId)
            ->whereNull('waktu_tutup')
            ->where('terkunci', false)
            ->first();

        $ringkasanShift = $shiftAktif !== null
            ? app(ShiftService::class)->ringkasan($shiftAktif)
            : null;

        $duplikat = Transaksi::query()
            ->where('status', 'diduga_duplikat')
            ->whereHas('shift', fn ($shift) => $shift->where('kasir_id', $kasirId))
            ->count();

        return view('kasir.info', compact(
            'shifts',
            'ringkasan',
            'transaksi',
            'shiftAktif',
            'ringkasanShift',
            'duplikat'
        ));
    }
}
