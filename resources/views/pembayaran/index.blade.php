@extends('layouts.app')

@section('title', 'Pembayaran Pemasok')
@section('subtitle', 'Status tunai, utang, dan lunas per faktur penerimaan beserta jatuh tempo.')

@section('content')
    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Faktur Ditampilkan</span>
            <strong class="stat-value">{{ number_format($ringkasan['total'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Utang</span>
            <strong class="stat-value">{{ number_format($ringkasan['utang'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Lunas</span>
            <strong class="stat-value">{{ number_format($ringkasan['lunas'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Lewat Jatuh Tempo</span>
            <strong class="stat-value stat-danger">{{ number_format($ringkasan['terlambat'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Nilai Utang (estimasi)</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['nilai_utang'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Nilai Lunas (estimasi)</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['nilai_lunas'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('pembayaran.index') }}" class="toolbar-search">
            <input type="search" name="q" value="{{ $kataKunci }}" class="search-input"
                   placeholder="Cari nomor faktur atau pemasok..." aria-label="Cari pembayaran">
            <select name="status" class="select-input" aria-label="Filter status pembayaran">
                <option value="semua" @selected($status === 'semua')>Semua status</option>
                <option value="utang" @selected($status === 'utang')>Utang</option>
                <option value="lunas" @selected($status === 'lunas')>Lunas</option>
                <option value="tunai" @selected($status === 'tunai')>Tunai</option>
                <option value="terlambat" @selected($status === 'terlambat')>Lewat jatuh tempo</option>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            @if ($kataKunci !== '' || $status !== 'semua')
                <a href="{{ route('pembayaran.index') }}" class="btn btn-ghost">Reset</a>
            @endif
        </form>
    </div>

    @if ($pembayaran->isEmpty())
        <div class="card empty">
            @if ($kataKunci !== '' || $status !== 'semua')
                Tidak ada pembayaran yang cocok dengan pencarian atau filter.
            @else
                Belum ada data pembayaran penerimaan.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>Pemasok</th>
                        <th>Tanggal</th>
                        <th>Status Bayar</th>
                        <th>Jatuh Tempo</th>
                        <th>Dibayar Pada</th>
                        <th>Nilai (estimasi)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pembayaran as $item)
                        @php
                            $statusBayar = $item->status_bayar;
                            $terlambat = $statusBayar === 'utang'
                                && $item->jatuh_tempo !== null
                                && $item->jatuh_tempo->lt(now()->startOfDay());
                        @endphp
                        <tr>
                            <td><span class="code">{{ $item->no_faktur }}</span></td>
                            <td>{{ $item->pemasok?->nama ?? '-' }}</td>
                            <td>{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                            <td>
                                @if ($statusBayar === 'lunas')
                                    <span class="badge badge-ok">Lunas</span>
                                @elseif ($statusBayar === 'utang')
                                    <span class="badge {{ $terlambat ? 'badge-danger' : 'badge-warn' }}">
                                        {{ $terlambat ? 'Utang (terlambat)' : 'Utang' }}
                                    </span>
                                @elseif ($statusBayar === 'tunai')
                                    <span class="badge">Tunai</span>
                                @else
                                    <span class="badge">Belum diisi</span>
                                @endif
                            </td>
                            <td>
                                {{ $item->jatuh_tempo?->format('d/m/Y') ?? '-' }}
                                @if ($terlambat)
                                    <div class="muted small">Sudah lewat</div>
                                @endif
                            </td>
                            <td>{{ $item->dibayar_pada?->format('d/m/Y') ?? '-' }}</td>
                            <td class="num">Rp {{ number_format((float) $item->nilai_estimasi, 0, ',', '.') }}</td>
                            <td>
                                @if ($statusBayar === 'utang')
                                    <form method="POST" action="{{ route('pembayaran.lunas', $item) }}"
                                          onsubmit="return confirm('Tandai faktur ini lunas? Perubahan akan dicatat pada jejak perubahan.');">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">Tandai Lunas</button>
                                    </form>
                                @else
                                    <span class="muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span class="muted">
                Menampilkan {{ $pembayaran->firstItem() }}&ndash;{{ $pembayaran->lastItem() }}
                dari {{ $pembayaran->total() }} faktur
            </span>
            <div class="pager-links">
                @if ($pembayaran->onFirstPage())
                    <span class="pager-disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $pembayaran->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif
                <span>Halaman {{ $pembayaran->currentPage() }} / {{ $pembayaran->lastPage() }}</span>
                @if ($pembayaran->hasMorePages())
                    <a href="{{ $pembayaran->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="pager-disabled">Berikutnya &rsaquo;</span>
                @endif
            </div>
        </div>
    @endif

    <p class="muted small mt-2">
        Nilai faktur dihitung dari <span class="code">jumlah_faktur &times; harga_beli barang saat ini</span>
        karena tabel detail penerimaan tidak menyimpan harga per baris. Angka ini bersifat estimasi.
        Perubahan utang menjadi lunas dicatat pada <span class="code">jejak_perubahan</span>.
    </p>
@endsection
