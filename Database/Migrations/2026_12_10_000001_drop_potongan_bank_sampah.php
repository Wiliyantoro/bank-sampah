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

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop kolom potongan dari bank_sampah_transaksi — dead code, selalu 0, tidak pernah ditulis/dibaca runtime.
        if (Schema::hasColumn('bank_sampah_transaksi', 'potongan')) {
            Schema::table('bank_sampah_transaksi', static function (Blueprint $table): void {
                $table->dropColumn('potongan');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore kolom untuk rollback.
        if (! Schema::hasColumn('bank_sampah_transaksi', 'potongan')) {
            Schema::table('bank_sampah_transaksi', static function (Blueprint $table): void {
                $table->decimal('potongan', 15, 2)->default(0)->after('bayar');
            });
        }
    }
};
