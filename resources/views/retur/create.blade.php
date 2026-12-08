@extends('layouts.app')

@section('title', 'Ajukan Retur')
@section('subtitle', 'Retur hanya dapat diajukan maksimal 2 hari setelah transaksi dan tidak melebihi jumlah pembelian.')

@section('content')
    @if ($pilihanTransaksi->isEmpty())
        <div class="card empty">
            Tidak ada transaksi milik shift Anda dalam 2 hari terakhir yang masih memiliki sisa barang untuk diretur.
        </div>

        <div class="form-actions mt-2">
            <a href="{{ route('retur.index') }}" class="btn btn-ghost">&lsaquo; Kembali ke Daftar Retur</a>
        </div>
    @else
        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali pengajuan retur:</strong>
                <ul class="error-list">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('retur.store') }}" class="form-card" id="form-retur">
            @csrf

            <div class="card">
                <div class="form-grid">
                    <label class="field">
                        <span>Transaksi</span>
                        <select name="transaksi_id" id="transaksi-id" required>
                            <option value="">Pilih transaksi</option>
                            @foreach ($pilihanTransaksi as $transaksi)
                                <option value="{{ $transaksi['id'] }}" @selected((string) old('transaksi_id') === (string) $transaksi['id'])>
                                    {{ $transaksi['no_transaksi'] }} &mdash; {{ $transaksi['waktu'] }}
                                </option>
                            @endforeach
                        </select>
                        <span class="field-hint">Hanya transaksi dari shift Anda dalam 2 hari terakhir.</span>
                        @error('transaksi_id')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="field">
                        <span>Barang yang Diretur</span>
                        <select name="kode_barang" id="kode-barang" required>
                            <option value="">Pilih transaksi terlebih dahulu</option>
                        </select>
                        @error('kode_barang')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="field">
                        <span>Jumlah Retur</span>
                        <input
                            type="number"
                            name="jumlah"
                            id="jumlah"
                            value="{{ old('jumlah') }}"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            placeholder="0"
                            required
                        >
                        <span class="field-hint" id="info-sisa">Pilih barang untuk melihat batas jumlah retur.</span>
                        @error('jumlah')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="field">
                        <span>Tindakan</span>
                        <select name="tindakan" required>
                            <option value="uang_kembali" @selected(old('tindakan', 'uang_kembali') === 'uang_kembali')>Uang kembali</option>
                            <option value="tukar_barang" @selected(old('tindakan') === 'tukar_barang')>Tukar barang</option>
                        </select>
                        @error('tindakan')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="field">
                        <span>Alasan Retur</span>
                        <textarea name="alasan" rows="3" maxlength="1000" placeholder="Contoh: kemasan rusak saat diterima pembeli" required>{{ old('alasan') }}</textarea>
                        @error('alasan')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </label>

                    <div class="field">
                        <span>Kondisi Barang</span>
                        <input type="hidden" name="layak_jual" value="0">
                        <label class="checkbox-row">
                            <input type="checkbox" name="layak_jual" value="1" @checked(old('layak_jual', '1') === '1')>
                            <span>Barang masih layak dijual</span>
                        </label>
                        <span class="field-hint">
                            Stok hanya bertambah bila retur disetujui dan barang masih layak dijual.
                        </span>
                        @error('layak_jual')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="alert alert-warning">
                Retur tidak mengubah stok saat diajukan. Stok baru bertambah setelah pemilik menyetujui
                dan barang dinyatakan layak dijual.
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Pengajuan Retur</button>
                <a href="{{ route('retur.index') }}" class="btn btn-ghost">Batal</a>
            </div>
        </form>

        <script type="application/json" id="data-transaksi">@json($pilihanTransaksi)</script>

        @push('scripts')
            <script>
                (function () {
                    const data = JSON.parse(document.getElementById('data-transaksi').textContent);
                    const peta = new Map(data.map(function (item) {
                        return [String(item.id), item];
                    }));

                    const pilihTransaksi = document.getElementById('transaksi-id');
                    const pilihBarang = document.getElementById('kode-barang');
                    const inputJumlah = document.getElementById('jumlah');
                    const infoSisa = document.getElementById('info-sisa');

                    const kodeAwal = @json(old('kode_barang'));

                    function barangTerpilih() {
                        const transaksi = peta.get(pilihTransaksi.value);
                        if (! transaksi) {
                            return null;
                        }

                        return transaksi.items.find(function (barang) {
                            return barang.kode === pilihBarang.value;
                        }) || null;
                    }

                    function perbaruiInfo() {
                        const barang = barangTerpilih();

                        if (! barang) {
                            infoSisa.textContent = 'Pilih barang untuk melihat batas jumlah retur.';
                            inputJumlah.removeAttribute('max');
                            return;
                        }

                        inputJumlah.max = String(barang.sisa);

                        if (barang.menunggu) {
                            infoSisa.textContent = 'Barang ini sudah memiliki retur yang menunggu verifikasi.';
                            return;
                        }

                        infoSisa.textContent = 'Dibeli ' + barang.jumlah + ' ' + barang.satuan
                            + ', sisa yang boleh diretur ' + barang.sisa + ' ' + barang.satuan + '.';

                        if (inputJumlah.value !== '' && Number(inputJumlah.value) > barang.sisa) {
                            inputJumlah.value = String(barang.sisa);
                        }
                    }

                    function isiBarang() {
                        pilihBarang.innerHTML = '';

                        const kosong = document.createElement('option');
                        kosong.value = '';
                        kosong.textContent = 'Pilih barang';
                        pilihBarang.appendChild(kosong);

                        const transaksi = peta.get(pilihTransaksi.value);

                        if (! transaksi) {
                            kosong.textContent = 'Pilih transaksi terlebih dahulu';
                            perbaruiInfo();
                            return;
                        }

                        transaksi.items.forEach(function (barang) {
                            const opsi = document.createElement('option');
                            opsi.value = barang.kode;
                            opsi.disabled = barang.menunggu;
                            opsi.textContent = barang.kode + ' — ' + barang.nama
                                + ' (dibeli ' + barang.jumlah + ', sisa ' + barang.sisa + ')'
                                + (barang.menunggu ? ' — menunggu verifikasi' : '');
                            pilihBarang.appendChild(opsi);
                        });

                        if (kodeAwal) {
                            pilihBarang.value = kodeAwal;
                        }

                        perbaruiInfo();
                    }

                    pilihTransaksi.addEventListener('change', isiBarang);
                    pilihBarang.addEventListener('change', perbaruiInfo);
                    inputJumlah.addEventListener('input', perbaruiInfo);

                    isiBarang();
                })();
            </script>
        @endpush
    @endif
@endsection
