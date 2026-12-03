<?php

namespace Modules\BankSampah\Tests\Feature\BankSampah;

use Modules\BankSampah\Tests\TestCase;
use Modules\BankSampah\Services\LaporanBankSampah;

/**
 * Tes regresi 4 butir P0 issue #107 (rilis 1 Desember 2026).
 *
 * Butir yang sudah diperbaiki:
 * 1. isCan('d') -> isCan('h') di 4 controller (#108)
 * 2. Format tanggal rekap sprintf('%04d-%02d-%02d') (#109)
 * 3. Kunci cache dashboard disatukan (#110)
 *
 * Butir yang belum diperbaiki (skip sementara, dikerjakan di #112):
 * 4. Dashboard warga pakai auth('penduduk')
 */
class RegresiP0Test extends TestCase
{
    /** @test */
    public function hapus_pakai_isCan_h_bukan_isCan_d()
    {
        $controllers = [
            'Modules/BankSampah/Http/Controllers/BackEnd/MemberController.php',
            'Modules/BankSampah/Http/Controllers/BackEnd/SampahController.php',
            'Modules/BankSampah/Http/Controllers/BackEnd/LokasiController.php',
            'Modules/BankSampah/Http/Controllers/BackEnd/KategoriController.php',
        ];

        foreach ($controllers as $controller) {
            $path = base_path($controller);
            $this->assertFileExists($path, "File $controller harus ada");
            $isi = file_get_contents($path);
            $this->assertStringNotContainsString(
                "isCan('d')",
                $isi,
                "$controller masih pakai isCan('d')"
            );
            $this->assertStringContainsString(
                "isCan('h')",
                $isi,
                "$controller harus pakai isCan('h') di delete()"
            );
        }

        $member = file_get_contents(base_path('Modules/BankSampah/Http/Controllers/BackEnd/MemberController.php'));
        $this->assertMatchesRegularExpression(
            "/if \\(can\\('b'\\)\\).*?bank-sampah\\.member\\.kartu/s",
            $member,
            'Cetak Kartu harus digating hak baca (can(b))'
        );
        $this->assertMatchesRegularExpression(
            "/if \\(can\\('h'\\)\\).*?bank-sampah\\.member\\.delete/s",
            $member,
            'Hapus nasabah harus digating hak hapus (can(h))'
        );
    }

    /** @test */
    public function kunci_cache_dashboard_disatukan_dan_konsisten()
    {
        $kunci = LaporanBankSampah::cacheKeyDashboard(1, 5, 2026);
        $this->assertSame('banksampah_dash_1_202605', $kunci);

        // Bulan Januari–September harus nol depan agar cocok DATE(created_at)
        $kunciJan = LaporanBankSampah::cacheKeyDashboard(1, 1, 2026);
        $this->assertSame('banksampah_dash_1_202601', $kunciJan);

        $kunciSep = LaporanBankSampah::cacheKeyDashboard(1, 9, 2026);
        $this->assertSame('banksampah_dash_1_202609', $kunciSep);
    }

    /** @test */
    public function format_tanggal_rekap_pakai_nol_depan_bulan()
    {
        $path = base_path('Modules/BankSampah/Services/LaporanBankSampah.php');
        $isi = file_get_contents($path);
        $this->assertStringContainsString(
            "sprintf('%04d-%02d-%02d'",
            $isi,
            'LaporanBankSampah harus pakai sprintf nol depan untuk bulan'
        );
        $this->assertStringNotContainsString(
            "sprintf('%s-%s-%02d'",
            $isi,
            'LaporanBankSampah tidak boleh pakai sprintf tanpa nol depan bulan'
        );
    }

    /** @test */
    public function dashboard_warga_masih_di_skip_sampai_issue_112_selesai()
    {
        $this->markTestSkipped(
            'Dashboard warga pakai auth(penduduk) belum diperbaiki — lihat issue #112.'
        );
    }
}
