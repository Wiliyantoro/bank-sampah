<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Modules\BankSampah\Services;

use InvalidArgumentException;
use RuntimeException;

class BankSampahQrCode
{
    public function toSvg(string $payload): string
    {
        if (trim($payload) === '') {
            throw new InvalidArgumentException('QR payload must not be empty.');
        }

        if (! class_exists(\TCPDF2DBarcode::class)) {
            throw new RuntimeException('OpenSID core TCPDF QR encoder is unavailable.');
        }

        $matrix = (new \TCPDF2DBarcode($payload, 'QRCODE,H'))->getBarcodeArray();
        $rows = (int) ($matrix['num_rows'] ?? 0);
        $columns = (int) ($matrix['num_cols'] ?? 0);
        $cells = $matrix['bcode'] ?? null;

        if ($rows < 1 || $columns < 1 || ! is_array($cells) || count($cells) !== $rows) {
            throw new RuntimeException('TCPDF returned an invalid QR matrix.');
        }

        $rectangles = [];
        foreach ($cells as $y => $row) {
            if (! is_array($row) || count($row) !== $columns) {
                throw new RuntimeException('TCPDF returned an invalid QR row.');
            }

            foreach ($row as $x => $value) {
                if ((int) $value === 1) {
                    $rectangles[] = sprintf('<rect x="%d" y="%d" width="1" height="1"/>', $x, $y);
                }
            }
        }

        $quietZone = 4;
        $width = $columns + (2 * $quietZone);
        $height = $rows + (2 * $quietZone);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="-%d -%d %d %d" role="img" aria-label="QR code bank sampah" shape-rendering="crispEdges"><rect x="-%d" y="-%d" width="%d" height="%d" fill="#fff"/><g fill="#000">%s</g></svg>',
            $width,
            $height,
            $quietZone,
            $quietZone,
            $width,
            $height,
            $quietZone,
            $quietZone,
            $width,
            $height,
            implode('', $rectangles)
        );
    }
}
