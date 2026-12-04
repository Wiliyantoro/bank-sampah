<?php

namespace Tests\Feature\Modules\BankSampah;

use PHPUnit\Framework\TestCase;

class SampahSeederPriceTest extends TestCase
{
    public function testSystemSeederDoesNotSetTransactionPrices(): void
    {
        $source = file_get_contents(dirname(__DIR__, 4) . '/Modules/BankSampah/Database/Seeders/SampahSeeder.php');
        $matches = preg_match_all("/'harga_(?:beli|jual)'\s*=>\s*([^,]+)/", $source, $values);

        self::assertGreaterThan(0, $matches, 'Seeder harus tetap menyertakan kolom harga.');
        foreach ($values[1] as $value) {
            self::assertSame('0', trim($value), 'Harga sistem harus nol sampai desa menetapkan tarif.');
        }
    }
}
