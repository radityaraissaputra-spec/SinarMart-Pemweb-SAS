@extends('layouts.app')

@section('title', 'Data Barang')
@section('subtitle', 'Kelola data barang, harga, stok minimum, dan status aktif.')

@section('content')
    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Total Barang</span>
            <strong class="stat-value">{{ number_format($ringkasan['total'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Barang Aktif</span>
            <strong class="stat-value">{{ number_format($ringkasan['aktif'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Barang Nonaktif</span>
            <strong class="stat-value">{{ number_format($ringkasan['nonaktif'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Stok Menipis</span>
            <strong class="stat-value stat-danger">{{ number_format($ringkasan['menipis'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('barang.index') }}" class="toolbar-search">
            <input
                type="search"
                name="q"
                value="{{ $kataKunci }}"
                placeholder="Cari kode, nama, kategori, atau satuan..."
                class="search-input"
                aria-label="Cari barang"
            >
            <select name="status" class="select-input" aria-label="Filter status">
                <option value="semua" @selected($status === 'semua')>Semua status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                <option value="menipis" @selected($status === 'menipis')>Stok menipis</option>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            @if ($kataKunci !== '' || $status !== 'semua')
                <a href="{{ route('barang.index') }}" class="btn btn-ghost">Reset</a>
            @endif
        </form>

        <a href="{{ route('barang.create') }}" class="btn btn-primary">+ Tambah Barang</a>
    </div>

    @if ($barang->isEmpty())
        <div class="card empty">
            @if ($kataKunci !== '' || $status !== 'semua')
                Tidak ada barang yang cocok dengan pencarian atau filter.
            @else
                Belum ada data barang.
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Barang</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Stok</th>
                        <th>Status Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($barang as $item)
                        <tr>
                            <td><span class="code">{{ $item->kode }}</span></td>
                            <td>
                                <strong>{{ $item->nama }}</strong>
                                <div class="muted small">{{ $item->kategori }} &middot; {{ $item->satuan }}</div>
                            </td>
                            <td class="num">Rp {{ number_format((float) $item->harga_beli, 0, ',', '.') }}</td>
                            <td class="num">Rp {{ number_format((float) $item->harga_jual, 0, ',', '.') }}</td>
                            <td>
                                <strong>{{ number_format($item->stok, 0, ',', '.') }}</strong>
                                <div class="muted small">min. {{ number_format($item->stok_minimum, 0, ',', '.') }}</div>
                            </td>
                            <td>
                                @if ($item->stokMenipis())
                                    <span class="badge badge-danger">Stok menipis</span>
                                @else
                                    <span class="badge badge-ok">Stok aman</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->aktif)
                                    <span class="badge badge-ok">Aktif</span>
                                @else
                                    <span class="badge">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('barang.edit', $item->kode) }}" class="btn btn-ghost btn-sm">
                                        Ubah
                                    </a>
                                    <form method="POST" action="{{ route('barang.status', $item->kode) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="aktif" value="{{ $item->aktif ? 0 : 1 }}">
                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $item->aktif ? 'btn-danger-ghost' : 'btn-ghost' }}"
                                        >
                                            {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span class="muted">
                Menampilkan {{ $barang->firstItem() }}&ndash;{{ $barang->lastItem() }}
                dari {{ $barang->total() }} barang
            </span>
            <div class="pager-links">
                @if ($barang->onFirstPage())
                    <span class="pager-disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $barang->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                @endif

                <span>Halaman {{ $barang->currentPage() }} / {{ $barang->lastPage() }}</span>

                @if ($barang->hasMorePages())
                    <a href="{{ $barang->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                @else
                    <span class="pager-disabled">Berikutnya &rsaquo;</span>
                @endif
            </div>
        </div>
    @endif

    <p class="muted small mt-2">
        Stok hanya berubah melalui penerimaan barang yang diverifikasi atau aplikasi desktop PBTG.
        Menonaktifkan barang tidak menghapus datanya.
    </p>
@endsection
