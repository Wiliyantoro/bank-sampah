<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;

return RectorConfig::configure()
    ->paths([
        __DIR__.'/Config',
        __DIR__.'/Database',
        __DIR__.'/Enums',
        __DIR__.'/Exceptions',
        __DIR__.'/Helpers',
        __DIR__.'/Http',
        __DIR__.'/Models',
        __DIR__.'/Providers',
        __DIR__.'/Routes',
        __DIR__.'/Services',
    ])
    ->sets([
        LevelSetList::UP_TO_PHP_84,
    ]);
