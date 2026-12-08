@extends('layouts.app')

@section('title', 'Info Kasir')
@section('subtitle', 'Informasi aplikasi POS desktop, shift Anda, dan riwayat transaksi.')

@section('content')
    <section class="card hero">
        <h2>Transaksi POS melalui aplikasi desktop PBTG</h2>
        <p>
            Aplikasi web SinarMart tidak menyediakan transaksi penjualan. Semua transaksi kasir
            dilakukan melalui aplikasi desktop PBTG. Halaman ini menampilkan ringkasan shift,
            riwayat transaksi, retur, dan penanda duplikat milik akun Anda.
        </p>
        <span class="pill">Peran: Kasir</span>
    </section>

    @if ($shiftAktif !== null && $ringkasanShift !== null)
        <section class="card">
            <h3>Shift Aktif #{{ $shiftAktif->id }}</h3>
            <p class="muted small">
                Dibuka {{ $shiftAktif->waktu_buka?->format('d/m/Y H:i') ?? '-' }}.
                Uang seharusnya = modal awal + penjualan tunai.
            </p>
            <div class="grid stats-grid">
                <article class="card stat">
                    <span class="stat-label">Modal Awal</span>
                    <strong class="stat-value">Rp {{ number_format((float) $shiftAktif->modal_awal, 0, ',', '.') }}</strong>
                </article>
                <article class="card stat">
                    <span class="stat-label">Penjualan Tunai</span>
                    <strong class="stat-value">Rp {{ number_format($ringkasanShift['penjualan_tunai'], 0, ',', '.') }}</strong>
                </article>
                <article class="card stat">
                    <span class="stat-label">Total Penjualan</span>
                    <strong class="stat-value">Rp {{ number_format($ringkasanShift['total_penjualan'], 0, ',', '.') }}</strong>
                </article>
                <article class="card stat">
                    <span class="stat-label">Uang Seharusnya</span>
                    <strong class="stat-value">Rp {{ number_format($ringkasanShift['uang_seharusnya'], 0, ',', '.') }}</strong>
                </article>
            </div>
            <div class="form-actions mt-2">
                <a href="{{ route('shift.show', $shiftAktif) }}" class="btn btn-primary">Rincian &amp; Tutup Shift</a>
            </div>
        </section>
    @else
        <div class="alert alert-warning">
            Tidak ada shift terbuka milik akun ini. Buka shift melalui aplikasi desktop PBTG sebelum bertransaksi.
        </div>
    @endif

    <div class="grid stats-grid mt-2">
        <article class="card stat">
            <span class="stat-label">Transaksi Hari Ini</span>
            <strong class="stat-value">{{ number_format((int) $ringkasan->jumlah, 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Penjualan Hari Ini</span>
            <strong class="stat-value">Rp {{ number_format((float) $ringkasan->total, 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Transaksi Duplikat</span>
            <strong class="stat-value stat-danger">{{ number_format($duplikat, 0, ',', '.') }}</strong>
        </article>
    </div>

    <div class="form-actions">
        <a href="{{ route('retur.create') }}" class="btn btn-primary">Ajukan Retur Barang</a>
        <a href="{{ route('retur.index') }}" class="btn btn-ghost">Riwayat Retur</a>
        <a href="{{ route('transaksi.duplikat') }}" class="btn btn-ghost">Transaksi Duplikat</a>
        <a href="{{ route('shift.index') }}" class="btn btn-ghost">Riwayat Shift</a>
    </div>

    <h2 class="section-title">Transaksi Terakhir (baca-saja)</h2>

    @if ($transaksi->isEmpty())
        <div class="card empty">Belum ada transaksi pada shift Anda.</div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Waktu</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksi as $row)
                        <tr>
                            <td>{{ $row->no_transaksi }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($row->waktu)->format('d/m/Y H:i') }}</td>
                            <td><span class="badge">{{ ucfirst($row->metode_bayar) }}</span></td>
                            <td>Rp {{ number_format((float) $row->total, 0, ',', '.') }}</td>
                            <td>
                                @if ($row->status === 'lunas')
                                    <span class="badge badge-ok">Lunas</span>
                                @else
                                    <span class="badge badge-warn">{{ str_replace('_', ' ', $row->status) }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="section-title">Riwayat Shift (baca-saja)</h2>

    @if ($shifts->isEmpty())
        <div class="card empty">Belum ada data shift untuk akun kasir ini.</div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Shift</th>
                        <th>Waktu Buka</th>
                        <th>Waktu Tutup</th>
                        <th>Modal Awal</th>
                        <th>Uang Fisik</th>
                        <th>Selisih</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($shifts as $shift)
                        <tr>
                            <td class="code">#{{ $shift->id }}</td>
                            <td>{{ $shift->waktu_buka ? \Illuminate\Support\Carbon::parse($shift->waktu_buka)->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $shift->waktu_tutup ? \Illuminate\Support\Carbon::parse($shift->waktu_tutup)->format('d/m/Y H:i') : '-' }}</td>
                            <td>Rp {{ number_format((float) $shift->modal_awal, 0, ',', '.') }}</td>
                            <td>{{ $shift->uang_fisik !== null ? 'Rp ' . number_format((float) $shift->uang_fisik, 0, ',', '.') : '-' }}</td>
                            <td>{{ $shift->selisih !== null ? 'Rp ' . number_format((float) $shift->selisih, 0, ',', '.') : '-' }}</td>
                            <td>
                                @if ($shift->terkunci)
                                    <span class="badge badge-danger">Terkunci</span>
                                @elseif ($shift->waktu_tutup === null)
                                    <span class="badge badge-ok">Berjalan</span>
                                @else
                                    <span class="badge">Selesai</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('shift.show', $shift->id) }}" class="btn btn-ghost btn-sm">Rincian</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
