<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index komposit untuk filter periode (whereBetween created_at) dan filter
 * tipe agar query laporan tidak full-scan.
 */
return new class () extends Migration {
    public function up(): void
    {
        // Migrasi ALTER di modul terbundel dieksekusi ulang pada setiap update
        // core karena runner tidak menyimpan state; index yang sudah ada dari
        // jalur lain membuat ALTER polos gagal errno 1061 Duplicate key name.
        // Semua operasi di sini di-guard dengan pengecekan nama index.
        $indexes = collect(Schema::getIndexes('bank_sampah_transaksi'))->pluck('name');

        Schema::table('bank_sampah_transaksi', function (Blueprint $table) use ($indexes) {
            if (! $indexes->contains('idx_transaksi_config_tanggal')) {
                $table->index(['config_id', 'created_at'], 'idx_transaksi_config_tanggal');
            }
            if (! $indexes->contains('idx_transaksi_config_tipe_tanggal')) {
                $table->index(['config_id', 'tipe', 'created_at'], 'idx_transaksi_config_tipe_tanggal');
            }

            // create migration membuat index identik dengan nama lain
            // (_date/_tipe); tanpa pembongkaran ini fresh install membawa
            // 4 index untuk 2 definisi kolom yang sama (overhead tulis dua
            // kali). Nama _tanggal/_tipe_tanggal dijadikan satu-satunya.
            if ($indexes->contains('idx_transaksi_config_date')) {
                $table->dropIndex('idx_transaksi_config_date');
            }
            if ($indexes->contains('idx_transaksi_config_tipe')) {
                $table->dropIndex('idx_transaksi_config_tipe');
            }
        });
    }

    public function down(): void
    {
        // down() juga di-guard — dropIndex pada index yang tidak ada
        // akan gagal sama kerasnya.
        $indexes = collect(Schema::getIndexes('bank_sampah_transaksi'))->pluck('name');

        Schema::table('bank_sampah_transaksi', function (Blueprint $table) use ($indexes) {
            if ($indexes->contains('idx_transaksi_config_tanggal')) {
                $table->dropIndex('idx_transaksi_config_tanggal');
            }
            if ($indexes->contains('idx_transaksi_config_tipe_tanggal')) {
                $table->dropIndex('idx_transaksi_config_tipe_tanggal');
            }

            // Balikin index _date/_tipe milik create migration agar down()
            // konsisten dengan skema pra-migrasi.
            if (! $indexes->contains('idx_transaksi_config_date')) {
                $table->index(['config_id', 'created_at'], 'idx_transaksi_config_date');
            }
            if (! $indexes->contains('idx_transaksi_config_tipe')) {
                $table->index(['config_id', 'tipe', 'created_at'], 'idx_transaksi_config_tipe');
            }
        });
    }
};
