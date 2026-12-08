@extends('layouts.app')

@section('title', 'Laporan')
@section('subtitle', 'Laporan dari data basis data SinarMart dengan filter tanggal dan pencarian.')

@section('content')
    <section class="card form-card">
        <form method="GET" action="{{ route('laporan.index') }}" class="form">
            <div class="form-grid">
                <label class="field">
                    <span>Jenis Laporan</span>
                    <select name="jenis">
                        @foreach ([
                            'ringkasan' => 'Ringkasan Penjualan & Laba',
                            'barang' => 'Data Barang',
                            'stok' => 'Stok',
                            'penerimaan' => 'Penerimaan',
                            'retur' => 'Retur',
                            'transaksi' => 'Transaksi Penjualan',
                            'shift' => 'Shift',
                            'pemasok' => 'Pemasok',
                        ] as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($jenis === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    <span>Dari Tanggal</span>
                    <input type="date" name="dari" value="{{ $dari }}">
                </label>
                <label class="field">
                    <span>Sampai Tanggal</span>
                    <input type="date" name="sampai" value="{{ $sampai }}">
                </label>
                <label class="field">
                    <span>Pencarian</span>
                    <input type="search" name="q" value="{{ $kataKunci }}" placeholder="Kata kunci (opsional)">
                </label>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Tampilkan Laporan</button>
            </div>
        </form>
    </section>

    <h2 class="section-title">{{ $judul }}</h2>

    @if ($jenis === 'ringkasan')
        @php($r = $data[0] ?? [])
        <div class="grid stats-grid">
            <article class="card stat">
                <span class="stat-label">Penjualan (Lunas)</span>
                <strong class="stat-value">Rp {{ number_format((float) ($r['total_penjualan'] ?? 0), 0, ',', '.') }}</strong>
            </article>
            <article class="card stat">
                <span class="stat-label">Jumlah Transaksi</span>
                <strong class="stat-value">{{ number_format((int) ($r['jumlah_transaksi'] ?? 0), 0, ',', '.') }}</strong>
            </article>
            <article class="card stat">
                <span class="stat-label">Laba Kotor</span>
                <strong class="stat-value">Rp {{ number_format((float) ($r['laba_kotor'] ?? 0), 0, ',', '.') }}</strong>
            </article>
            <article class="card stat">
                <span class="stat-label">Penerimaan Menunggu</span>
                <strong class="stat-value">{{ number_format((int) ($r['penerimaan_menunggu'] ?? 0), 0, ',', '.') }}</strong>
            </article>
            <article class="card stat">
                <span class="stat-label">Retur Menunggu</span>
                <strong class="stat-value">{{ number_format((int) ($r['retur_menunggu'] ?? 0), 0, ',', '.') }}</strong>
            </article>
            <article class="card stat">
                <span class="stat-label">Shift Berjalan</span>
                <strong class="stat-value">{{ number_format((int) ($r['shift_berjalan'] ?? 0), 0, ',', '.') }}</strong>
            </article>
            <article class="card stat">
                <span class="stat-label">Transaksi Duplikat</span>
                <strong class="stat-value stat-danger">{{ number_format((int) ($r['transaksi_duplikat'] ?? 0), 0, ',', '.') }}</strong>
            </article>
        </div>

        <div class="grid mt-2">
            <section class="card">
                <h3>Barang Terlaris</h3>
                @if (($r['terlaris'] ?? collect())->isEmpty())
                    <p class="muted">Belum ada penjualan lunas pada periode ini.</p>
                @else
                    <div class="table-wrap">
                        <table class="data">
                            <thead>
                                <tr><th>Barang</th><th>Terjual</th><th>Omzet</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($r['terlaris'] as $baris)
                                    <tr>
                                        <td>{{ $baris->nama }} <span class="muted small">({{ $baris->kode }})</span></td>
                                        <td class="num">{{ number_format((int) $baris->terjual, 0, ',', '.') }}</td>
                                        <td class="num">Rp {{ number_format((float) $baris->omzet, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="card">
                <h3>Stok Menipis</h3>
                @if (($r['stok_menipis'] ?? collect())->isEmpty())
                    <p class="muted">Tidak ada barang aktif dengan stok di bawah minimum.</p>
                @else
                    <div class="table-wrap">
                        <table class="data">
                            <thead>
                                <tr><th>Barang</th><th>Stok</th><th>Minimum</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($r['stok_menipis'] as $baris)
                                    <tr>
                                        <td>{{ $baris->nama }} <span class="muted small">({{ $baris->kode }})</span></td>
                                        <td class="num">{{ $baris->stok }} {{ $baris->satuan }}</td>
                                        <td class="num">{{ $baris->stok_minimum }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    @else
        <div class="grid stats-grid">
            @foreach ($ringkasan as $label => $nilai)
                <article class="card stat">
                    <span class="stat-label">{{ ucwords(str_replace('_', ' ', $label)) }}</span>
                    <strong class="stat-value">
                        @if (in_array($label, ['nilai', 'nilai_stok', 'penjualan', 'laba', 'selisih'], true))
                            Rp {{ number_format((float) $nilai, 0, ',', '.') }}
                        @else
                            {{ number_format((float) $nilai, 0, ',', '.') }}
                        @endif
                    </strong>
                </article>
            @endforeach
        </div>

        @if ($data->isEmpty())
            <div class="card empty">Tidak ada data pada periode atau pencarian ini.</div>
        @else
            <div class="table-wrap">
                @switch($jenis)
                    @case('barang')
                        <table class="data">
                            <thead>
                                <tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Satuan</th><th>Harga Beli</th><th>Harga Jual</th><th>Stok</th><th>Min.</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td class="code">{{ $item->kode }}</td>
                                        <td>{{ $item->nama }}</td>
                                        <td>{{ $item->kategori }}</td>
                                        <td>{{ $item->satuan }}</td>
                                        <td class="num">Rp {{ number_format((float) $item->harga_beli, 0, ',', '.') }}</td>
                                        <td class="num">Rp {{ number_format((float) $item->harga_jual, 0, ',', '.') }}</td>
                                        <td class="num">{{ $item->stok }}</td>
                                        <td class="num">{{ $item->stok_minimum }}</td>
                                        <td><span class="badge {{ $item->aktif ? 'badge-ok' : 'badge-danger' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @break

                    @case('stok')
                        <table class="data">
                            <thead>
                                <tr><th>Kode</th><th>Nama</th><th>Stok</th><th>Minimum</th><th>Satuan</th><th>Nilai Stok</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td class="code">{{ $item->kode }}</td>
                                        <td>{{ $item->nama }}</td>
                                        <td class="num">{{ $item->stok }}</td>
                                        <td class="num">{{ $item->stok_minimum }}</td>
                                        <td>{{ $item->satuan }}</td>
                                        <td class="num">Rp {{ number_format((float) $item->stok * (float) $item->harga_beli, 0, ',', '.') }}</td>
                                        <td>
                                            @if ($item->stok === 0)
                                                <span class="badge badge-danger">Habis</span>
                                            @elseif ($item->stokMenipis())
                                                <span class="badge badge-warn">Menipis</span>
                                            @else
                                                <span class="badge badge-ok">Aman</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @break

                    @case('penerimaan')
                        <table class="data">
                            <thead>
                                <tr><th>No. Faktur</th><th>Tanggal</th><th>Pemasok</th><th>Status Verifikasi</th><th>Status Bayar</th><th>Jatuh Tempo</th><th>Nilai (estimasi)</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    @php($nilai = $item->detail->sum(fn ($d) => (int) $d->jumlah_faktur * (float) ($d->barang?->harga_beli ?? 0)))
                                    <tr>
                                        <td class="code">{{ $item->no_faktur }}</td>
                                        <td>{{ $item->tanggal?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $item->pemasok?->nama ?? '-' }}</td>
                                        <td><span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span></td>
                                        <td>{{ $item->labelStatusBayar() }}</td>
                                        <td>{{ $item->jatuh_tempo?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="num">Rp {{ number_format($nilai, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @break

                    @case('retur')
                        <table class="data">
                            <thead>
                                <tr><th>No. Retur</th><th>Waktu</th><th>Transaksi</th><th>Barang</th><th>Jumlah</th><th>Status</th><th>Diverifikasi Oleh</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td class="code">{{ $item->no_retur }}</td>
                                        <td>{{ $item->waktu_pengajuan?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td>{{ $item->transaksi?->no_transaksi ?? '-' }}</td>
                                        <td>{{ $item->barang?->nama ?? $item->kode_barang }}</td>
                                        <td class="num">{{ number_format((int) $item->jumlah, 0, ',', '.') }}</td>
                                        <td><span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span></td>
                                        <td>{{ $item->verifikator?->nama ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @break

                    @case('transaksi')
                        <table class="data">
                            <thead>
                                <tr><th>No. Transaksi</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th>Total</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td class="code">{{ $item->no_transaksi }}</td>
                                        <td>{{ $item->waktu?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td>{{ $item->shift?->kasir?->nama ?? '-' }}</td>
                                        <td>{{ ucfirst($item->metode_bayar) }}</td>
                                        <td class="num">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                                        <td>
                                            <span class="badge {{ $item->didugaDuplikat() ? 'badge-warn' : 'badge-ok' }}">
                                                {{ $item->labelStatus() }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @break

                    @case('shift')
                        <table class="data">
                            <thead>
                                <tr><th>Shift</th><th>Kasir</th><th>Buka</th><th>Tutup</th><th>Transaksi</th><th>Penjualan Lunas</th><th>Selisih</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td class="code">#{{ $item->id }}</td>
                                        <td>{{ $item->kasir?->nama ?? '-' }}</td>
                                        <td>{{ $item->waktu_buka?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td>{{ $item->waktu_tutup?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td class="num">{{ number_format((int) $item->transaksi_count, 0, ',', '.') }}</td>
                                        <td class="num">Rp {{ number_format((float) ($item->total_lunas ?? 0), 0, ',', '.') }}</td>
                                        <td class="num">{{ $item->selisih !== null ? 'Rp ' . number_format((float) $item->selisih, 0, ',', '.') : '-' }}</td>
                                        <td><span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @break

                    @case('pemasok')
                        <table class="data">
                            <thead>
                                <tr><th>Nama Pemasok</th><th>Kontak</th><th>Penerimaan</th><th>Pesanan</th><th>Akun Tertaut</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($data as $item)
                                    <tr>
                                        <td>{{ $item->nama }}</td>
                                        <td>{{ $item->kontak ?: '-' }}</td>
                                        <td class="num">{{ number_format((int) $item->penerimaan_count, 0, ',', '.') }}</td>
                                        <td class="num">{{ number_format((int) $item->pesanan_count, 0, ',', '.') }}</td>
                                        <td>
                                            <span class="badge {{ $item->pengguna_id ? 'badge-ok' : '' }}">
                                                {{ $item->pengguna_id ? 'Tertaut' : 'Belum tertaut' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @break
                @endswitch
            </div>
        @endif
    @endif

    <p class="muted small mt-2">
        Filter tanggal berlaku untuk transaksi, penerimaan, retur, dan shift. Laporan barang, stok, dan pemasok
        menampilkan data terkini dengan pencarian. Tidak ada angka statis pada halaman ini.
    </p>
@endsection
