@extends('layouts.app')

@section('title', 'Penerimaan Barang')
@section('subtitle', 'Riwayat pengajuan penerimaan dan status verifikasi pemilik.')

@section('content')
    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Total Penerimaan</span>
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
        <form method="GET" action="{{ route('penerimaan.index') }}" class="toolbar-search">
            <input
                type="search"
                name="q"
                value="{{ $kataKunci }}"
                placeholder="Cari nomor faktur atau nama pemasok..."
                class="search-input"
                aria-label="Cari penerimaan"
            >
            <select name="status" class="select-input" aria-label="Filter status verifikasi">
                <option value="semua" @selected($status === 'semua')>Semua status</option>
                <option value="menunggu" @selected($status === 'menunggu')>Menunggu</option>
                <option value="disetujui" @selected($status === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            @if ($kataKunci !== '' || $status !== 'semua')
                <a href="{{ route('penerimaan.index') }}" class="btn btn-ghost">Reset</a>
            @endif
        </form>

        @if (auth()->user()->peran === 'admin_gudang')
            <a href="{{ route('penerimaan.create') }}" class="btn btn-primary">+ Pengajuan Penerimaan</a>
        @endif
    </div>

    @if ($penerimaan->isEmpty())
        <div class="card empty">
            @if ($kataKunci !== '' || $status !== 'semua')
                Tidak ada penerimaan yang cocok dengan pencarian atau filter.
            @else
                Belum ada data penerimaan.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>Tanggal</th>
                        <th>Pemasok</th>
                        <th>Barang</th>
                        <th>Status Verifikasi</th>
                        <th>Pembayaran</th>
                        <th>Dibuat Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($penerimaan as $item)
                        <tr>
                            <td><span class="code">{{ $item->no_faktur }}</span></td>
                            <td>{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $item->pemasok?->nama ?? '-' }}</td>
                            <td>{{ number_format($item->detail_count, 0, ',', '.') }} baris</td>
                            <td>
                                <span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span>
                            </td>
                            <td>
                                {{ $item->labelStatusBayar() }}
                                @if ($item->jatuh_tempo)
                                    <div class="muted small">Jatuh tempo {{ $item->jatuh_tempo->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td>{{ $item->pembuat?->nama ?? '-' }}</td>
                            <td>
                                <a href="{{ route('penerimaan.show', $item) }}" class="btn btn-ghost btn-sm">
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
                Menampilkan {{ $penerimaan->firstItem() }}&ndash;{{ $penerimaan->lastItem() }}
                dari {{ $penerimaan->total() }} penerimaan
            </span>
            <div class="pager-links">
                @if ($penerimaan->onFirstPage())
                    <span class="pager-disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $penerimaan->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif

                <span>Halaman {{ $penerimaan->currentPage() }} / {{ $penerimaan->lastPage() }}</span>

                @if ($penerimaan->hasMorePages())
                    <a href="{{ $penerimaan->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="pager-disabled">Berikutnya &rsaquo;</span>
                @endif
            </div>
        </div>
    @endif

    <p class="muted small mt-2">
        Stok hanya bertambah setelah pemilik menyetujui penerimaan melalui stored procedure
        <span class="code">sp_verifikasi_penerimaan</span>. Penolakan tidak mengubah stok.
    </p>
@endsection
