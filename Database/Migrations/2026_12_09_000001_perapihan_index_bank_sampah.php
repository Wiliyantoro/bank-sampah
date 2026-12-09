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
 * Perapian index:
 * - bank_sampah_member: index (config_id, penduduk_id) untuk pencarian
 *   nasabah per penduduk di WargaController dan relasi ke tweb_penduduk.
 * - bank_sampah_audit_log: empat index yang saling tumpang (event,
 *   created_at, event+created_at, config_id+event) dipangkas menjadi dua
 *   yang benar-benar dipakai: (config_id, created_at) untuk daftar riwayat
 *   dan (config_id, event) untuk filter per jenis event.
 */
return new class () extends Migration {
    public function up(): void
    {
        // Migrasi ALTER di modul terbundel dieksekusi ulang pada setiap update
        // core karena runner tidak menyimpan state; semua operasi di-guard
        // dengan pengecekan nama index supaya idempotent.
        $memberIndexes = collect(Schema::getIndexes('bank_sampah_member'))->pluck('name');

        Schema::table('bank_sampah_member', function (Blueprint $table) use ($memberIndexes) {
            if (! $memberIndexes->contains('idx_member_config_penduduk')) {
                $table->index(['config_id', 'penduduk_id'], 'idx_member_config_penduduk');
            }
        });

        $auditIndexes = collect(Schema::getIndexes('bank_sampah_audit_log'))->pluck('name');

        Schema::table('bank_sampah_audit_log', function (Blueprint $table) use ($auditIndexes) {
            if (! $auditIndexes->contains('idx_audit_config_created')) {
                $table->index(['config_id', 'created_at'], 'idx_audit_config_created');
            }
            if (! $auditIndexes->contains('idx_audit_config_event')) {
                $table->index(['config_id', 'event'], 'idx_audit_config_event');
            }

            if ($auditIndexes->contains('bank_sampah_audit_log_event_index')) {
                $table->dropIndex('bank_sampah_audit_log_event_index');
            }
            if ($auditIndexes->contains('bank_sampah_audit_log_created_at_index')) {
                $table->dropIndex('bank_sampah_audit_log_created_at_index');
            }
            if ($auditIndexes->contains('bank_sampah_audit_log_event_created_at_index')) {
                $table->dropIndex('bank_sampah_audit_log_event_created_at_index');
            }
        });
    }

    public function down(): void
    {
        $memberIndexes = collect(Schema::getIndexes('bank_sampah_member'))->pluck('name');

        $auditIndexes = collect(Schema::getIndexes('bank_sampah_audit_log'))->pluck('name');

        Schema::table('bank_sampah_audit_log', function (Blueprint $table) use ($auditIndexes) {
            // Balikin index asli create migration agar down() konsisten
            // dengan skema pra-migrasi.
            if (! $auditIndexes->contains('bank_sampah_audit_log_event_index')) {
                $table->index('event');
            }
            if (! $auditIndexes->contains('bank_sampah_audit_log_created_at_index')) {
                $table->index('created_at');
            }
            if (! $auditIndexes->contains('bank_sampah_audit_log_event_created_at_index')) {
                $table->index(['event', 'created_at']);
            }

            if ($auditIndexes->contains('idx_audit_config_created')) {
                $table->dropIndex('idx_audit_config_created');
            }
        });

        Schema::table('bank_sampah_member', function (Blueprint $table) use ($memberIndexes) {
            if ($memberIndexes->contains('idx_member_config_penduduk')) {
                $table->dropIndex('idx_member_config_penduduk');
            }
        });
    }
};
