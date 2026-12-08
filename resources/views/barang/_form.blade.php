@php($isEdit = isset($barang))
<form
    method="POST"
    action="{{ $isEdit ? route('barang.update', $barang->kode) : route('barang.store') }}"
    class="form-card"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="form-grid">
        <label class="field">
            <span>Kode Barang</span>
            @if ($isEdit)
                <input type="text" value="{{ $barang->kode }}" class="readonly-input" readonly>
                <span class="field-hint">Kode barang adalah kunci data dan tidak dapat diubah.</span>
            @else
                <input
                    type="text"
                    name="kode"
                    value="{{ old('kode') }}"
                    maxlength="20"
                    autocomplete="off"
                    placeholder="Contoh: B006"
                    required
                    autofocus
                >
                <span class="field-hint">Huruf, angka, titik, garis bawah, atau tanda hubung. Maksimal 20 karakter.</span>
                @error('kode')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            @endif
        </label>

        <label class="field">
            <span>Nama Barang</span>
            <input
                type="text"
                name="nama"
                value="{{ old('nama', $isEdit ? $barang->nama : '') }}"
                maxlength="100"
                required
            >
            @error('nama')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </label>

        <label class="field">
            <span>Kategori</span>
            <input
                type="text"
                name="kategori"
                list="daftar-kategori"
                value="{{ old('kategori', $isEdit ? $barang->kategori : '') }}"
                maxlength="50"
                required
            >
            <datalist id="daftar-kategori">
                @foreach ($kategori as $namaKategori)
                    <option value="{{ $namaKategori }}"></option>
                @endforeach
            </datalist>
            @error('kategori')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </label>

        <label class="field">
            <span>Satuan</span>
            <input
                type="text"
                name="satuan"
                list="daftar-satuan"
                value="{{ old('satuan', $isEdit ? $barang->satuan : '') }}"
                maxlength="30"
                required
            >
            <datalist id="daftar-satuan">
                @foreach ($satuan as $namaSatuan)
                    <option value="{{ $namaSatuan }}"></option>
                @endforeach
            </datalist>
            @error('satuan')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </label>

        <label class="field">
            <span>Harga Beli (Rp)</span>
            <input
                type="number"
                name="harga_beli"
                value="{{ old('harga_beli', $isEdit ? $barang->harga_beli : '') }}"
                min="0"
                step="0.01"
                inputmode="decimal"
                required
            >
            @error('harga_beli')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </label>

        <label class="field">
            <span>Harga Jual (Rp)</span>
            <input
                type="number"
                name="harga_jual"
                value="{{ old('harga_jual', $isEdit ? $barang->harga_jual : '') }}"
                min="0"
                step="0.01"
                inputmode="decimal"
                required
            >
            <span class="field-hint">Harga jual tidak boleh lebih rendah dari harga beli.</span>
            @error('harga_jual')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </label>

        @if ($isEdit)
            <div class="field">
                <span>Stok Saat Ini</span>
                <input type="text" value="{{ number_format($barang->stok, 0, ',', '.') }}" class="readonly-input" readonly>
                <span class="field-hint">
                    Stok tidak dapat diubah dari halaman ini. Stok berubah melalui penerimaan
                    yang diverifikasi atau aplikasi desktop PBTG.
                </span>
            </div>
        @else
            <label class="field">
                <span>Stok Awal</span>
                <input
                    type="number"
                    name="stok"
                    value="{{ old('stok', 0) }}"
                    min="0"
                    step="1"
                    inputmode="numeric"
                    required
                >
                @error('stok')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </label>
        @endif

        <label class="field">
            <span>Stok Minimum</span>
            <input
                type="number"
                name="stok_minimum"
                value="{{ old('stok_minimum', $isEdit ? $barang->stok_minimum : 0) }}"
                min="0"
                step="1"
                inputmode="numeric"
                required
            >
            <span class="field-hint">Barang ditandai menipis bila stok di bawah nilai ini.</span>
            @error('stok_minimum')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </label>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' }}
        </button>
        <a href="{{ route('barang.index') }}" class="btn btn-ghost">Batal</a>
    </div>
</form>
