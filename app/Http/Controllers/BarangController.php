<?php

namespace App\Http\Controllers;

use App\Http\Requests\Barang\StoreBarangRequest;
use App\Http\Requests\Barang\UpdateBarangRequest;
use App\Models\Barang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BarangController extends Controller
{
    private const KOLOM_SNAPSHOT = [
        'kode',
        'nama',
        'kategori',
        'satuan',
        'harga_beli',
        'harga_jual',
        'stok',
        'stok_minimum',
        'aktif',
    ];

    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');

        $query = Barang::query()->cari($kataKunci);

        if ($status === 'aktif') {
            $query->where('aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('aktif', false);
        } elseif ($status === 'menipis') {
            $query->where('aktif', true)->menipis();
        }

        $barang = $query->orderBy('kode')->paginate(10)->withQueryString();

        $ringkasan = [
            'total' => Barang::count(),
            'aktif' => Barang::where('aktif', true)->count(),
            'nonaktif' => Barang::where('aktif', false)->count(),
            'menipis' => Barang::where('aktif', true)->menipis()->count(),
        ];

        return view('barang.index', compact('barang', 'ringkasan', 'kataKunci', 'status'));
    }

    public function create(): View
    {
        $kategori = Barang::query()->select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');
        $satuan = Barang::query()->select('satuan')->distinct()->orderBy('satuan')->pluck('satuan');

        return view('barang.create', compact('kategori', 'satuan'));
    }

    public function store(StoreBarangRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['aktif'] = true;

        DB::transaction(function () use ($data, $request) {
            Barang::create($data);

            $this->catatJejak(
                $request->user()->id,
                'TAMBAH_BARANG',
                null,
                $data,
                'Menambah barang baru melalui web'
            );
        });

        return redirect()
            ->route('barang.index')
            ->with('status', 'Barang ' . $data['kode'] . ' berhasil ditambahkan.');
    }

    public function edit(string $kode): View
    {
        $barang = Barang::findOrFail($kode);

        $kategori = Barang::query()->select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');
        $satuan = Barang::query()->select('satuan')->distinct()->orderBy('satuan')->pluck('satuan');

        return view('barang.edit', compact('barang', 'kategori', 'satuan'));
    }

    public function update(UpdateBarangRequest $request, string $kode): RedirectResponse
    {
        $barang = Barang::findOrFail($kode);
        $data = $request->validated();

        $sebelum = $barang->only(self::KOLOM_SNAPSHOT);

        $barang->fill($data);
        $sesudah = $barang->only(self::KOLOM_SNAPSHOT);

        $hargaBerubah = (float) $sebelum['harga_beli'] !== (float) $sesudah['harga_beli']
            || (float) $sebelum['harga_jual'] !== (float) $sesudah['harga_jual'];

        $kolomNonHarga = ['nama', 'kategori', 'satuan', 'stok_minimum'];
        $perubahanNonHarga = [];

        foreach ($kolomNonHarga as $kolom) {
            if ((string) $sebelum[$kolom] !== (string) $sesudah[$kolom]) {
                $perubahanNonHarga[$kolom] = [
                    'lama' => $sebelum[$kolom],
                    'baru' => $sesudah[$kolom],
                ];
            }
        }

        if (! $hargaBerubah && $perubahanNonHarga === []) {
            return redirect()
                ->route('barang.index')
                ->with('status', 'Tidak ada perubahan pada barang ' . $kode . '.');
        }

        DB::transaction(function () use (
            $barang,
            $request,
            $kode,
            $hargaBerubah,
            $perubahanNonHarga,
            $sebelum,
            $sesudah
        ) {
            if (DB::getDriverName() === 'mysql') {
                // Trigger tg_barang_au memakai variabel sesi ini untuk jejak perubahan harga.
                DB::statement('SET @pengguna_id = ' . (int) $request->user()->id);
                DB::statement(
                    'SET @alasan_ubah = ' . DB::getPdo()->quote(
                        'Mengubah harga barang ' . $kode . ' melalui web'
                    )
                );
            }

            $barang->save();

            if ($hargaBerubah) {
                $harga = [
                    'harga_beli' => $sesudah['harga_beli'],
                    'harga_jual' => $sesudah['harga_jual'],
                ];

                if (DB::getDriverName() !== 'mysql') {
                    // SQLite tidak memiliki trigger; catat manual agar perilaku tetap teruji.
                    $this->catatJejak(
                        $request->user()->id,
                        'UBAH_HARGA',
                        [
                            'harga_beli' => $sebelum['harga_beli'],
                            'harga_jual' => $sebelum['harga_jual'],
                        ],
                        $harga,
                        'Mengubah harga barang ' . $kode . ' melalui web'
                    );
                }
            }

            if ($perubahanNonHarga !== []) {
                $this->catatJejak(
                    $request->user()->id,
                    'UBAH_BARANG',
                    array_map(fn ($item) => $item['lama'], $perubahanNonHarga),
                    array_map(fn ($item) => $item['baru'], $perubahanNonHarga),
                    'Mengubah data barang ' . $kode . ' melalui web'
                );
            }
        });

        return redirect()
            ->route('barang.index')
            ->with('status', 'Barang ' . $kode . ' berhasil diperbarui.');
    }

    public function status(Request $request, string $kode): RedirectResponse
    {
        $validated = $request->validate([
            'aktif' => ['required', 'boolean'],
        ]);

        $barang = Barang::findOrFail($kode);
        $aktifBaru = (bool) $validated['aktif'];

        if ((bool) $barang->aktif === $aktifBaru) {
            return back()->with('status', 'Status barang ' . $kode . ' tidak berubah.');
        }

        $aktifLama = (bool) $barang->aktif;

        DB::transaction(function () use ($barang, $request, $kode, $aktifBaru, $aktifLama) {
            $barang->aktif = $aktifBaru;
            $barang->save();

            $this->catatJejak(
                $request->user()->id,
                $aktifBaru ? 'AKTIFKAN_BARANG' : 'NONAKTIFKAN_BARANG',
                ['aktif' => $aktifLama ? 1 : 0],
                ['aktif' => $aktifBaru ? 1 : 0],
                ($aktifBaru ? 'Mengaktifkan' : 'Menonaktifkan') . ' barang ' . $kode . ' melalui web'
            );
        });

        return back()->with(
            'status',
            'Barang ' . $kode . ' berhasil ' . ($aktifBaru ? 'diaktifkan' : 'dinonaktifkan') . '.'
        );
    }

    private function catatJejak(
        ?int $penggunaId,
        string $aksi,
        ?array $nilaiLama,
        ?array $nilaiBaru,
        string $alasan
    ): void {
        DB::table('jejak_perubahan')->insert([
            'pengguna_id' => $penggunaId,
            'tabel' => 'barang',
            'aksi' => $aksi,
            'nilai_lama' => $nilaiLama === null ? null : $this->formatNilai($nilaiLama),
            'nilai_baru' => $nilaiBaru === null ? null : $this->formatNilai($nilaiBaru),
            'alasan' => $alasan,
        ]);
    }

    private function formatNilai(array $data): string
    {
        $bagian = [];

        foreach ($data as $kolom => $nilai) {
            if (is_bool($nilai)) {
                $nilai = $nilai ? 1 : 0;
            }

            $bagian[] = $kolom . '=' . $nilai;
        }

        return implode('; ', $bagian);
    }
}
