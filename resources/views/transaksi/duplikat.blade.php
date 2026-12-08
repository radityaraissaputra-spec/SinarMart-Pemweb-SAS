@extends('layouts.app')

@section('title', 'Transaksi Diduga Duplikat')
@section('subtitle', 'Daftar transaksi yang ditandai oleh proses sinkronisasi PBTG. Data tidak diubah dari web.')

@section('content')
    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Total Ditandai</span>
            <strong class="stat-value stat-danger">{{ number_format($total, 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('transaksi.duplikat') }}" class="toolbar-search">
            <input type="search" name="q" value="{{ $kataKunci }}" class="search-input"
                   placeholder="Cari nomor transaksi atau nama kasir..." aria-label="Cari transaksi duplikat">
            <button type="submit" class="btn btn-primary">Cari</button>
            @if ($kataKunci !== '')
                <a href="{{ route('transaksi.duplikat') }}" class="btn btn-ghost">Reset</a>
            @endif
        </form>
    </div>

    <div class="alert alert-warning">
        Status <strong>diduga_duplikat</strong> berasal dari kolom <span class="code">transaksi.status</span>.
        Aplikasi web hanya menampilkan penanda dan alasan yang dapat dibuktikan dari data; transaksi lunas
        tidak diubah atau dihapus dari halaman ini.
    </div>

    @if ($transaksi->isEmpty())
        <div class="card empty">
            @if ($kataKunci !== '')
                Tidak ada transaksi diduga duplikat yang cocok dengan pencarian.
            @else
                Tidak ada transaksi yang ditandai diduga duplikat.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Kasir</th>
                        <th>Shift</th>
                        <th>Nilai</th>
                        <th>Status</th>
                        <th>Alasan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksi as $item)
                        <tr>
                            <td><span class="code">{{ $item->no_transaksi }}</span></td>
                            <td>{{ $item->waktu?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td>{{ $item->shift?->kasir?->nama ?? '-' }}</td>
                            <td>#{{ $item->shift_id }}</td>
                            <td class="num">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                            <td><span class="badge badge-warn">{{ $item->labelStatus() }}</span></td>
                            <td class="small">{{ $alasan[$item->id] ?? '-' }}</td>
                            <td>
                                <a href="{{ route('transaksi.duplikat.show', $item) }}" class="btn btn-ghost btn-sm">
                                    Rincian
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span class="muted">
                Menampilkan {{ $transaksi->firstItem() }}&ndash;{{ $transaksi->lastItem() }}
                dari {{ $transaksi->total() }} transaksi
            </span>
            <div class="pager-links">
                @if ($transaksi->onFirstPage())
                    <span class="pager-disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $transaksi->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif
                <span>Halaman {{ $transaksi->currentPage() }} / {{ $transaksi->lastPage() }}</span>
                @if ($transaksi->hasMorePages())
                    <a href="{{ $transaksi->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="pager-disabled">Berikutnya &rsaquo;</span>
                @endif
            </div>
        </div>
    @endif
@endsection
