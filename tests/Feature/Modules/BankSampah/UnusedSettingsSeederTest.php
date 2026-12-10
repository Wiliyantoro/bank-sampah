<?php

namespace Tests\Feature\Modules\BankSampah;

use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use Illuminate\Support\Facades\DB;
use Modules\BankSampah\Database\Seeders\SettingSeeder;

class UnusedSettingsSeederTest extends LaravelTestCase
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

    public function testSeederRemovesLegacyUnusedSettingsFromExistingVillages(): void
    {
        $connection = DB::connection();
        $database = (string) $connection->getDatabaseName();
        if (! preg_match('/(^|_)test($|_)/i', $database)) {
            self::markTestSkipped('Settings cleanup test requires an isolated database with "test" in its name.');
        }

        $configCountBefore = DB::table('config')->count();
        $settingCountBefore = DB::table('setting_aplikasi')->count();
        $connection->beginTransaction();
        try {
            $configId = (int) identitas('id');
            $otherConfigId = (int) DB::table('config')->max('id') + 1;
            DB::table('config')->insert([
                'id' => $otherConfigId,
                'app_key' => 'test-unused-settings-' . $otherConfigId,
                'nama_desa' => 'Test Village',
                'nama_kecamatan' => 'Test District',
                'nama_kepala_camat' => 'Test Head',
                'nip_kepala_camat' => 'TEST-' . $otherConfigId,
                'nama_kabupaten' => 'Test Regency',
                'nama_propinsi' => 'Test Province',
            ]);
            $legacyKeys = [
                'bank_sampah_auto_generate_no_member',
                'bank_sampah_multi_lokasi',
            ];

            foreach ($legacyKeys as $key) {
                foreach ([$configId, $otherConfigId] as $settingConfigId) {
                    DB::table('setting_aplikasi')->updateOrInsert(
                        ['config_id' => $settingConfigId, 'key' => $key],
                        [
                            'judul' => $key,
                            'value' => '1',
                            'jenis' => 'input-number',
                            'kategori' => 'Bank Sampah',
                        ]
                    );
                }
            }

            app(SettingSeeder::class)->run();
            app(SettingSeeder::class)->run();

            $remainingKeys = DB::table('setting_aplikasi')
                ->where('config_id', $configId)
                ->whereIn('key', $legacyKeys)
                ->pluck('key')
                ->all();
            self::assertSame([], $remainingKeys);

            $otherVillageKeys = DB::table('setting_aplikasi')
                ->where('config_id', $otherConfigId)
                ->whereIn('key', $legacyKeys)
                ->pluck('key')
                ->sort()
                ->values()
                ->all();
            sort($legacyKeys);
            self::assertSame($legacyKeys, $otherVillageKeys);

            $prefixSetting = DB::table('setting_aplikasi')
                ->where('config_id', $configId)
                ->where('key', 'bank_sampah_prefix_no_member')
                ->first();
            self::assertNotNull($prefixSetting);
        } finally {
            $connection->rollBack();
        }

        self::assertSame($configCountBefore, DB::table('config')->count());
        self::assertSame($settingCountBefore, DB::table('setting_aplikasi')->count());
    }
}
