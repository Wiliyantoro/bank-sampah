<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Modules\BankSampah\Exceptions;

/**
 * Tipe mutasi poin reward: poin bertambah dari setoran, atau berkurang
 * karena ditukar. Nilai case sama dengan isi kolom `tipe` di DB.
 */
enum RewardTipeEnum: string
{
    case ADD  = 'add';
    case TUKAR = 'tukar';

    public static function label(self $tipe): string
    {
        return $tipe === self::ADD ? 'Tambahan' : 'Penukaran';
    }
}
