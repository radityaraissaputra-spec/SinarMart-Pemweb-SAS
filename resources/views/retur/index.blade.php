@extends('layouts.app')

@section('title', 'Retur Barang')
@section('subtitle', 'Pengajuan retur dari transaksi kasir dan status verifikasinya.')

@section('content')
    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Total Retur</span>
            <strong class="stat-value">{{ number_format($ringkasan['total'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Menunggu Verifikasi</span>
            <strong class="stat-value">{{ number_format($ringkasan['menunggu'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Disetujui</span>
            <strong class="stat-value">{{ number_format($ringkasan['disetujui'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Ditolak</span>
            <strong class="stat-value stat-danger">{{ number_format($ringkasan['ditolak'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('retur.index') }}" class="toolbar-search">
            <input
                type="search"
                name="q"
                value="{{ $kataKunci }}"
                placeholder="Cari no. retur, no. transaksi, atau barang..."
                class="search-input"
                aria-label="Cari retur"
            >
            <select name="status" class="select-input" aria-label="Filter status retur">
                <option value="semua" @selected($status === 'semua')>Semua status</option>
                <option value="menunggu" @selected($status === 'menunggu')>Menunggu</option>
                <option value="disetujui" @selected($status === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            @if ($kataKunci !== '' || $status !== 'semua')
                <a href="{{ route('retur.index') }}" class="btn btn-ghost">Reset</a>
            @endif
        </form>

        @if (auth()->user()->peran === 'kasir')
            <a href="{{ route('retur.create') }}" class="btn btn-primary">+ Ajukan Retur</a>
        @endif
    </div>

    @if ($retur->isEmpty())
        <div class="card empty">
            @if ($kataKunci !== '' || $status !== 'semua')
                Tidak ada retur yang cocok dengan pencarian atau filter.
            @else
                Belum ada data retur.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No. Retur</th>
                        <th>Tanggal</th>
                        <th>Transaksi</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Tindakan</th>
                        <th>Layak Jual</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($retur as $item)
                        <tr>
                            <td><span class="code">{{ $item->no_retur }}</span></td>
                            <td>{{ $item->waktu_pengajuan?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td>
                                <span class="code">{{ $item->transaksi?->no_transaksi ?? '-' }}</span>
                                <div class="muted small">
                                    Kasir: {{ $item->transaksi?->shift?->kasir?->nama ?? '-' }}
                                </div>
                            </td>
                            <td>
                                <strong>{{ $item->barang?->nama ?? $item->kode_barang }}</strong>
                                <div class="muted small">{{ $item->kode_barang }}</div>
                            </td>
                            <td class="num">{{ number_format($item->jumlah, 0, ',', '.') }}</td>
                            <td>{{ $item->labelTindakan() }}</td>
                            <td>
                                @if ($item->layak_jual)
                                    <span class="badge badge-ok">Layak</span>
                                @else
                                    <span class="badge">Tidak layak</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span>
                            </td>
                            <td>
                                <a href="{{ route('retur.show', $item) }}" class="btn btn-ghost btn-sm">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span class="muted">
                Menampilkan {{ $retur->firstItem() }}&ndash;{{ $retur->lastItem() }}
                dari {{ $retur->total() }} retur
            </span>
            <div class="pager-links">
                @if ($retur->onFirstPage())
                    <span class="pager-disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $retur->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif

                <span>Halaman {{ $retur->currentPage() }} / {{ $retur->lastPage() }}</span>

                @if ($retur->hasMorePages())
                    <a href="{{ $retur->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="pager-disabled">Berikutnya &rsaquo;</span>
                @endif
            </div>
        </div>
    @endif

    <p class="muted small mt-2">
        Stok hanya bertambah jika pemilik menyetujui retur dan barang dinyatakan masih layak dijual.
        Barang yang tidak layak jual tetap dicatat pada riwayat retur tanpa menambah stok.
    </p>
@endsection
