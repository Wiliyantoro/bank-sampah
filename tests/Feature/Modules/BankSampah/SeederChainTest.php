<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Tests\Feature\Modules\BankSampah;

use Illuminate\Support\Facades\DB;
use Modules\BankSampah\Database\Seeders\KategoriSeeder;
use Modules\BankSampah\Database\Seeders\SampahSeeder;
use Modules\BankSampah\Tests\TestCase;

/**
 * Test rantai seeder master (Kategori → Sampah) — acceptance fix import
 * KategoriModel di SampahSeeder. Sebelum fix: resolveKategoriMap()
 * referencing class tanpa import → "Class not found" fatal saat seeding.
 */
class SeederChainTest extends TestCase
{
    public function testKategoriSeederCreatesSixDefaults(): void
    {
        $this->createBankSampahTables();

        app(KategoriSeeder::class)->run();

        $this->assertSame(6, DB::table('bank_sampah_kategori')->count());
        $this->assertNotEmpty(
            DB::table('bank_sampah_kategori')->pluck('nama')->all(),
            'nama kategori terisi'
        );
    }

    public function testSampahSeederResolvesKategoriAndSeedsWithZeroPrices(): void
    {
        $this->createBankSampahTables();

        app(KategoriSeeder::class)->run();
        app(SampahSeeder::class)->run();   // ← tanpa import fix: Class not found

        $count = DB::table('bank_sampah_sampah')->count();
        $this->assertGreaterThan(0, $count, 'jenis sampah ter-seed');

        // Kontrak #129/#144: harga contoh 0 (desa konfirmasi sendiri)
        $nonZero = DB::table('bank_sampah_sampah')
            ->where('harga_beli', '!=', 0)
            ->orWhere('harga_jual', '!=', 0)
            ->count();
        $this->assertSame(0, $nonZero, 'harga seed harus 0');

        // Semua kategori_id ter-resolve (bukan null/0)
        $unresolved = DB::table('bank_sampah_sampah')->where(function ($q) {
            $q->whereNull('kategori_id')->orWhere('kategori_id', 0);
        })->count();
        $this->assertSame(0, $unresolved, 'kategori_id harus ter-resolve');
    }

    public function testSeedersAreIdempotentPerVillage(): void
    {
        $this->createBankSampahTables();

        app(KategoriSeeder::class)->run();
        app(SampahSeeder::class)->run();
        $kategoriPertama = DB::table('bank_sampah_kategori')->count();
        $sampahPertama = DB::table('bank_sampah_sampah')->count();

        // Run kedua (updateOrCreate) — tidak menduplikasi
        app(KategoriSeeder::class)->run();
        app(SampahSeeder::class)->run();

        $this->assertSame($kategoriPertama, DB::table('bank_sampah_kategori')->count());
        $this->assertSame($sampahPertama, DB::table('bank_sampah_sampah')->count());
    }
}
