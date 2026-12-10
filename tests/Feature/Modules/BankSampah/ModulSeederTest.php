<?php

namespace Tests\Feature\Modules\BankSampah;

use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use Illuminate\Support\Facades\DB;
use Modules\BankSampah\Database\Seeders\ModulSeeder;

class ModulSeederTest extends LaravelTestCase
{
    public function createApplication()
    {
        $bootstrap = dirname(dirname(__DIR__, 4), 2) . '/bootstrap/app.php';
        if (! is_file($bootstrap)) {
            $this->markTestSkipped('Full app bootstrap tidak tersedia (test dijalankan di luar app OpenSID).');
        }
        $app = require $bootstrap;
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        return $app;
    }

    public function testRerunningSeederRestoresParentAndSubmenus(): void
    {
        $connection = DB::connection();
        $database = (string) $connection->getDatabaseName();
        if (! preg_match('/(^|_)test($|_)/i', $database)) {
            self::markTestSkipped('ModulSeeder integration test requires an isolated database with "test" in its name.');
        }

        $connection->beginTransaction();
        try {
            $configId = (int) identitas('id');
            $seeder = app(ModulSeeder::class);
            $seeder->run();

            $moduleRows = DB::table('setting_modul')
                ->where('config_id', $configId)
                ->where('slug', 'like', 'bank-sampah%');
            self::assertSame(9, (clone $moduleRows)->count());
            $parentBeforeReseed = DB::table('setting_modul')
                ->where('config_id', $configId)
                ->where('slug', 'bank-sampah')
                ->first();
            self::assertNotNull($parentBeforeReseed);
            self::assertSame('', $parentBeforeReseed->url);
            self::assertSame(2, (int) $parentBeforeReseed->level);
            self::assertSame(190, (int) $parentBeforeReseed->urut);

            DB::table('setting_modul')
                ->where('config_id', $configId)
                ->where('slug', 'bank-sampah')
                ->update(['modul' => 'Broken parent']);
            DB::table('setting_modul')
                ->where('config_id', $configId)
                ->where('slug', 'bank-sampah-dashboard')
                ->delete();

            $seeder->run();

            self::assertSame(9, (clone $moduleRows)->count());
            $parent = DB::table('setting_modul')
                ->where('config_id', $configId)
                ->where('slug', 'bank-sampah')
                ->first();
            $dashboard = DB::table('setting_modul')
                ->where('config_id', $configId)
                ->where('slug', 'bank-sampah-dashboard')
                ->first();

            self::assertNotNull($parent);
            self::assertSame('Broken parent', $parent->modul);
            self::assertNotNull($dashboard);
            self::assertSame('Dashboard', $dashboard->modul);
        } finally {
            $connection->rollBack();
        }
    }
}
