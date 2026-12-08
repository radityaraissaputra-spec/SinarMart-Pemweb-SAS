<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Pengaman: test tidak boleh menyentuh MySQL SinarMart.
        if (config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:') {
            $this->fail('Test harus memakai SQLite :memory:, bukan database MySQL.');
        }

        $this->createSinarMartSchema();
    }

    /**
     * Skema minimal untuk test autentikasi/portal pada SQLite terisolasi.
     * Tidak menjalankan migration dan tidak menyentuh MySQL.
     */
    private function createSinarMartSchema(): void
    {
        Schema::dropIfExists('jejak_perubahan');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('pesanan_pemasok');
        Schema::dropIfExists('detail_penerimaan');
        Schema::dropIfExists('penerimaan');
        Schema::dropIfExists('retur');
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('shift');
        Schema::dropIfExists('pemasok');
        Schema::dropIfExists('pengguna');

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('username', 50)->unique();
            $table->string('password_hash', 255);
            $table->string('peran', 20);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('pemasok', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('kontak', 50)->nullable();
            $table->unsignedBigInteger('pengguna_id')->nullable()->unique();
        });

        Schema::create('shift', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kasir_id');
            $table->dateTime('waktu_buka');
            $table->dateTime('waktu_tutup')->nullable();
            $table->decimal('modal_awal', 12, 2)->default(0);
            $table->decimal('uang_fisik', 12, 2)->nullable();
            $table->decimal('selisih', 12, 2)->nullable();
            $table->boolean('terkunci')->default(false);
            $table->text('catatan_klarifikasi')->nullable();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 30)->unique();
            $table->string('kunci_idempoten', 100)->nullable()->unique();
            $table->unsignedBigInteger('shift_id');
            $table->dateTime('waktu');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('metode_bayar', 20)->default('tunai');
            $table->decimal('nominal_bayar', 12, 2)->default(0);
            $table->decimal('kembalian', 12, 2)->default(0);
            $table->string('status', 20)->default('lunas');
        });

        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaksi_id');
            $table->string('kode_barang', 20);
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan', 12, 2)->default(0);
            $table->decimal('harga_beli', 12, 2)->default(0);
        });

        Schema::create('retur', function (Blueprint $table) {
            $table->id();
            $table->string('no_retur', 30)->unique();
            $table->unsignedBigInteger('transaksi_id');
            $table->string('kode_barang', 20);
            $table->unsignedInteger('jumlah');
            $table->dateTime('waktu_pengajuan')->nullable();
            $table->text('alasan');
            $table->string('tindakan', 20);
            $table->boolean('layak_jual')->default(false);
            $table->string('status', 20)->default('menunggu');
            $table->unsignedBigInteger('disetujui_oleh')->nullable();
        });

        Schema::create('penerimaan', function (Blueprint $table) {
            $table->id();
            $table->string('no_faktur', 50)->unique();
            $table->unsignedBigInteger('pemasok_id');
            $table->date('tanggal');
            $table->string('status_verifikasi', 20)->default('menunggu');
            $table->string('status_bayar', 20);
            $table->date('jatuh_tempo')->nullable();
            $table->date('dibayar_pada')->nullable();
            $table->unsignedBigInteger('dibuat_oleh');
            $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
        });

        Schema::create('detail_penerimaan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('penerimaan_id');
            $table->string('kode_barang', 20);
            $table->unsignedInteger('jumlah_faktur');
            $table->unsignedInteger('jumlah_baik');
            $table->unsignedInteger('jumlah_rusak')->default(0);
            $table->text('catatan')->nullable();
        });

        Schema::create('pesanan_pemasok', function (Blueprint $table) {
            $table->id();
            $table->string('no_pesanan', 50)->unique();
            $table->unsignedBigInteger('pemasok_id');
            $table->string('kode_barang', 20);
            $table->unsignedInteger('jumlah');
            $table->string('status', 20)->default('diajukan');
            $table->dateTime('tanggal_pesan');
            $table->dateTime('tanggal_konfirmasi')->nullable();
            $table->string('no_faktur_pemasok', 50)->nullable();
            $table->unsignedBigInteger('penerimaan_id')->nullable();
            $table->unsignedBigInteger('dibuat_oleh');
            $table->unsignedBigInteger('dikonfirmasi_oleh')->nullable();
            $table->text('catatan')->nullable();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->string('kode', 20)->primary();
            $table->string('nama', 100);
            $table->string('kategori', 50);
            $table->string('satuan', 30);
            $table->decimal('harga_beli', 12, 2);
            $table->decimal('harga_jual', 12, 2);
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('stok_minimum')->default(0);
            $table->boolean('aktif')->default(true);
        });

        Schema::create('jejak_perubahan', function (Blueprint $table) {
            $table->id();
            $table->dateTime('waktu')->useCurrent();
            $table->unsignedBigInteger('pengguna_id')->nullable();
            $table->string('tabel', 50);
            $table->string('aksi', 50);
            $table->longText('nilai_lama')->nullable();
            $table->longText('nilai_baru')->nullable();
            $table->text('alasan')->nullable();
        });
    }
}
