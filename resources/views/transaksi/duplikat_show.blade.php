@extends('layouts.app')

@section('title', 'Rincian Transaksi Diduga Duplikat')
@section('subtitle', 'Perbandingan rincian transaksi tanpa mengubah data penjualan.')

@section('content')
    <section class="card hero">
        <h2>{{ $transaksi->no_transaksi }}</h2>
        <p>
            {{ $transaksi->waktu?->format('d/m/Y H:i') ?? '-' }}
            &middot; Kasir {{ $transaksi->shift?->kasir?->nama ?? '-' }}
            &middot; Shift #{{ $transaksi->shift_id }}
            &middot; Total Rp {{ number_format((float) $transaksi->total, 0, ',', '.') }}
        </p>
        <span class="badge badge-warn">{{ $transaksi->labelStatus() }}</span>
    </section>

    <div class="alert alert-warning">
        <strong>Alasan penandaan:</strong> {{ $alasan }}
    </div>

    <div class="grid">
        <section class="card">
            <h3>Rincian Transaksi Ini</h3>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksi->detail as $detail)
                            <tr>
                                <td>
                                    <strong>{{ $detail->barang?->nama ?? $detail->kode_barang }}</strong>
                                    <div class="muted small">{{ $detail->kode_barang }}</div>
                                </td>
                                <td class="num">{{ number_format((int) $detail->jumlah, 0, ',', '.') }}</td>
                                <td class="num">Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}</td>
                                <td class="num">
                                    Rp {{ number_format((float) $detail->harga_satuan * (int) $detail->jumlah, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="muted small mt-2">
                Kunci idempoten:
                <span class="code">{{ $transaksi->kunci_idempoten ?? 'tidak ada' }}</span>
            </p>
        </section>

        <section class="card">
            <h3>Transaksi Pembanding</h3>
            @if ($kembar === null)
                <p class="muted">
                    Tidak ada transaksi pembanding identik pada shift yang sama dalam rentang 10 menit.
                </p>
            @else
                <p>
                    <strong>{{ $kembar->no_transaksi }}</strong><br>
                    {{ $kembar->waktu?->format('d/m/Y H:i') }} &middot;
                    Total Rp {{ number_format((float) $kembar->total, 0, ',', '.') }}
                </p>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kembar->detail as $detail)
                                <tr>
                                    <td>{{ $detail->kode_barang }}</td>
                                    <td class="num">{{ number_format((int) $detail->jumlah, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <div class="form-actions mt-2">
        <a href="{{ route('transaksi.duplikat') }}" class="btn btn-ghost">&larr; Kembali ke Daftar</a>
    </div>

    <p class="muted small mt-2">
        Penandaan duplikat tidak mengubah transaksi. Koreksi penjualan hanya melalui retur sesuai aturan bisnis.
    </p>
@endsection
