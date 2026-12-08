@extends('layouts.app')

@section('title', 'Rincian Shift #' . $shift->id)
@section('subtitle', 'Modal awal, penjualan per metode, uang seharusnya, uang fisik, dan selisih kas.')

@section('content')
    <section class="card hero">
        <h2>Shift #{{ $shift->id }} &mdash; {{ $shift->kasir?->nama ?? 'Kasir tidak ditemukan' }}</h2>
        <p>
            Dibuka {{ $shift->waktu_buka?->format('d/m/Y H:i') ?? '-' }}
            @if ($shift->waktu_tutup)
                &middot; ditutup {{ $shift->waktu_tutup->format('d/m/Y H:i') }}
            @endif
            &middot; status <strong>{{ $shift->labelStatus() }}</strong>.
        </p>
        <span class="badge {{ $shift->badgeStatus() }}">{{ $shift->labelStatus() }}</span>
    </section>

    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Modal Awal</span>
            <strong class="stat-value">Rp {{ number_format((float) $shift->modal_awal, 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Penjualan Tunai</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['penjualan_tunai'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">QRIS</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['penjualan_qris'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Transfer</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['penjualan_transfer'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Uang Seharusnya</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['uang_seharusnya'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Uang Fisik</span>
            <strong class="stat-value">
                {{ $shift->uang_fisik !== null ? 'Rp ' . number_format((float) $shift->uang_fisik, 0, ',', '.') : '-' }}
            </strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Selisih</span>
            <strong class="stat-value {{ $ringkasan['selisih'] !== null && $ringkasan['selisih'] < 0 ? 'stat-danger' : '' }}">
                {{ $ringkasan['selisih'] !== null ? 'Rp ' . number_format($ringkasan['selisih'], 0, ',', '.') : '-' }}
            </strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Transaksi</span>
            <strong class="stat-value">{{ number_format($ringkasan['jumlah_transaksi'], 0, ',', '.') }}</strong>
        </article>
    </div>

    @if ($shift->catatan_klarifikasi)
        <div class="alert alert-warning mt-2">
            <strong>Catatan klarifikasi:</strong> {{ $shift->catatan_klarifikasi }}
        </div>
    @endif

    @if ($shift->berjalan() && auth()->user()->peran === 'kasir')
        <section class="card form-card mt-2">
            <h3>Tutup Shift</h3>
            <p class="muted small">
                Masukkan uang fisik di laci. Sistem menghitung uang seharusnya dari modal awal
                ditambah penjualan tunai, lalu menyimpan selisih dan mengunci shift.
            </p>
            <form method="POST" action="{{ route('shift.tutup', $shift) }}" class="form">
                @csrf
                <div class="form-grid">
                    <label class="field">
                        <span>Uang Fisik (Rp)</span>
                        <input type="number" name="uang_fisik" min="0" step="0.01"
                               value="{{ old('uang_fisik') }}" required>
                    </label>
                    <label class="field">
                        <span>Catatan Klarifikasi (opsional)</span>
                        <input type="text" name="catatan_klarifikasi" maxlength="1000"
                               value="{{ old('catatan_klarifikasi') }}"
                               placeholder="Contoh: selisih karena kembalian">
                    </label>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Tutup &amp; Kunci Shift</button>
                </div>
            </form>
        </section>
    @endif

    @if (auth()->user()->peran === 'pemilik' && ! $shift->berjalan())
        <section class="card form-card mt-2">
            <h3>Catatan Klarifikasi Pemilik</h3>
            <form method="POST" action="{{ route('shift.klarifikasi', $shift) }}" class="form">
                @csrf
                <label class="field">
                    <span>Catatan</span>
                    <input type="text" name="catatan_klarifikasi" maxlength="1000"
                           value="{{ old('catatan_klarifikasi', $shift->catatan_klarifikasi) }}"
                           placeholder="Penjelasan selisih kas atau catatan pengambilan uang">
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Catatan</button>
                </div>
            </form>
        </section>
    @endif

    <h2 class="section-title">Transaksi pada Shift Ini</h2>

    @if ($shift->transaksi->isEmpty())
        <div class="card empty">Belum ada transaksi pada shift ini.</div>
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
                        <th>Baris Barang</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($shift->transaksi as $transaksi)
                        <tr>
                            <td><span class="code">{{ $transaksi->no_transaksi }}</span></td>
                            <td>{{ $transaksi->waktu?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td><span class="badge">{{ ucfirst($transaksi->metode_bayar) }}</span></td>
                            <td class="num">Rp {{ number_format((float) $transaksi->total, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $transaksi->didugaDuplikat() ? 'badge-warn' : 'badge-ok' }}">
                                    {{ $transaksi->labelStatus() }}
                                </span>
                            </td>
                            <td class="num">{{ number_format($transaksi->detail->count(), 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="section-title">Jejak Perubahan Terkait</h2>

    @if ($jejak->isEmpty())
        <div class="card empty">Belum ada jejak perubahan untuk shift ini.</div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aksi</th>
                        <th>Nilai Lama</th>
                        <th>Nilai Baru</th>
                        <th>Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jejak as $baris)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($baris->waktu)->format('d/m/Y H:i') }}</td>
                            <td><span class="code">{{ $baris->aksi }}</span></td>
                            <td class="small">{{ $baris->nilai_lama ?? '-' }}</td>
                            <td class="small">{{ $baris->nilai_baru ?? '-' }}</td>
                            <td class="small">{{ $baris->alasan ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
