@extends('layouts.app')

@section('title', 'Detail Retur')
@section('subtitle', 'Retur ' . $retur->no_retur)

@section('content')
    <div class="card identitas-barang">
        <div>
            <span class="muted small">No. Retur</span>
            <div class="code">{{ $retur->no_retur }}</div>
        </div>
        <div>
            <span class="muted small">Status</span>
            <div>
                <span class="badge {{ $retur->badgeStatus() }}">{{ $retur->labelStatus() }}</span>
            </div>
        </div>
        <div>
            <span class="muted small">Waktu Pengajuan</span>
            <div>{{ $retur->waktu_pengajuan?->format('d/m/Y H:i') ?? '-' }}</div>
        </div>
        <div>
            <span class="muted small">No. Transaksi</span>
            <div class="code">{{ $retur->transaksi?->no_transaksi ?? '-' }}</div>
        </div>
        <div>
            <span class="muted small">Kasir</span>
            <div>{{ $retur->transaksi?->shift?->kasir?->nama ?? '-' }}</div>
        </div>
        <div>
            <span class="muted small">Barang</span>
            <div>
                <strong>{{ $retur->barang?->nama ?? $retur->kode_barang }}</strong>
                <div class="muted small">{{ $retur->kode_barang }}</div>
            </div>
        </div>
        <div>
            <span class="muted small">Jumlah Retur</span>
            <div>{{ number_format($retur->jumlah, 0, ',', '.') }} {{ $retur->barang?->satuan ?? '' }}</div>
        </div>
        <div>
            <span class="muted small">Jumlah Dibeli</span>
            <div>{{ number_format($jumlahBeli, 0, ',', '.') }} {{ $retur->barang?->satuan ?? '' }}</div>
        </div>
        <div>
            <span class="muted small">Sisa Boleh Diretur</span>
            <div>{{ number_format($sisaSaatIni, 0, ',', '.') }} {{ $retur->barang?->satuan ?? '' }}</div>
        </div>
        <div>
            <span class="muted small">Tindakan</span>
            <div>{{ $retur->labelTindakan() }}</div>
        </div>
        <div>
            <span class="muted small">Kondisi Barang</span>
            <div>
                <span class="badge {{ $retur->layak_jual ? 'badge-ok' : 'badge-warn' }}">
                    {{ $retur->labelLayakJual() }}
                </span>
            </div>
        </div>
        <div>
            <span class="muted small">Diverifikasi Oleh</span>
            <div>{{ $retur->verifikator?->nama ?? '-' }}</div>
        </div>
    </div>

    @if ($retur->status === 'disetujui')
        <div class="alert alert-success">
            Retur disetujui.
            @if ($retur->layak_jual)
                Stok bertambah {{ number_format($retur->jumlah, 0, ',', '.') }} unit karena barang layak dijual.
            @else
                Stok tidak berubah karena barang tidak layak dijual.
            @endif
        </div>
    @elseif ($retur->status === 'ditolak')
        <div class="alert alert-danger">
            Retur ditolak. Tidak ada perubahan stok pada retur ini.
        </div>
    @else
        <div class="alert alert-warning">
            Retur ini masih menunggu verifikasi pemilik. Stok belum berubah.
        </div>
    @endif

    <div class="card">
        <h3>Alasan Retur</h3>
        <p>{{ $retur->alasan }}</p>
    </div>

    @if ($retur->status === 'menunggu' && auth()->user()->peran === 'pemilik')
        <div class="card mt-2 verify-card">
            <h3>Verifikasi Pemilik</h3>
            <p>
                Menyetujui retur ini
                @if ($retur->layak_jual)
                    akan menambah stok <strong>{{ number_format($retur->jumlah, 0, ',', '.') }}</strong> unit
                    karena barang dinyatakan layak dijual.
                @else
                    tidak akan mengubah stok karena barang dinyatakan tidak layak dijual.
                @endif
                Menolak tidak mengubah stok. Keputusan tidak dapat diulang.
            </p>
            <form method="POST" action="{{ route('retur.verifikasi', $retur) }}" class="form-actions">
                @csrf
                <button
                    type="submit"
                    name="keputusan"
                    value="setuju"
                    class="btn btn-primary"
                    onclick="return confirm('Setujui retur ini?')"
                >
                    Setujui Retur
                </button>
                <button
                    type="submit"
                    name="keputusan"
                    value="tolak"
                    class="btn btn-danger-ghost"
                    onclick="return confirm('Tolak retur ini? Stok tidak akan berubah.')"
                >
                    Tolak Retur
                </button>
            </form>
        </div>
    @elseif ($retur->status === 'menunggu')
        <div class="alert alert-warning mt-2">
            Hanya pemilik yang dapat menyetujui atau menolak retur ini.
        </div>
    @endif

    <h2 class="section-title">Riwayat Retur pada Transaksi Ini</h2>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>No. Retur</th>
                    <th>Waktu</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Tindakan</th>
                    <th>Layak Jual</th>
                    <th>Status</th>
                    <th>Diverifikasi Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($riwayat as $item)
                    <tr>
                        <td>
                            @if ($item->id === $retur->id)
                                <span class="code">{{ $item->no_retur }}</span>
                            @else
                                <a href="{{ route('retur.show', $item) }}" class="code">{{ $item->no_retur }}</a>
                            @endif
                        </td>
                        <td>{{ $item->waktu_pengajuan?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>{{ $item->barang?->nama ?? $item->kode_barang }}</td>
                        <td class="num">{{ number_format($item->jumlah, 0, ',', '.') }}</td>
                        <td>{{ $item->labelTindakan() }}</td>
                        <td>{{ $item->labelLayakJual() }}</td>
                        <td>
                            <span class="badge {{ $item->badgeStatus() }}">{{ $item->labelStatus() }}</span>
                        </td>
                        <td>{{ $item->verifikator?->nama ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($jejak->isNotEmpty())
        <h2 class="section-title">Jejak Perubahan Terkait</h2>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Tabel</th>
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
                            <td><span class="code">{{ $baris->tabel }}</span></td>
                            <td>{{ $baris->aksi }}</td>
                            <td>{{ $baris->nilai_lama ?? '-' }}</td>
                            <td>{{ $baris->nilai_baru ?? '-' }}</td>
                            <td>{{ $baris->alasan ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="form-actions mt-2">
        <a href="{{ route('retur.index') }}" class="btn btn-ghost">&lsaquo; Kembali ke Daftar Retur</a>
    </div>
@endsection
