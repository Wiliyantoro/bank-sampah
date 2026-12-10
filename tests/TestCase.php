<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */
namespace Modules\BankSampah\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;

/**
 * Base test case untuk modul BankSampah.
 * 
 * Menyediakan:
 * - Database in-memory (SQLite) untuk testing
 * - Mock identitas() function
 * - Setup user admin untuk testing
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase {
        refreshDatabase as refreshDatabaseTrait;
    }

    protected int $configId = 1;
    protected int $adminUserId = 1;

    /**
     * Mode harness minimal — true bila test dijalankan di luar app OpenSID
     * penuh (standalone harness). SQLite in-memory per test dibuat via
     * Capsule; schema dibuat manual di setUpDatabase().
     */
    protected bool $minimalHarness = false;

    /**
     * Buat aplikasi: pakai bootstrap app penuh bila tersedia (live/test app),
     * selain itu Container + Capsule minimal (harness standalone).
     */
    public function createApplication()
    {
        $bootstrap = dirname(__DIR__) . '/../../bootstrap/app.php';
        if (is_file($bootstrap)) {
            $app = require $bootstrap;
            $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

            return $app;
        }

        $this->minimalHarness = true;

        // Reset cache boot Eloquent antar test: static::$booted bertahan
        // dalam satu proses PHP; tanpa reset, model yang ter-boot saat
        // dispatcher belum ter-set tidak pernah meregistrasi hook-nya.
        \Illuminate\Database\Eloquent\Model::clearBootedModels();

        // Helper modul berupa function file — di app penuh dimuat oleh
        // service provider; harness minimal harus memuat manual (guarded
        // function_exists, aman dipanggil berulang).
        require_once dirname(__DIR__) . '/Helpers/banksampah_helper.php';

        // Helper core yang didelegasikan module helper (hari()/getBulan()) —
        // di app penuh disediakan core; harness memakai stub ber-guard sama.
        if (! function_exists('hari')) {
            eval('
                function hari($tanggal) {
                    $nama = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
                    return $nama[(int) date("w", strtotime((string) $tanggal))];
                }
            ');
        }
        if (! function_exists('getBulan')) {
            eval('
                function getBulan($bulan) {
                    $nama = ["Januari", "Februari", "Maret", "April", "Mei", "Juni",
                             "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
                    return $nama[((int) $bulan - 1) % 12];
                }
            ');
        }

        $app = new \Illuminate\Container\Container();
        \Illuminate\Container\Container::setInstance($app);
        $app->instance(\Illuminate\Contracts\Container\Container::class, $app);

        $capsule = new \Illuminate\Database\Capsule\Manager($app);
        $capsule->addConnection([
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        $app->instance('db', $capsule->getDatabaseManager());
        $app->instance('db.schema', $capsule->getConnection()->getSchemaBuilder());
        $app->instance('events', new \Illuminate\Events\Dispatcher($app));
        $app->instance('cache', new \Illuminate\Cache\CacheManager($app));
        $app->instance('config', new \Illuminate\Config\Repository([
            'database' => ['default' => 'default'],
            'cache'    => ['default' => 'array', 'stores' => ['array' => ['driver' => 'array']]],
            'auth'     => [
                'defaults' => ['guard' => 'web'],
                // OpenSID: AuthorObserver memanggil auth('admin'). Stub guard
                // selalu "belum login" — harness tidak mensimulasikan user.
                'guards'   => [
                    'web'   => ['driver' => 'stub'],
                    'admin' => ['driver' => 'stub'],
                ],
            ],
            'session'  => ['driver' => 'array', 'lifetime' => 120],
        ]));

        $authManager = new \Illuminate\Auth\AuthManager($app);
        $stubGuard = new class implements \Illuminate\Contracts\Auth\Guard {
            public function check(): bool
            {
                return false;
            }

            public function guest(): bool
            {
                return true;
            }

            public function user(): ?\Illuminate\Contracts\Auth\Authenticatable
            {
                return null;
            }

            public function id(): int|string|null
            {
                return null;
            }

            public function validate(array $credentials = []): bool
            {
                return false;
            }

            public function hasUser(): bool
            {
                return false;
            }

            public function setUser(\Illuminate\Contracts\Auth\Authenticatable $user): void
            {
                // no-op
            }
        };
        $authManager->extend('stub', static fn () => $stubGuard);

        $app->instance('auth', $authManager);
        // Helper auth() resolve contract langsung — alias ke instance manager.
        $app->instance(\Illuminate\Contracts\Auth\Factory::class, $authManager);

        // Binding lain yang dibutuhkan SecurityManager & kode modul:
        // - request(): logEvent() memanggil request()->ip()/userAgent()
        // - hash: Hash::make/verify (PIN bcrypt, rounds rendah agar cepat)
        // - log: logger null (test tidak memverifikasi output log)
        // - encrypter: Crypt::encryptString/decryptString roundtrip
        // - cache contracts + RateLimiter: facade resolve class/contract
        $app->instance('request', \Illuminate\Http\Request::create('/', 'GET'));

        // validator + translator: facade Validator::make (bank_sampah_request)
        $translator = new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(), 'en');
        $app->instance('translator', $translator);
        // NullPresenceVerifier tidak ada di Laravel 13 — verifier "selalu
        // lolos" (unique rule tidak hitting DB di harness).
        $presence = new class implements \Illuminate\Validation\PresenceVerifierInterface {
            public function getCount($collection, $column, $value, $excludeId = null, $idColumn = null, array $extra = []): int
            {
                return 0;
            }

            public function getMultiCount($collection, $column, array $values, array $extra = []): int
            {
                return 0;
            }
        };
        $validatorFactory = new \Illuminate\Validation\Factory($translator, $app);
        $validatorFactory->setPresenceVerifier($presence);
        $app->instance('validator', $validatorFactory);
        $app->instance('validation.presence', $presence);
        $app->instance('hash', new \Illuminate\Hashing\BcryptHasher(['rounds' => 4]));
        $app->instance('log', new \Psr\Log\NullLogger());
        $app->instance('encrypter', new \Illuminate\Encryption\Encrypter(str_repeat('a', 32), 'aes-256-cbc'));
        $app->instance(\Illuminate\Contracts\Cache\Factory::class, $app->make('cache'));
        $app->instance(\Illuminate\Contracts\Cache\Repository::class, $app->make('cache')->store());
        $app->instance(\Illuminate\Cache\RateLimiter::class, new \Illuminate\Cache\RateLimiter($app->make('cache')->store()));

        // Session in-memory sederhana (Store + handler array) — cukup untuk
        // Session::put/get di setUp dan test yang menyentuh sesi.
        $app->instance('session', new \Illuminate\Session\Store('testing', new class implements \SessionHandlerInterface {
            private array $data = [];

            public function open(string $path, string $name): bool
            {
                return true;
            }

            public function close(): bool
            {
                return true;
            }

            public function read(string $id): string|false
            {
                return $this->data[$id] ?? '';
            }

            public function write(string $id, string $data): bool
            {
                $this->data[$id] = $data;

                return true;
            }

            public function destroy(string $id): bool
            {
                unset($this->data[$id]);

                return true;
            }

            public function gc(int $max_lifetime): int|false
            {
                return 0;
            }
        }));

        \Illuminate\Support\Facades\Facade::clearResolvedInstances();
        \Illuminate\Support\Facades\Facade::setFacadeApplication($app);

        // Alias facade yang dipakai kode modul/test (di app penuh terdaftar
        // oleh config/app.php; harness minimal harus mendaftarkan manual).
        foreach ([
            'DB'      => \Illuminate\Support\Facades\DB::class,
            'Schema'  => \Illuminate\Support\Facades\Schema::class,
            'Session' => \Illuminate\Support\Facades\Session::class,
            'Config'  => \Illuminate\Support\Facades\Config::class,
            'Cache'   => \Illuminate\Support\Facades\Cache::class,
        ] as $alias => $target) {
            if (! class_exists($alias, false)) {
                class_alias($target, $alias);
            }
        }

        return $app;
    }

    /**
     * RefreshDatabase no-op di mode harness minimal — SQLite :memory: baru
     * per test dan schema dibuat manual; migrasi artisan tidak tersedia.
     */
    public function refreshDatabase()
    {
        if ($this->minimalHarness) {
            return;
        }

        $this->refreshDatabaseTrait();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Mock config table
        $this->setUpDatabase();

        // Mock identitas() function
        $this->mockIdentitas();

        // Setup session sebagai admin
        $this->setupAdminSession();
    }

    /**
     * Setup database test dengan data minimal
     */
    protected function setUpDatabase(): void
    {
        // Create config table
        \DB::statement('CREATE TABLE IF NOT EXISTS config (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            app_key TEXT NOT NULL DEFAULT "",
            nama_desa TEXT NOT NULL DEFAULT "Desa Test",
            kode_desa TEXT,
            nama_kecamatan TEXT NOT NULL DEFAULT "Kecamatan Test",
            nama_kabupaten TEXT NOT NULL DEFAULT "Kabupaten Test",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )');

        // Insert test desa
        \DB::table('config')->insert([
            'id'              => $this->configId,
            'nama_desa'       => 'Desa Test',
            'nama_kecamatan'  => 'Kecamatan Test',
            'nama_kabupaten'  => 'Kabupaten Test',
            'created_at'      => now(),
        ]);

        // Create user table
        \DB::statement('CREATE TABLE IF NOT EXISTS user (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL DEFAULT "Admin",
            email TEXT,
            password TEXT,
            config_id INTEGER DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )');

        // Insert test admin
        \DB::table('user')->insert([
            'id'         => $this->adminUserId,
            'nama'       => 'Admin Test',
            'config_id'  => $this->configId,
            'created_at' => now(),
        ]);
    }

    /**
     * Mock identitas() function untuk testing
     */
    protected function mockIdentitas(): void
    {
        if (! function_exists('identitas')) {
            // identitas() should already be defined by OpenSID
            // For testing, we create a mock
            eval('
                function identitas($key = null) {
                    $data = ["id" => ' . $this->configId . '];
                    if ($key) {
                        return $data[$key] ?? null;
                    }
                    return (object) $data;
                }
            ');
        }
    }

    /**
     * Setup session sebagai admin yang sudah login
     */
    protected function setupAdminSession(): void
    {
        // Simulate CI3 admin session
        Session::put('isAdmin', true);
        Session::put('user_id', $this->adminUserId);
    }

    /**
     * Helper: buat data kategori test
     */
    protected function createKategori(array $overrides = []): object
    {
        $data = array_merge([
            'config_id'  => $this->configId,
            'nama'       => 'Organik',
            'keterangan' => 'Sampah organik',
            'aktif'      => 1,
            'is_default' => 1,
            'sumber'     => 'system',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        $id = \DB::table('bank_sampah_kategori')->insertGetId($data);
        $data['id'] = $id;

        return (object) $data;
    }

    /**
     * Helper: buat data lokasi test
     */
    protected function createLokasi(array $overrides = []): object
    {
        $data = array_merge([
            'config_id'           => $this->configId,
            'nama'                => 'TPS Utama',
            'kode'                => 'TPS-001',
            'alamat'              => 'Jl. Test No. 1',
            'penanggung_jawab'    => 'Pak Test',
            'no_hp'               => '081234567890',
            'aktif'               => 1,
            'is_default'          => 0,
            'sumber'              => 'desa',
            'created_at'          => now(),
            'updated_at'          => now(),
        ], $overrides);

        $id = \DB::table('bank_sampah_lokasi')->insertGetId($data);
        $data['id'] = $id;

        return (object) $data;
    }

    /**
     * Helper: buat data sampah test
     */
    protected function createSampah(array $overrides = []): object
    {
        // Pastikan kategori ada
        $kategoriId = $overrides['kategori_id'] ?? 1;
        if (! \DB::table('bank_sampah_kategori')->where('id', $kategoriId)->exists()) {
            $this->createKategori(['id' => $kategoriId]);
        }

        $data = array_merge([
            'config_id'   => $this->configId,
            'kategori_id' => $kategoriId,
            'nama'        => 'Sisa Makanan',
            'satuan'      => 'kg',
            'harga_beli'  => 200,
            'harga_jual'  => 500,
            'stok'        => 0,
            'aktif'       => 1,
            'is_default'  => 0,
            'sumber'      => 'desa',
            'created_at'  => now(),
            'updated_at'  => now(),
        ], $overrides);

        $id = \DB::table('bank_sampah_sampah')->insertGetId($data);
        $data['id'] = $id;

        return (object) $data;
    }

    /**
     * Helper: buat data member test
     */
    protected function createMember(array $overrides = []): object
    {
        $data = array_merge([
            'config_id'   => $this->configId,
            'uuid'        => \Illuminate\Support\Str::uuid()->toString(),
            'no_member'   => 'BS-00001',
            'nama'        => 'Nasabah Test',
            'alamat'      => 'Jl. Test No. 1',
            'no_hp'       => '081234567890',
            'penduduk_id' => null,
            'lokasi_id'   => null,
            'saldo'       => 0,
            'poin'        => 0,
            'aktif'       => 1,
            'created_at'  => now(),
            'updated_at'  => now(),
        ], $overrides);

        $id = \DB::table('bank_sampah_member')->insertGetId($data);
        $data['id'] = $id;

        return (object) $data;
    }

    /**
     * Helper: buat data transaksi test
     */
    protected function createTransaksi(array $overrides = []): object
    {
        // Pastikan member ada
        $memberId = $overrides['member_id'] ?? 1;
        if (! \DB::table('bank_sampah_member')->where('id', $memberId)->exists()) {
            $this->createMember(['id' => $memberId]);
        }

        $data = array_merge([
            'config_id'    => $this->configId,
            'no_transaksi' => 'TRX-' . date('Ymd') . '-0001',
            'member_id'    => $memberId,
            'lokasi_id'    => null,
            'tipe'         => 'setor',
            'total'        => 10000,
            'bayar'        => 10000,
            'poin'         => 100,
            'keterangan'   => 'Test transaksi',
            'user_id'      => $this->adminUserId,
            'created_at'   => now(),
            'updated_at'   => now(),
        ], $overrides);

        $id = \DB::table('bank_sampah_transaksi')->insertGetId($data);
        $data['id'] = $id;

        return (object) $data;
    }

    /**
     * Helper: buat data reward test
     */
    protected function createReward(array $overrides = []): object
    {
        // Pastikan member ada
        $memberId = $overrides['member_id'] ?? 1;
        if (! \DB::table('bank_sampah_member')->where('id', $memberId)->exists()) {
            $this->createMember(['id' => $memberId]);
        }

        $data = array_merge([
            'config_id'    => $this->configId,
            'member_id'    => $memberId,
            'transaksi_id' => null,
            'tipe'         => 'add',
            'poin'         => 100,
            'keterangan'   => 'Poin dari setor',
            'created_at'   => now(),
            'updated_at'   => now(),
        ], $overrides);

        $id = \DB::table('bank_sampah_reward')->insertGetId($data);
        $data['id'] = $id;

        return (object) $data;
    }

    /**
     * Helper: buat tabel BankSampah untuk testing
     */
    protected function createBankSampahTables(): void
    {
        // Kategori
        \DB::statement('CREATE TABLE IF NOT EXISTS bank_sampah_kategori (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER,
            nama VARCHAR(100) NOT NULL,
            keterangan TEXT,
            is_default TINYINT DEFAULT 0,
            sumber VARCHAR(20) DEFAULT "system",
            aktif TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INTEGER,
            updated_by INTEGER
        )');

        // Sampah
        \DB::statement('CREATE TABLE IF NOT EXISTS bank_sampah_sampah (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER,
            kategori_id INTEGER NOT NULL,
            nama VARCHAR(150) NOT NULL,
            satuan VARCHAR(20) DEFAULT "kg",
            harga_beli DECIMAL(15,2) DEFAULT 0,
            harga_jual DECIMAL(15,2) DEFAULT 0,
            stok DECIMAL(10,2) DEFAULT 0,
            aktif TINYINT DEFAULT 1,
            is_default TINYINT DEFAULT 0,
            sumber VARCHAR(20) DEFAULT "system",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INTEGER,
            updated_by INTEGER
        )');

        // Lokasi
        \DB::statement('CREATE TABLE IF NOT EXISTS bank_sampah_lokasi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER,
            nama VARCHAR(150) NOT NULL,
            kode VARCHAR(20) NOT NULL,
            alamat TEXT,
            penanggung_jawab VARCHAR(150),
            no_hp VARCHAR(20),
            aktif TINYINT DEFAULT 1,
            is_default TINYINT DEFAULT 0,
            sumber VARCHAR(20) DEFAULT "system",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INTEGER,
            updated_by INTEGER
        )');

        // Member
        \DB::statement('CREATE TABLE IF NOT EXISTS bank_sampah_member (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER,
            uuid VARCHAR(36) NOT NULL,
            no_member VARCHAR(20) NOT NULL,
            nama VARCHAR(150) NOT NULL,
            alamat TEXT,
            no_hp VARCHAR(20),
            penduduk_id INTEGER,
            lokasi_id INTEGER,
            saldo DECIMAL(15,2) DEFAULT 0,
            poin INTEGER DEFAULT 0,
            aktif TINYINT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INTEGER,
            updated_by INTEGER
        )');

        // Transaksi
        \DB::statement('CREATE TABLE IF NOT EXISTS bank_sampah_transaksi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER,
            no_transaksi VARCHAR(30) NOT NULL,
            member_id INTEGER NOT NULL,
            lokasi_id INTEGER,
            tipe VARCHAR(10) NOT NULL,
            total DECIMAL(15,2) DEFAULT 0,
            bayar DECIMAL(15,2) DEFAULT 0,
                        poin INTEGER DEFAULT 0,
            keterangan TEXT,
            user_id INTEGER,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INTEGER,
            updated_by INTEGER
        )');

        // Transaksi Detail
        \DB::statement('CREATE TABLE IF NOT EXISTS bank_sampah_transaksi_detail (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER,
            transaksi_id INTEGER NOT NULL,
            sampah_id INTEGER NOT NULL,
            berat DECIMAL(10,2) DEFAULT 0,
            harga DECIMAL(15,2) DEFAULT 0,
            subtotal DECIMAL(15,2) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INTEGER,
            updated_by INTEGER
        )');

        // Reward
        \DB::statement('CREATE TABLE IF NOT EXISTS bank_sampah_reward (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER,
            member_id INTEGER NOT NULL,
            transaksi_id INTEGER,
            tipe VARCHAR(10) NOT NULL,
            poin INTEGER NOT NULL,
            keterangan VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INTEGER,
            updated_by INTEGER
        )');

        // setting_aplikasi (Pengaturan Aplikasi inti, issue #43 item 5)
        \DB::statement('CREATE TABLE IF NOT EXISTS setting_aplikasi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER NOT NULL,
            key VARCHAR(100) NOT NULL,
            judul VARCHAR(255),
            value TEXT,
            keterangan TEXT,
            jenis VARCHAR(20),
            kategori VARCHAR(100),
            UNIQUE (config_id, key)
        )');

        // Audit Log
        \DB::statement('CREATE TABLE IF NOT EXISTS bank_sampah_audit_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            config_id INTEGER,
            event VARCHAR(100) NOT NULL,
            user_id INTEGER,
            ip_address VARCHAR(45),
            user_agent VARCHAR(500),
            data TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INTEGER,
            updated_by INTEGER
        )');
    }
}
