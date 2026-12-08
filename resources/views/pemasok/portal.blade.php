@extends('layouts.app')

@section('title', 'Portal Pemasok')
@section('subtitle', 'Pesanan restok, status penerimaan, dan status pembayaran milik pemasok Anda.')

@section('content')
    <section class="card hero">
        <h2>{{ $pemasok->nama }}</h2>
        <p>
            Kontak: {{ $pemasok->kontak ?: 'Belum diisi' }}. Portal ini hanya menampilkan data
            yang terhubung dengan akun Anda; data pemasok lain tidak dapat diakses.
        </p>
        <span class="pill">Peran: Pemasok</span>
    </section>

    <div class="grid stats-grid">
        <article class="card stat">
            <span class="stat-label">Penerimaan</span>
            <strong class="stat-value">{{ number_format($ringkasan['penerimaan'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Menunggu Verifikasi</span>
            <strong class="stat-value">{{ number_format($ringkasan['penerimaan_menunggu'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Pesanan</span>
            <strong class="stat-value">{{ number_format($ringkasan['pesanan'], 0, ',', '.') }}</strong>
        </article>
        <article class="card stat">
            <span class="stat-label">Nilai Utang (estimasi)</span>
            <strong class="stat-value">Rp {{ number_format($ringkasan['nilai_utang'], 0, ',', '.') }}</strong>
        </article>
    </div>

    <h2 class="section-title">Pesanan Restok</h2>

    @if ($pesanan->isEmpty())
        <div class="card empty">Belum ada data pesanan untuk pemasok ini.</div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pesanan as $row)
                        <tr>
                            <td class="code">{{ $row->no_pesanan }}</td>
                            <td>{{ $row->tanggal_pesan?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td>
                                {{ $row->barang?->nama ?? $row->kode_barang }}
                                <div class="muted small">{{ $row->kode_barang }}</div>
                            </td>
                            <td class="num">{{ number_format((int) $row->jumlah, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $row->badgeStatus() }}">{{ $row->labelStatus() }}</span></td>
                            <td>
                                @if ($row->bisaDikonfirmasi())
                                    <form method="POST" action="{{ route('portal.pesanan.konfirmasi', $row) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">Konfirmasi</button>
                                    </form>
                                @elseif ($row->bisaDikirim())
                                    <form method="POST" action="{{ route('portal.pesanan.kirim', $row) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">Tandai Dikirim</button>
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
    @endif

    <h2 class="section-title">Penerimaan Terakhir</h2>

    @if ($penerimaan->isEmpty())
        <div class="card empty">Belum ada data penerimaan untuk pemasok ini.</div>
    @else
        @foreach ($penerimaan as $row)
            @php
                $detail = $detailPenerimaan->get($row->id, collect());
                $nilai = $detail->sum(fn ($d) => (int) $d->jumlah_faktur * (float) $d->harga_beli);
                $statusBayar = trim((string) $row->status_bayar);
                $terlambat = $statusBayar === 'utang'
                    && $row->jatuh_tempo !== null
                    && \Illuminate\Support\Carbon::parse($row->jatuh_tempo)->lt(now()->startOfDay());
            @endphp
            <section class="card mt-2">
                <h3>
                    {{ $row->no_faktur }}
                    <span class="badge {{ $statusBayar === 'lunas' ? 'badge-ok' : ($statusBayar === 'utang' ? 'badge-warn' : '') }}">
                        {{ $statusBayar === '' ? 'Belum ditentukan' : ucfirst($statusBayar) }}
                    </span>
                </h3>
                <p class="muted small">
                    Tanggal {{ \Illuminate\Support\Carbon::parse($row->tanggal)->format('d/m/Y') }}
                    &middot; Verifikasi: {{ str_replace('_', ' ', $row->status_verifikasi) }}
                    &middot; Jatuh tempo: {{ $row->jatuh_tempo ? \Illuminate\Support\Carbon::parse($row->jatuh_tempo)->format('d/m/Y') : '-' }}
                    @if ($terlambat)
                        <span class="badge badge-danger">Lewat jatuh tempo</span>
                    @endif
                    &middot; Nilai estimasi: Rp {{ number_format((float) $nilai, 0, ',', '.') }}
                </p>

                @if ($detail->isEmpty())
                    <p class="muted small">Belum ada rincian barang.</p>
                @else
                    <div class="table-wrap">
                        <table class="data">
                            <thead>
                                <tr><th>Barang</th><th>Faktur</th><th>Baik</th><th>Rusak</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($detail as $baris)
                                    <tr>
                                        <td>{{ $baris->nama }} <span class="muted small">({{ $baris->kode_barang }})</span></td>
                                        <td class="num">{{ number_format((int) $baris->jumlah_faktur, 0, ',', '.') }} {{ $baris->satuan }}</td>
                                        <td class="num">{{ number_format((int) $baris->jumlah_baik, 0, ',', '.') }}</td>
                                        <td class="num">{{ number_format((int) $baris->jumlah_rusak, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach
    @endif

    <p class="muted small mt-2">
        Status pembayaran dan jatuh tempo berasal dari tabel penerimaan. Nilai faktur bersifat estimasi
        karena detail penerimaan tidak menyimpan harga per baris.
    </p>
@endsection
