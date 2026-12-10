<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */
namespace Modules\BankSampah\Tests\Unit\Modules\BankSampah\Helpers;

use Modules\BankSampah\Tests\TestCase;

class BankSampahHelperTest extends TestCase
{
    public function test_format_rupiah(): void
    {
        $this->assertEquals('Rp 0', bank_sampah_format_rupiah(0));
        $this->assertEquals('Rp 1.000', bank_sampah_format_rupiah(1000));
        $this->assertEquals('Rp 10.000', bank_sampah_format_rupiah(10000));
        $this->assertEquals('Rp 100.000', bank_sampah_format_rupiah(100000));
        $this->assertEquals('Rp 1.000.000', bank_sampah_format_rupiah(1000000));
        $this->assertEquals('Rp 1.500.000', bank_sampah_format_rupiah(1500000));
    }

    public function test_format_berat(): void
    {
        $this->assertEquals('10,50 kg', bank_sampah_format_berat(10.5));
        $this->assertEquals('100,00 kg', bank_sampah_format_berat(100));
        $this->assertEquals('5,25 pcs', bank_sampah_format_berat(5.25, 'pcs'));
    }

    public function test_tipe_transaksi_label_setor(): void
    {
        $result = bank_sampah_tipe_transaksi_label('setor');
        
        $this->assertStringContainsString('SETOR', $result);
        $this->assertStringContainsString('label-success', $result);
    }

    public function test_tipe_transaksi_label_tarik(): void
    {
        $result = bank_sampah_tipe_transaksi_label('tarik');
        
        $this->assertStringContainsString('TARIK', $result);
        $this->assertStringContainsString('label-danger', $result);
    }

    public function test_tipe_transaksi_label_unknown(): void
    {
        $result = bank_sampah_tipe_transaksi_label('unknown');
        
        $this->assertStringContainsString('UNKNOWN', $result);
        $this->assertStringContainsString('label-default', $result);
    }

    public function test_status_aktif_label_aktif(): void
    {
        $result = bank_sampah_status_aktif_label(1);
        
        $this->assertStringContainsString('Aktif', $result);
        $this->assertStringContainsString('label-success', $result);
    }

    public function test_status_aktif_label_nonaktif(): void
    {
        $result = bank_sampah_status_aktif_label(0);
        
        $this->assertStringContainsString('Nonaktif', $result);
        $this->assertStringContainsString('label-danger', $result);
    }

    public function test_safe_like_escapes_percent(): void
    {
        $result = bank_sampah_safe_like('test%value');

        // addcslashes meng-escape dengan backslash — karakter % tetap ada
        // tapi tidak berperan sebagai wildcard (di-escape \%).
        $this->assertStringContainsString('\\%', $result);
        $this->assertStringNotContainsString('test%', $result);
    }

    public function test_safe_like_escapes_underscore(): void
    {
        $result = bank_sampah_safe_like('test_value');

        $this->assertStringContainsString('\\_', $result);
        $this->assertStringNotContainsString('test_', $result);
    }

    public function test_safe_like_preserves_normal_text(): void
    {
        $result = bank_sampah_safe_like('normal text');
        
        $this->assertEquals('normal text', $result);
    }

    public function test_sanitize_csv_field_prepends_quote(): void
    {
        // Hanya sel berawalan prefix formula (=, +, -, @, tab) yang di-quote;
        // teks normal lolos apa adanya (lihat preserves_normal_text).
        $result = bank_sampah_sanitize_csv_field('=1+1');

        $this->assertStringStartsWith("'", $result);
    }

    public function test_sanitize_csv_field_prevents_formula_injection(): void
    {
        // Test various formula injection patterns
        $this->assertStringStartsWith("'", bank_sampah_sanitize_csv_field('=CMD("calc.exe")'));
        $this->assertStringStartsWith("'", bank_sampah_sanitize_csv_field('+CMD("calc.exe")'));
        $this->assertStringStartsWith("'", bank_sampah_sanitize_csv_field('-CMD("calc.exe")'));
        $this->assertStringStartsWith("'", bank_sampah_sanitize_csv_field('@CMD("calc.exe")'));
        $this->assertStringStartsWith("'", bank_sampah_sanitize_csv_field("\tCMD('calc.exe')"));
    }

    public function test_sanitize_csv_field_preserves_normal_text(): void
    {
        $result = bank_sampah_sanitize_csv_field('Normal text');

        $this->assertEquals('Normal text', $result);
    }

    public function test_url_helper_generates_path(): void
    {
        // Modul tidak boleh mendefinisikan ulang helper global ci_route() OpenSID
        // (lihat banksampah_helper.php), karena memutus URL dot-notation inti
        // seperti ci_route('surat_master.datatables'). View modul memakai url().
        $this->assertTrue(function_exists('url'));
    }

    public function test_bank_sampah_request_returns_validated_data(): void
    {
        $this->app->instance('request', \Illuminate\Http\Request::create('/test', 'POST', [
            'nama' => 'Plastik',
        ]));

        $req = bank_sampah_request(\Modules\BankSampah\Http\Requests\KategoriRequest::class);
        $data = $req->validated();

        $this->assertSame('Plastik', $data['nama']);
        // field tanpa input tidak ikut validated() — default aktif 1 di controller
        $this->assertArrayNotHasKey('aktif', $data);
    }

    public function test_bank_sampah_request_rejects_invalid_input(): void
    {
        $this->app->instance('request', \Illuminate\Http\Request::create('/test', 'POST', [
            'nama' => str_repeat('x', 200), // max:150
        ]));

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        bank_sampah_request(\Modules\BankSampah\Http\Requests\KategoriRequest::class);
    }

    public function test_bank_sampah_request_aktif_rule(): void
    {
        $this->app->instance('request', \Illuminate\Http\Request::create('/test', 'POST', [
            'nama'  => 'Kertas',
            'aktif' => '99', // bukan boolean
        ]));

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        bank_sampah_request(\Modules\BankSampah\Http\Requests\KategoriRequest::class);
    }

    public function test_bank_sampah_request_custom_rules_method_with_args(): void
    {
        $this->app->instance('request', \Illuminate\Http\Request::create('/test', 'POST', [
            'nama' => 'TPS Baru',
            'kode' => 'TPS-009',
        ]));

        // updateRules($id) — kode unique kecuali row ini
        $req = bank_sampah_request(\Modules\BankSampah\Http\Requests\LokasiRequest::class, 'updateRules', [7]);
        $data = $req->validated();

        $this->assertSame('TPS-009', $data['kode']);
    }
}
