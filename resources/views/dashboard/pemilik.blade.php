@extends('layouts.app')

@section('title', 'Dashboard Pemilik')
@section('subtitle', 'Ringkasan operasional dan kontrol penuh SinarMart.')

@section('content')
    <section class="card hero">
        <h2>Selamat datang, {{ $pengguna->nama }}</h2>
        <p>
            Anda masuk sebagai <strong>Pemilik</strong>. Seluruh angka di bawah dihitung dari basis data
            SinarMart: penjualan, laba kotor, stok, penerimaan, retur, shift, dan pemasok.
        </p>
        <span class="pill">Peran: Pemilik</span>
    </section>

    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Penjualan Hari Ini</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['penjualan_hari_ini'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Transaksi Hari Ini</span>
            <strong class="stat-value">{{ number_format($ringkasan['transaksi_hari_ini'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Laba Kotor Hari Ini</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['laba_hari_ini'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Penjualan Bulan Ini</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['penjualan_bulan_ini'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Laba Kotor Bulan Ini</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['laba_bulan_ini'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Stok Menipis</span>
            <strong class="stat-value stat-danger">{{ number_format($ringkasan['stok_menipis'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Penerimaan Menunggu</span>
            <strong class="stat-value">{{ number_format($ringkasan['penerimaan_menunggu'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Retur Menunggu</span>
            <strong class="stat-value">{{ number_format($ringkasan['retur_menunggu'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Shift Berjalan</span>
            <strong class="stat-value">{{ number_format($ringkasan['shift_berjalan'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Transaksi Duplikat</span>
            <strong class="stat-value stat-danger">{{ number_format($ringkasan['transaksi_duplikat'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Pemasok</span>
            <strong class="stat-value">{{ number_format($ringkasan['pemasok'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Pesanan Diajukan</span>
            <strong class="stat-value">{{ number_format($ringkasan['pesanan_diajukan'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="grid mt-2">
        <section class="card">
            <h3>Barang Terlaris Bulan Ini</h3>
            @if ($terlaris->isEmpty())
                <p class="muted">Belum ada penjualan lunas bulan ini.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Barang</th><th>Terjual</th><th>Omzet</th></tr></thead>
                        <tbody>
                            @foreach ($terlaris as $baris)
                                <tr>
                                    <td>{{ $baris->nama }} <span class="muted small">({{ $baris->kode }})</span></td>
                                    <td class="num">{{ number_format((int) $baris->terjual, 0, ',', '.') }}</td>
                                    <td class="num">Rp {{ number_format((float) $baris->omzet, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <h3>Stok di Bawah Minimum</h3>
            @if ($stokMenipis->isEmpty())
                <p class="muted">Semua barang aktif berada pada atau di atas stok minimum.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Barang</th><th>Stok</th><th>Min.</th></tr></thead>
                        <tbody>
                            @foreach ($stokMenipis as $baris)
                                <tr>
                                    <td>{{ $baris->nama }} <span class="muted small">({{ $baris->kode }})</span></td>
                                    <td class="num">{{ $baris->stok }} {{ $baris->satuan }}</td>
                                    <td class="num">{{ $baris->stok_minimum }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="mt-2"><a href="{{ route('barang.index') }}" class="pill pill-muted">Buka Data Barang</a></p>
        </section>
    </div>

    <div class="grid mt-2">
        <section class="card">
            <h3>Penerimaan Terbaru</h3>
            @if ($penerimaanTerbaru->isEmpty())
                <p class="muted">Belum ada penerimaan.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Faktur</th><th>Pemasok</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($penerimaanTerbaru as $item)
                                <tr>
                                    <td><a href="{{ route('penerimaan.show', $item) }}" class="code">{{ $item->no_faktur }}</a></td>
                                    <td>{{ $item->pemasok?->nama ?? '-' }}</td>
                                    <td><span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="mt-2"><a href="{{ route('penerimaan.index') }}" class="pill pill-muted">Buka Penerimaan</a></p>
        </section>

        <section class="card">
            <h3>Retur Terbaru</h3>
            @if ($returTerbaru->isEmpty())
                <p class="muted">Belum ada retur.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Retur</th><th>Barang</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($returTerbaru as $item)
                                <tr>
                                    <td><a href="{{ route('retur.show', $item) }}" class="code">{{ $item->no_retur }}</a></td>
                                    <td>{{ $item->barang?->nama ?? $item->kode_barang }}</td>
                                    <td><span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="mt-2"><a href="{{ route('retur.index') }}" class="pill pill-muted">Buka Retur</a></p>
        </section>
    </div>

    <div class="grid mt-2">
        <section class="card">
            <h3>Transaksi Terbaru</h3>
            @if ($transaksiTerbaru->isEmpty())
                <p class="muted">Belum ada transaksi.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>No.</th><th>Kasir</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($transaksiTerbaru as $item)
                                <tr>
                                    <td class="code">{{ $item->no_transaksi }}</td>
                                    <td>{{ $item->shift?->kasir?->nama ?? '-' }}</td>
                                    <td class="num">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge {{ $item->didugaDuplikat() ? 'badge-warn' : 'badge-ok' }}">
                                            {{ $item->labelStatus() }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="form-actions mt-2">
                <a href="{{ route('transaksi.duplikat') }}" class="btn btn-ghost">Transaksi Duplikat</a>
                <a href="{{ route('shift.index') }}" class="btn btn-ghost">Data Shift</a>
            </div>
        </section>

        <section class="card">
            <h3>Akses Cepat</h3>
            <p>Modul pengelolaan dan pemantauan yang sudah tersedia:</p>
            <div class="form-actions">
                <a href="{{ route('barang.index') }}" class="btn btn-ghost">Data Barang</a>
                <a href="{{ route('penerimaan.index') }}" class="btn btn-ghost">Penerimaan</a>
                <a href="{{ route('retur.index') }}" class="btn btn-ghost">Retur</a>
                <a href="{{ route('pesanan.index') }}" class="btn btn-ghost">Pesanan</a>
                <a href="{{ route('pembayaran.index') }}" class="btn btn-ghost">Pembayaran</a>
                <a href="{{ route('laporan.index') }}" class="btn btn-primary">Laporan</a>
            </div>
        </section>
    </div>

    <p class="muted mt-2">
        Transaksi penjualan tetap dilakukan melalui aplikasi desktop PBTG. Aplikasi web ini tidak menyediakan POS penjualan.
    </p>
@endsection
