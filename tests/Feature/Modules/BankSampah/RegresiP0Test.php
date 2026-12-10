<?php

namespace Tests\Feature\Modules\BankSampah;

use Modules\BankSampah\Services\LaporanBankSampah;
use PHPUnit\Framework\TestCase;

class RegresiP0Test extends TestCase
{
    private function modulePath(string $relative): string
    {
        return dirname(__DIR__, 4) . '/' . $relative;
    }

    public function testDeletePermissionsUseHAndPrintUsesB(): void
    {
        $controllers = [
            'Http/Controllers/BackEnd/MemberController.php',
            'Http/Controllers/BackEnd/SampahController.php',
            'Http/Controllers/BackEnd/LokasiController.php',
            'Http/Controllers/BackEnd/KategoriController.php',
        ];

        foreach ($controllers as $controller) {
            $path = $this->modulePath($controller);
            $this->assertFileExists($path, "File $controller harus ada");
            $isi = file_get_contents($path);
            $this->assertStringNotContainsString("isCan('d')", $isi, "$controller masih pakai isCan('d')");
            $this->assertStringContainsString("isCan('h')", $isi, "$controller harus pakai isCan('h') di delete()");
        }

        $member = file_get_contents($this->modulePath('Http/Controllers/BackEnd/MemberController.php'));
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

    public function testDeleteConfirmationUsesCoreModalComponent(): void
    {
        // 4 view index: tidak ada lagi handler .btn-hapus tulisan tangan
        // (native confirm + POST manual) — konfirmasi hapus pakai komponen
        // inti: modal #confirm-delete (konfirmasi_hapus) via helper
        // bank_sampah_aksi_hapus (markup identik varian x-hapus-button).
        $views = [
            'Views/backend/kategori/index.blade.php',
            'Views/backend/sampah/index.blade.php',
            'Views/backend/member/index.blade.php',
            'Views/backend/lokasi/index.blade.php',
        ];
        foreach ($views as $v) {
            $isi = file_get_contents($this->modulePath($v));
            $this->assertStringNotContainsString(".btn-hapus'", $isi, "$v masih punya handler btn-hapus tulisan tangan");
            $this->assertStringContainsString('konfirmasi_hapus', $isi, "$v tidak include modal konfirmasi inti");
        }

        // 6 controller DataTables: pakai helper aksi bersama — nol konkatenasi anchor.
        $controllers = [
            'Http/Controllers/BackEnd/KategoriController.php',
            'Http/Controllers/BackEnd/SampahController.php',
            'Http/Controllers/BackEnd/LokasiController.php',
            'Http/Controllers/BackEnd/MemberController.php',
            'Http/Controllers/BackEnd/RewardController.php',
            'Http/Controllers/BackEnd/TransaksiController.php',
        ];
        foreach ($controllers as $c) {
            $isi = file_get_contents($this->modulePath($c));
            $this->assertStringNotContainsString('<a href', $isi, "$c masih konkatenasi anchor aksi tulisan tangan");
            $this->assertStringContainsString('bank_sampah_aksi_', $isi, "$c tidak pakai helper aksi bersama");
        }
    }

    public function testNoDeadScopeDesaCallsRemain(): void
    {
        // scopeDesa() dihapus dari semua model (PR #140 — pakai App\Traits\Author
        // + global scope ConfigId). Call site `::desa()` yang tertinggal =
        // BadMethodCallException fatal saat runtime. Regression guard #140
        // hanya mengganti call site di controller; 3 di Services lolos
        // (ProsesSetorAction/ProsesTarikAction) — test ini mengunci semuanya.
        $dirs = ['Http', 'Services', 'Models'];
        $hits = [];

        foreach ($dirs as $dir) {
            $base = $this->modulePath($dir);
            if (! is_dir($base)) {
                continue;
            }
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base));
            foreach ($files as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $isi = file_get_contents($file->getPathname());
                    if (str_contains($isi, '::desa(') || str_contains($isi, 'scopeDesa')) {
                        $hits[] = str_replace($this->modulePath(''), '', $file->getPathname());
                    }
                }
            }
        }

        $this->assertSame([], $hits, 'Panggilan ::desa()/scopeDesa tersisa setelah scope dihapus: ' . implode(', ', $hits));
    }

    public function testPsr4NamespaceMatchesDirectoryForAllModuleClasses(): void
    {
        // Guard PSR-4: namespace dideklarasikan harus sesuai lokasi file —
        // RewardTipeEnum pernah salah namespace (Exceptions padahal di Enums/)
        // akibat copy-paste: cast RewardModel gagal resolve saat runtime dan
        // CI lint/phpcs tidak menangkapnya. Controller global-namespace dan
        // stubs/ (multi-namespace block, bukan PSR-4) dikecualikan.
        $root = dirname(__DIR__, 4);
        $skip = ['/.git/', '/tests/', '/vendor/', '/stubs/'];
        $mismatches = [];

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        foreach ($files as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $path = $file->getPathname();
            foreach ($skip as $s) {
                if (str_contains($path, $s)) {
                    continue 2;
                }
            }
            $src = file_get_contents($path);
            if (! preg_match('/^namespace\s+([^;]+);/m', $src, $m)) {
                continue; // global namespace
            }
            $rel      = substr($path, strlen($root) + 1);
            $expected = 'Modules\\BankSampah\\' . str_replace('/', '\\', dirname($rel));
            if ($expected === 'Modules\\BankSampah' && $m[1] !== 'Modules\BankSampah') {
                // file di root modul
            }
            if (trim($m[1]) !== $expected) {
                $mismatches[] = $rel . ' ns=' . trim($m[1]) . ' expected=' . $expected;
            }
        }

        $this->assertSame([], $mismatches, 'Namespace tidak cocok dengan lokasi file (PSR-4): ' . implode('; ', $mismatches));
    }

    public function testDashboardCacheKeyIsConsistentForSingleDigitMonths(): void
    {
        self::assertSame('banksampah_dash_1_202605', LaporanBankSampah::cacheKeyDashboard(1, 5, 2026));
        self::assertSame('banksampah_dash_1_202601', LaporanBankSampah::cacheKeyDashboard(1, 1, 2026));
        self::assertSame('banksampah_dash_1_202609', LaporanBankSampah::cacheKeyDashboard(1, 9, 2026));
    }

    public function testDailyReportDateFormatZeroPadsMonth(): void
    {
        $isi = file_get_contents($this->modulePath('Services/LaporanBankSampah.php'));
        self::assertStringContainsString("sprintf('%04d-%02d-%02d'", $isi);
        self::assertStringNotContainsString("sprintf('%s-%s-%02d'", $isi);
    }

    public function testWargaFallbackUsesShareLinkAndProvidesMandiriLoginValue(): void
    {
        $view = file_get_contents($this->modulePath('Views/frontend/warga/index.blade.php'));
        self::assertStringContainsString('tautan share-link', $view);
        self::assertStringNotContainsString('Dashboard nasabah diakses lewat akun', $view);

        $controller = file_get_contents($this->modulePath('Http/Controllers/FrontEnd/WargaController.php'));
        $viewReturnCount = preg_match_all(
            "/return view\\('banksampah::frontend\\.warga\\.index'/",
            $controller
        );
        $loginValueCount = substr_count($controller, "'mandiriLogin'  => null");
        self::assertSame($viewReturnCount, $loginValueCount, 'Setiap render view harus mendefinisikan mandiriLogin.');
        self::assertStringContainsString('validateExpiringToken($token, $configId)', $controller);
        self::assertStringContainsString('app(ShareLinkSession::class)->start(', $controller);
    }

    public function testMandiriAuthenticatedMemberLookupWaitsForIssue112(): void
    {
        self::markTestSkipped('Dashboard warga auth(penduduk) belum diperbaiki; lihat issue #112.');
    }
}
