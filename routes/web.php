<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DuplicateTransactionController;
use App\Http\Controllers\Kasir\InfoController as KasirInfoController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Pemasok\PortalController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\PesananPemasokController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->to(Auth::user()->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('role:pemilik,admin_gudang')
        ->name('dashboard');

    Route::middleware('role:pemilik,admin_gudang')->group(function () {
        Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
        Route::get('/barang/tambah', [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/{kode}/edit', [BarangController::class, 'edit'])->name('barang.edit');
        Route::put('/barang/{kode}', [BarangController::class, 'update'])->name('barang.update');
        Route::patch('/barang/{kode}/status', [BarangController::class, 'status'])->name('barang.status');
    });

    Route::middleware('role:pemilik,admin_gudang')->group(function () {
        Route::get('/penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');
        Route::get('/penerimaan/{penerimaan}', [PenerimaanController::class, 'show'])
            ->whereNumber('penerimaan')
            ->name('penerimaan.show');
    });

    Route::middleware('role:admin_gudang')->group(function () {
        Route::get('/penerimaan/tambah', [PenerimaanController::class, 'create'])->name('penerimaan.create');
        Route::post('/penerimaan', [PenerimaanController::class, 'store'])->name('penerimaan.store');
    });

    Route::post('/penerimaan/{penerimaan}/verifikasi', [PenerimaanController::class, 'verifikasi'])
        ->middleware('role:pemilik')
        ->whereNumber('penerimaan')
        ->name('penerimaan.verifikasi');

    Route::middleware('role:kasir')->group(function () {
        Route::get('/retur/tambah', [ReturController::class, 'create'])->name('retur.create');
        Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
    });

    Route::middleware('role:pemilik,admin_gudang,kasir')->group(function () {
        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::get('/retur/{retur}', [ReturController::class, 'show'])
            ->whereNumber('retur')
            ->name('retur.show');
    });

    Route::post('/retur/{retur}/verifikasi', [ReturController::class, 'verifikasi'])
        ->middleware('role:pemilik')
        ->whereNumber('retur')
        ->name('retur.verifikasi');

    Route::middleware('role:pemilik,admin_gudang')->group(function () {
        Route::get('/pesanan', [PesananPemasokController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{pesanan}', [PesananPemasokController::class, 'show'])
            ->whereNumber('pesanan')
            ->name('pesanan.show');
    });

    Route::middleware('role:admin_gudang')->group(function () {
        Route::get('/pesanan/tambah', [PesananPemasokController::class, 'create'])->name('pesanan.create');
        Route::post('/pesanan', [PesananPemasokController::class, 'store'])->name('pesanan.store');
    });

    Route::middleware('role:pemilik,admin_gudang,kasir')->group(function () {
        Route::get('/transaksi/duplikat', [DuplicateTransactionController::class, 'index'])
            ->name('transaksi.duplikat');
        Route::get('/transaksi/duplikat/{transaksi}', [DuplicateTransactionController::class, 'show'])
            ->whereNumber('transaksi')
            ->name('transaksi.duplikat.show');
    });

    Route::middleware('role:pemilik,kasir')->group(function () {
        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
        Route::get('/shift/{shift}', [ShiftController::class, 'show'])
            ->whereNumber('shift')
            ->name('shift.show');
    });

    Route::post('/shift/{shift}/tutup', [ShiftController::class, 'tutup'])
        ->middleware('role:kasir')
        ->whereNumber('shift')
        ->name('shift.tutup');

    Route::post('/shift/{shift}/klarifikasi', [ShiftController::class, 'klarifikasi'])
        ->middleware('role:pemilik')
        ->whereNumber('shift')
        ->name('shift.klarifikasi');

    Route::middleware('role:pemilik')->group(function () {
        Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran/{penerimaan}/lunas', [PembayaranController::class, 'lunas'])
            ->whereNumber('penerimaan')
            ->name('pembayaran.lunas');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    });

    Route::get('/kasir', KasirInfoController::class)
        ->middleware('role:kasir')
        ->name('kasir');

    Route::get('/portal', PortalController::class)
        ->middleware(['role:pemasok', 'pemasok.tertaut'])
        ->name('portal');

    Route::post('/portal/pesanan/{pesanan}/konfirmasi', [PortalController::class, 'konfirmasi'])
        ->middleware(['role:pemasok', 'pemasok.tertaut'])
        ->whereNumber('pesanan')
        ->name('portal.pesanan.konfirmasi');

    Route::post('/portal/pesanan/{pesanan}/kirim', [PortalController::class, 'kirim'])
        ->middleware(['role:pemasok', 'pemasok.tertaut'])
        ->whereNumber('pesanan')
        ->name('portal.pesanan.kirim');
});
