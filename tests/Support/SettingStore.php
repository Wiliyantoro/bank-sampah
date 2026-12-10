<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Modules\BankSampah\Tests\Support;

/**
 * Registry nilai setting() untuk test harness.
 *
 * Helper `setting()` adalah fungsi core OpenSID; di harness standalone
 * didefinisikan sekali per proses (guard function_exists) dan membaca
 * dari store ini. Di dalam app penuh, setting() asli dipakai dan class
 * ini tidak tersentuh.
 */
class SettingStore
{
    /** @var array<string, mixed> */
    protected static array $values = [];

    /**
     * @param array<string, mixed> $values
     */
    public static function set(array $values): void
    {
        self::$values = $values;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$values[$key] ?? $default;
    }
}
