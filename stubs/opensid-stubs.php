<?php

/*
 * Stub simbol core OpenSID + vendor untuk analisis PHPStan modul Bank Sampah.
 *
 * PHPStan berjalan standalone (CI/laptop) tanpa app OpenSID penuh — kelas
 * core (ionCube di premium) dan helper global tidak terbaca oleh refleksi,
 * jadi didefinisikan di sini sebatas bentuk yang disentuh modul.
 * HANYA untuk analisis statis; tidak pernah dimuat saat runtime.
 *
 * @see phpstan.neon (bootstrapFiles)
 */

namespace {
    // ==================== Konstanta versi ====================
    // larastan/bootstrap.php hanya mendefinisikan LARAVEL_VERSION bila app
    // ter-resolve; di repo modul (tanpa bootstrap app) konstantnya harus
    // didefinisikan lebih dulu oleh file stub ini (bootstrapFiles dimuat
    // berurutan — lihat phpstan.neon).
    if (! defined('LARAVEL_VERSION') && class_exists(\Composer\InstalledVersions::class)) {
        define('LARAVEL_VERSION', \Composer\InstalledVersions::getPrettyVersion('laravel/framework') ?: '13.0.0');
    }

    // ==================== Helper global OpenSID ====================

    if (! function_exists('identitas')) {
        /** Profil desa aktif: identitas('id') / identitas('nama_desa') dst. */
        function identitas($key = null)
        {
            return $key === null ? null : '';
        }
    }

    if (! function_exists('setting')) {
        /** Nilai Pengaturan Aplikasi per key. */
        function setting($key = null, $default = null)
        {
            return $default;
        }
    }

    if (! function_exists('ci_route')) {
        /** URL dari nama route dot-notation inti. */
        function ci_route($route = null, ...$args)
        {
            return '';
        }
    }

    if (! function_exists('redirect_with')) {
        /** Redirect flash pesan (success/error) — dikembalikan controller sebagai respons. */
        function redirect_with($type = null, $message = null, $url = null)
        {
            return new \stdClass();
        }
    }

    if (! function_exists('isCan')) {
        /** Gate hak akses modul (b/u/h). */
        function isCan($permission = null)
        {
            return true;
        }
    }

    if (! function_exists('can')) {
        /** Cek hak akses tanpa efek samping (dipakai view/closure). */
        function can($permission = null)
        {
            return true;
        }
    }

    if (! class_exists('BsDatatablesChainStub')) {
        /** Chain DataTables server-side (Yajra) — longgar untuk analisis. */
        class BsDatatablesChainStub
        {
            public function __call($method, $arguments)
            {
                return $this;
            }

            public function make($query = null)
            {
                return new \stdClass();
            }
        }
    }

    if (! function_exists('datatables')) {
        /** Factory DataTables server-side. */
        function datatables()
        {
            return new \BsDatatablesChainStub();
        }
    }

    // ==================== Parent controller modul (global namespace) ====================

    if (! class_exists('AdminModulController')) {
        /** Parent controller backend modul — pola router hybrid inti. */
        class AdminModulController
        {
            public $moduleName          = '';
            public $modul_ini           = '';
            public $sub_modul_ini       = '';
            public $kategori_pengaturan = '';
            public $aliasController     = '';

            public function __construct()
            {
            }
        }
    }

    if (! class_exists('WebModulController')) {
        /** Parent controller frontend/warga modul. */
        class WebModulController
        {
            public $moduleName    = '';
            public $modul_ini     = '';
            public $aliasController = '';

            public function __construct()
            {
            }
        }
    }

    if (! class_exists('TCPDF')) {
        /** Kelas TCPDF core (export PDF laporan) — chain longgar untuk analisis. */
        class TCPDF
        {
            public function __construct(...$args)
            {
            }

            public function __call($method, $arguments)
            {
                return $this;
            }

            public function SetCreator($value) { return $this; }
            public function SetAuthor($value) { return $this; }
            public function SetTitle($value) { return $this; }
            public function setPrintHeader($value) { return $this; }
            public function setPrintFooter($value) { return $this; }
            public function SetMargins(...$args) { return $this; }
            public function SetAutoPageBreak(...$args) { return $this; }
            public function setFont(...$args) { return $this; }
            public function AddPage(...$args) { return $this; }
            public function writeHTML(...$args) { return $this; }

            public function Output(...$args)
            {
                return '';
            }
        }
    }

    if (! function_exists('hari')) {
        /** Nama hari Indonesia dari tanggal (helper core). */
        function hari($tanggal)
        {
            return '';
        }
    }

    if (! function_exists('getBulan')) {
        /** Nama bulan Indonesia dari nomor bulan (helper core). */
        function getBulan($bulan)
        {
            return '';
        }
    }

    if (! class_exists('TCPDF2DBarcode')) {
        /** Encoder QR TCPDF bawaan core (Services\BankSampahQrCode). */
        class TCPDF2DBarcode
        {
            public function __construct($payload = '', $type = '')
            {
            }

            public function getBarcodeArray(): array
            {
                return [];
            }
        }
    }
}

namespace App\Models {
    if (! class_exists(BaseModel::class, false)) {
        class BaseModel extends \Illuminate\Database\Eloquent\Model
        {
        }
    }

    if (! class_exists(Penduduk::class, false)) {
        /**
         * @property int         $id
         * @property int         $config_id
         * @property string      $nama
         * @property string      $nik
         * @property string|null $telepon
         * @property string|null $alamat_sekarang
         * @property int         $sex
         * @property int         $status_dasar
         */
        class Penduduk extends BaseModel
        {
        }
    }

    if (! class_exists(PendudukMandiri::class, false)) {
        /**
         * @property int         $id
         * @property int         $config_id
         * @property int         $id_pend
         * @property string|null $pin
         * @property int         $aktif
         * @property int         $ganti_pin
         */
        class PendudukMandiri extends BaseModel
        {
        }
    }

    if (! class_exists(LogNotifikasiMandiri::class, false)) {
        /**
         * @property int         $id
         * @property int         $config_id
         * @property int         $id_user_mandiri
         * @property string      $judul
         * @property string      $isi
         * @property string|null $payload
         * @property int         $read
         */
        class LogNotifikasiMandiri extends BaseModel
        {
        }
    }
}

namespace App\Traits {
    if (! trait_exists(Author::class, false)) {
        /** Userstamp created_by/updated_by (bootAuthor). */
        trait Author
        {
        }
    }

    if (! trait_exists(ConfigId::class, false)) {
        /** Global scope config_id = desa aktif (bootConfigId). */
        trait ConfigId
        {
        }
    }

    if (! trait_exists(Migrator::class, false)) {
        /** Helper migrasi/seeder core (Database\Seeders). */
        trait Migrator
        {
            public function createModul(array $data = [])
            {
            }

            public function createModuls(array $data = [])
            {
            }

            public function createSettings(array $data = [])
            {
            }

            public function deleteSetting(array $data = [])
            {
            }

            public function deleteModul($configId = null, $slug = null)
            {
            }
        }
    }
}
