@extends('layouts.app')

@section('title', 'Pengajuan Penerimaan')
@section('subtitle', 'Catat barang datang dari pemasok. Status awal selalu menunggu verifikasi pemilik.')

@section('content')
    @php
        $detailLama = old('details');
        if (! is_array($detailLama) || $detailLama === []) {
            $detailLama = [[]];
        }
    @endphp

    @if ($errors->any())
        @php
            $pesanDetail = collect($errors->getMessages())
                ->filter(fn ($pesan, $kunci) => str_starts_with((string) $kunci, 'details.'))
                ->flatten();
        @endphp
        @if ($pesanDetail->isNotEmpty())
            <div class="alert alert-danger">
                <strong>Periksa rincian barang:</strong>
                <ul class="error-list">
                    @foreach ($pesanDetail as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    <form method="POST" action="{{ route('penerimaan.store') }}" class="form-card" id="form-penerimaan">
        @csrf

        <div class="card">
            <div class="form-grid">
                <label class="field">
                    <span>Nomor Faktur</span>
                    <input
                        type="text"
                        name="no_faktur"
                        value="{{ old('no_faktur') }}"
                        maxlength="50"
                        placeholder="Contoh: FAK-P2-002"
                        autocomplete="off"
                        required
                        autofocus
                    >
                    <span class="field-hint">Nomor faktur harus unik.</span>
                    @error('no_faktur')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>Pemasok</span>
                    <select name="pemasok_id" required>
                        <option value="">Pilih pemasok</option>
                        @foreach ($pemasok as $itemPemasok)
                            <option value="{{ $itemPemasok->id }}" @selected((string) old('pemasok_id') === (string) $itemPemasok->id)>
                                {{ $itemPemasok->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('pemasok_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>Tanggal Penerimaan</span>
                    <input
                        type="date"
                        name="tanggal"
                        value="{{ old('tanggal', date('Y-m-d')) }}"
                        max="{{ date('Y-m-d') }}"
                        required
                    >
                    @error('tanggal')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>Status Pembayaran</span>
                    <select name="status_bayar" id="status-bayar" required>
                        <option value="tunai" @selected(old('status_bayar', 'tunai') === 'tunai')>Tunai</option>
                        <option value="utang" @selected(old('status_bayar') === 'utang')>Utang</option>
                        <option value="lunas" @selected(old('status_bayar') === 'lunas')>Lunas</option>
                    </select>
                    <span class="field-hint">Wajib diisi karena kolom database tidak memiliki nilai bawaan.</span>
                    @error('status_bayar')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>

                <label class="field">
                    <span>Jatuh Tempo (jika utang)</span>
                    <input
                        type="date"
                        name="jatuh_tempo"
                        id="jatuh-tempo"
                        value="{{ old('jatuh_tempo') }}"
                        min="{{ old('tanggal', date('Y-m-d')) }}"
                    >
                    <span class="field-hint">Wajib diisi bila status pembayaran utang.</span>
                    @error('jatuh_tempo')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </label>
            </div>
        </div>

        <div>
            <h2 class="section-title">Rincian Barang</h2>
            <p class="muted small">
                Jumlah barang baik + rusak harus sama dengan jumlah faktur.
                Stok hanya bertambah dari jumlah barang <strong>baik</strong> setelah disetujui pemilik.
            </p>
        </div>

        <div class="table-wrap">
            <table class="data detail-input-table">
                <thead>
                    <tr>
                        <th style="min-width: 260px;">Barang</th>
                        <th style="min-width: 90px;">Jumlah Faktur</th>
                        <th style="min-width: 90px;">Baik</th>
                        <th style="min-width: 90px;">Rusak</th>
                        <th style="min-width: 180px;">Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="detail-body">
                    @foreach ($detailLama as $index => $detail)
                        @include('penerimaan._detail_row', ['index' => $index, 'detail' => $detail])
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>
            <button type="button" class="btn btn-ghost" id="tambah-baris">+ Tambah Baris</button>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Pengajuan</button>
            <a href="{{ route('penerimaan.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </form>

    <template id="template-detail">
        @include('penerimaan._detail_row', ['index' => '__INDEX__', 'detail' => []])
    </template>
@endsection

@push('scripts')
    <script>
        (function () {
            const body = document.getElementById('detail-body');
            const template = document.getElementById('template-detail');
            const tombolTambah = document.getElementById('tambah-baris');

            function rapikanIndex() {
                body.querySelectorAll('.detail-row').forEach(function (row, index) {
                    row.querySelectorAll('[name]').forEach(function (input) {
                        input.name = input.name.replace(/details\[(?:__INDEX__|\d+)\]/, 'details[' + index + ']');
                    });
                });
            }

            tombolTambah.addEventListener('click', function () {
                body.appendChild(template.content.cloneNode(true));
                rapikanIndex();
            });

            body.addEventListener('click', function (event) {
                if (! event.target.classList.contains('hapus-baris')) {
                    return;
                }

                if (body.querySelectorAll('.detail-row').length <= 1) {
                    window.alert('Minimal satu baris barang harus diisi.');
                    return;
                }

                event.target.closest('tr').remove();
                rapikanIndex();
            });

            const statusBayar = document.getElementById('status-bayar');
            const jatuhTempo = document.getElementById('jatuh-tempo');

            function aturJatuhTempo() {
                jatuhTempo.required = statusBayar.value === 'utang';
            }

            statusBayar.addEventListener('change', aturJatuhTempo);
            aturJatuhTempo();
        })();
    </script>
@endpush
