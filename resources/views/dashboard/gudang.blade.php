@extends('layouts.app')

@section('title', 'Dashboard Admin Gudang')
@section('subtitle', 'Ringkasan stok, penerimaan, dan pesanan pemasok.')

@section('content')
    <section class="card hero">
        <h2>Selamat datang, {{ $pengguna->nama }}</h2>
        <p>
            Anda masuk sebagai <strong>Admin Gudang</strong>. Anda dapat mengelola barang, penerimaan,
            dan pesanan pemasok. Verifikasi penerimaan, persetujuan retur, dan laporan keuangan
            merupakan hak pemilik.
        </p>
        <span class="pill">Peran: Admin Gudang</span>
    </section>

    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Total Barang</span>
            <strong class="stat-value">{{ number_format($ringkasan['total_barang'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Barang Aktif</span>
            <strong class="stat-value">{{ number_format($ringkasan['barang_aktif'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Barang Nonaktif</span>
            <strong class="stat-value">{{ number_format($ringkasan['barang_nonaktif'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Stok Menipis</span>
            <strong class="stat-value stat-danger">{{ number_format($ringkasan['stok_menipis'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Stok Habis</span>
            <strong class="stat-value stat-danger">{{ number_format($ringkasan['stok_habis'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Penerimaan Menunggu</span>
            <strong class="stat-value">{{ number_format($ringkasan['penerimaan_menunggu'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Penerimaan Bulan Ini</span>
            <strong class="stat-value">{{ number_format($ringkasan['penerimaan_bulan_ini'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Pesanan Diajukan</span>
            <strong class="stat-value">{{ number_format($ringkasan['pesanan_diajukan'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Pesanan Dikirim</span>
            <strong class="stat-value">{{ number_format($ringkasan['pesanan_dikirim'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="grid mt-2">
        <section class="card">
            <h3>Barang Perlu Dipesan</h3>
            @if ($stokMenipis->isEmpty())
                <p class="muted">Tidak ada barang aktif dengan stok di bawah minimum.</p>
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
            <div class="form-actions mt-2">
                <a href="{{ route('barang.index') }}" class="btn btn-ghost">Data Barang</a>
                <a href="{{ route('pesanan.create') }}" class="btn btn-primary">Buat Pesanan</a>
            </div>
        </section>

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
            <div class="form-actions mt-2">
                <a href="{{ route('penerimaan.index') }}" class="btn btn-ghost">Buka Penerimaan</a>
                <a href="{{ route('penerimaan.create') }}" class="btn btn-primary">+ Pengajuan</a>
            </div>
        </section>
    </div>

    <div class="grid mt-2">
        <section class="card">
            <h3>Pesanan Terbaru</h3>
            @if ($pesananTerbaru->isEmpty())
                <p class="muted">Belum ada pesanan pemasok.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>No.</th><th>Pemasok</th><th>Barang</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($pesananTerbaru as $item)
                                <tr>
                                    <td><a href="{{ route('pesanan.show', $item) }}" class="code">{{ $item->no_pesanan }}</a></td>
                                    <td>{{ $item->pemasok?->nama ?? '-' }}</td>
                                    <td>{{ $item->barang?->nama ?? $item->kode_barang }}</td>
                                    <td><span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="mt-2"><a href="{{ route('pesanan.index') }}" class="pill pill-muted">Buka Pesanan</a></p>
        </section>

        <section class="card">
            <h3>Retur</h3>
            <p>Pantau pengajuan retur dari kasir. Persetujuan retur merupakan hak pemilik.</p>
            <a href="{{ route('retur.index') }}" class="pill pill-muted">Buka Retur</a>
        </section>
    </div>

    <div class="alert alert-warning mt-2">
        Stok tidak boleh diubah secara manual dari web. Stok hanya berubah melalui prosedur verifikasi
        penerimaan, persetujuan retur yang layak dijual, atau melalui aplikasi desktop PBTG.
    </div>
@endsection
