@extends('layouts.app')

@section('title', 'Pesanan Pemasok')
@section('subtitle', 'Pesanan restok dari admin gudang dan status konfirmasi pemasok.')

@section('content')
    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Total Pesanan</span>
            <strong class="stat-value">{{ number_format($ringkasan['total'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Diajukan</span>
            <strong class="stat-value">{{ number_format($ringkasan['diajukan'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Dikonfirmasi</span>
            <strong class="stat-value">{{ number_format($ringkasan['dikonfirmasi'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Dikirim</span>
            <strong class="stat-value">{{ number_format($ringkasan['dikirim'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('pesanan.index') }}" class="toolbar-search">
            <input type="search" name="q" value="{{ $kataKunci }}" class="search-input"
                   placeholder="Cari nomor pesanan, pemasok, atau barang..." aria-label="Cari pesanan">
            <select name="status" class="select-input" aria-label="Filter status pesanan">
                <option value="semua" @selected($status === 'semua')>Semua status</option>
                <option value="diajukan" @selected($status === 'diajukan')>Diajukan</option>
                <option value="dikonfirmasi" @selected($status === 'dikonfirmasi')>Dikonfirmasi</option>
                <option value="dikirim" @selected($status === 'dikirim')>Dikirim</option>
                <option value="diterima" @selected($status === 'diterima')>Diterima</option>
                <option value="dibatalkan" @selected($status === 'dibatalkan')>Dibatalkan</option>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            @if ($kataKunci !== '' || $status !== 'semua')
                <a href="{{ route('pesanan.index') }}" class="btn btn-ghost">Reset</a>
            @endif
        </form>

        @if (auth()->user()->peran === 'admin_gudang')
            <a href="{{ route('pesanan.create') }}" class="btn btn-primary">+ Buat Pesanan</a>
        @endif
    </div>

    @if ($pesanan->isEmpty())
        <div class="card empty">
            @if ($kataKunci !== '' || $status !== 'semua')
                Tidak ada pesanan yang cocok dengan pencarian atau filter.
            @else
                Belum ada pesanan pemasok.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Tanggal</th>
                        <th>Pemasok</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Dibuat Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pesanan as $item)
                        <tr>
                            <td><span class="code">{{ $item->no_pesanan }}</span></td>
                            <td>{{ $item->tanggal_pesan?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td>{{ $item->pemasok?->nama ?? '-' }}</td>
                            <td>
                                <strong>{{ $item->barang?->nama ?? $item->kode_barang }}</strong>
                                <div class="muted small">{{ $item->kode_barang }}</div>
                            </td>
                            <td class="num">{{ number_format((int) $item->jumlah, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span></td>
                            <td>{{ $item->pembuat?->nama ?? '-' }}</td>
                            <td>
                                <a href="{{ route('pesanan.show', $item) }}" class="btn btn-ghost btn-sm">Rincian</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span class="muted">
                Menampilkan {{ $pesanan->firstItem() }}&ndash;{{ $pesanan->lastItem() }}
                dari {{ $pesanan->total() }} pesanan
            </span>
            <div class="pager-links">
                @if ($pesanan->onFirstPage())
                    <span class="pager-disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $pesanan->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif
                <span>Halaman {{ $pesanan->currentPage() }} / {{ $pesanan->lastPage() }}</span>
                @if ($pesanan->hasMorePages())
                    <a href="{{ $pesanan->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="pager-disabled">Berikutnya &rsaquo;</span>
                @endif
            </div>
        </div>
    @endif
@endsection
