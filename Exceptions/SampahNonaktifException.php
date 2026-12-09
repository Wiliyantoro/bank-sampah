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

use Exception;

/**
 * Exception domain: pesan untuk wajah UI, bukan kode status string.
 * Tangkap per tipe di controller; Log::error hanya untuk kegagalan yang
 * tidak diharapkan.
 */
class SampahNonaktifException extends Exception
{
    protected $message = 'Jenis sampah berstatus nonaktif.';
}
