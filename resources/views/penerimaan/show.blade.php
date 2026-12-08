@extends('layouts.app')

@section('title', 'Detail Penerimaan')
@section('subtitle', 'Faktur ' . $penerimaan->no_faktur)

@section('content')
    <div class="card identitas-barang">
        <div>
            <span class="muted small">Nomor Faktur</span>
            <div class="code">{{ $penerimaan->no_faktur }}</div>
        </div>
        <div>
            <span class="muted small">Status Verifikasi</span>
            <div>
                <span class="badge {{ $penerimaan->badgeStatus() }}">{{ $penerimaan->labelStatus() }}</span>
            </div>
        </div>
        <div>
            <span class="muted small">Tanggal</span>
            <div>{{ $penerimaan->tanggal?->format('d/m/Y') ?? '-' }}</div>
        </div>
        <div>
            <span class="muted small">Pemasok</span>
            <div>{{ $penerimaan->pemasok?->nama ?? '-' }}</div>
        </div>
        <div>
            <span class="muted small">Status Pembayaran</span>
            <div>{{ $penerimaan->labelStatusBayar() }}</div>
        </div>
        <div>
            <span class="muted small">Jatuh Tempo</span>
            <div>{{ $penerimaan->jatuh_tempo?->format('d/m/Y') ?? '-' }}</div>
        </div>
        <div>
            <span class="muted small">Dibuat Oleh</span>
            <div>{{ $penerimaan->pembuat?->nama ?? '-' }}</div>
        </div>
        <div>
            <span class="muted small">Diverifikasi Oleh</span>
            <div>{{ $penerimaan->verifikator?->nama ?? '-' }}</div>
        </div>
    </div>

    @if ($penerimaan->status_verifikasi === 'disetujui')
        <div class="alert alert-success">
            Penerimaan disetujui. Stok bertambah dari jumlah barang baik melalui prosedur
            <span class="code">sp_verifikasi_penerimaan</span>.
        </div>
    @elseif ($penerimaan->status_verifikasi === 'ditolak')
        <div class="alert alert-danger">
            Penerimaan ditolak. Tidak ada perubahan stok pada penerimaan ini.
        </div>
    @else
        <div class="alert alert-warning">
            Penerimaan ini masih menunggu verifikasi. Stok belum berubah.
        </div>
    @endif

    <h2 class="section-title">Rincian Barang</h2>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Barang</th>
                    <th>Jumlah Faktur</th>
                    <th>Baik</th>
                    <th>Rusak</th>
                    <th>Catatan</th>
                    <th>Stok Saat Ini</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($penerimaan->detail as $baris)
                    <tr>
                        <td><span class="code">{{ $baris->kode_barang }}</span></td>
                        <td>
                            <strong>{{ $baris->barang?->nama ?? 'Barang tidak ditemukan' }}</strong>
                            <div class="muted small">{{ $baris->barang?->satuan ?? '-' }}</div>
                        </td>
                        <td class="num">{{ number_format($baris->jumlah_faktur, 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($baris->jumlah_baik, 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($baris->jumlah_rusak, 0, ',', '.') }}</td>
                        <td>{{ $baris->catatan ?: '-' }}</td>
                        <td class="num">
                            {{ number_format((int) ($baris->barang?->stok ?? 0), 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">Total</th>
                    <th class="num">{{ number_format($totalFaktur, 0, ',', '.') }}</th>
                    <th class="num">{{ number_format($totalBaik, 0, ',', '.') }}</th>
                    <th class="num">{{ number_format($totalRusak, 0, ',', '.') }}</th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($penerimaan->status_verifikasi === 'menunggu' && auth()->user()->peran === 'pemilik')
        <div class="card mt-2 verify-card">
            <h3>Verifikasi Pemilik</h3>
            <p>
                Menyetujui akan menambah stok sebesar total barang baik
                (<strong>{{ number_format($totalBaik, 0, ',', '.') }}</strong> unit).
                Menolak tidak mengubah stok. Keputusan tidak dapat diulang.
            </p>
            <form method="POST" action="{{ route('penerimaan.verifikasi', $penerimaan) }}" class="form-actions">
                @csrf
                <button
                    type="submit"
                    name="keputusan"
                    value="setuju"
                    class="btn btn-primary"
                    onclick="return confirm('Setujui penerimaan ini dan tambahkan stok barang baik?')"
                >
                    Setujui Penerimaan
                </button>
                <button
                    type="submit"
                    name="keputusan"
                    value="tolak"
                    class="btn btn-danger-ghost"
                    onclick="return confirm('Tolak penerimaan ini? Stok tidak akan berubah.')"
                >
                    Tolak Penerimaan
                </button>
            </form>
        </div>
    @elseif ($penerimaan->status_verifikasi === 'menunggu')
        <div class="alert alert-warning mt-2">
            Hanya pemilik yang dapat menyetujui atau menolak penerimaan ini.
        </div>
    @endif

    <div class="form-actions mt-2">
        <a href="{{ route('penerimaan.index') }}" class="btn btn-ghost">&lsaquo; Kembali ke Daftar</a>
    </div>
@endsection
