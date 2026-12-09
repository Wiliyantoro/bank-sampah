<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

$finder = (new PhpCsFixer\Finder())
    ->in([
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
        __DIR__.'/tests',
    ])
    ->notPath('index.html');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'single_quote' => true,
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'concat_space' => ['spacing' => 'one'],
        'blank_line_after_opening_tag' => true,
        'declare_strict_types' => false,
    ])
    ->setFinder($finder);
