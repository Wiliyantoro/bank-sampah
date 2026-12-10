<?php

namespace Tests\Feature\Modules\BankSampah;

use DOMDocument;
use Modules\BankSampah\Services\BankSampahQrCode;
use PHPUnit\Framework\TestCase;

class BankSampahQrCodeTest extends TestCase
{
    public function test_qr_is_generated_locally_as_valid_svg_without_embedding_the_source_url(): void
    {
        if (! class_exists(\TCPDF2DBarcode::class)) {
            self::markTestSkipped('Encoder QR TCPDF core tidak tersedia di environment test ini.');
        }

        $url = 'https://example.test/bank-sampah/warga';
        $svg = (new BankSampahQrCode())->toSvg($url);
        $document = new DOMDocument();

        self::assertTrue($document->loadXML($svg, LIBXML_NONET));
        self::assertStringContainsString('<svg', $svg);
        self::assertStringContainsString('<rect', $svg);
        self::assertStringNotContainsString($url, $svg);
        self::assertStringNotContainsString('cdn.', $svg);
    }

    public function test_empty_payload_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new BankSampahQrCode())->toSvg('');
    }
}
