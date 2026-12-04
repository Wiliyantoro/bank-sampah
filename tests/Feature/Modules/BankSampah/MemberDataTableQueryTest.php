<?php

namespace Tests\Feature\Modules\BankSampah;

use PHPUnit\Framework\TestCase;

class MemberDataTableQueryTest extends TestCase
{
    public function testMemberActionsUseEagerLoadedTransactionCount(): void
    {
        $source = file_get_contents(dirname(__DIR__, 4) . '/Modules/BankSampah/Http/Controllers/BackEnd/MemberController.php');
        $indexStart = strpos($source, 'public function index()');
        $formStart = strpos($source, 'public function form(', $indexStart);
        $indexMethod = substr($source, $indexStart, $formStart - $indexStart);

        self::assertStringContainsString("withCount('transaksi')", $indexMethod);
        self::assertStringContainsString("if (can('h'))", $indexMethod);
        self::assertStringContainsString('transaksi_count === 0', $indexMethod);
        self::assertStringNotContainsString('transaksi()->exists()', $indexMethod);
    }
}
