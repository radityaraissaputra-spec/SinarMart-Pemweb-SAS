@extends('layouts.app')

@section('title', 'Shift Kasir')
@section('subtitle', 'Riwayat shift, ringkasan penjualan, dan penutupan kas sesuai data transaksi.')

@section('content')
    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Total Shift</span>
            <strong class="stat-value">{{ number_format($ringkasan['total'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Sedang Berjalan</span>
            <strong class="stat-value">{{ number_format($ringkasan['berjalan'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Sudah Ditutup</span>
            <strong class="stat-value">{{ number_format($ringkasan['tertutup'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('shift.index') }}" class="toolbar-search">
            <input type="search" name="q" value="{{ $kataKunci }}" class="search-input"
                   placeholder="Cari ID shift atau nama kasir..." aria-label="Cari shift">
            <select name="status" class="select-input" aria-label="Filter status shift">
                <option value="semua" @selected($status === 'semua')>Semua status</option>
                <option value="berjalan" @selected($status === 'berjalan')>Berjalan</option>
                <option value="tertutup" @selected($status === 'tertutup')>Sudah ditutup</option>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            @if ($kataKunci !== '' || $status !== 'semua')
                <a href="{{ route('shift.index') }}" class="btn btn-ghost">Reset</a>
            @endif
        </form>
    </div>

    @if ($shift->isEmpty())
        <div class="card empty">
            @if ($kataKunci !== '' || $status !== 'semua')
                Tidak ada shift yang cocok dengan pencarian atau filter.
            @else
                Belum ada data shift.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Shift</th>
                        <th>Kasir</th>
                        <th>Waktu Buka</th>
                        <th>Waktu Tutup</th>
                        <th>Transaksi</th>
                        <th>Penjualan Lunas</th>
                        <th>Selisih</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($shift as $item)
                        <tr>
                            <td><span class="code">#{{ $item->id }}</span></td>
                            <td>{{ $item->kasir?->nama ?? '-' }}</td>
                            <td>{{ $item->waktu_buka?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td>{{ $item->waktu_tutup?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="num">{{ number_format((int) $item->transaksi_count, 0, ',', '.') }}</td>
                            <td class="num">Rp {{ number_format((float) ($item->total_lunas ?? 0), 0, ',', '.') }}</td>
                            <td class="num">
                                @if ($item->selisih === null)
                                    -
                                @else
                                    Rp {{ number_format((float) $item->selisih, 0, ',', '.') }}
                                @endif
                            </td>
                            <td><span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span></td>
                            <td>
                                <a href="{{ route('shift.show', $item) }}" class="btn btn-ghost btn-sm">Rincian</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span class="muted">
                Menampilkan {{ $shift->firstItem() }}&ndash;{{ $shift->lastItem() }}
                dari {{ $shift->total() }} shift
            </span>
            <div class="pager-links">
                @if ($shift->onFirstPage())
                    <span class="pager-disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $shift->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif
                <span>Halaman {{ $shift->currentPage() }} / {{ $shift->lastPage() }}</span>
                @if ($shift->hasMorePages())
                    <a href="{{ $shift->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="pager-disabled">Berikutnya &rsaquo;</span>
                @endif
            </div>
        </div>
    @endif

    <p class="muted small mt-2">
        Penutupan shift memakai prosedur database <span class="code">sp_tutup_shift</span>.
        Rekap yang sudah terkunci tidak dapat diubah; catatan klarifikasi diisi oleh pemilik.
    </p>
@endsection
