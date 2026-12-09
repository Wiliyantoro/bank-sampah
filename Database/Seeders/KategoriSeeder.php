<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Modules\BankSampah\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\BankSampah\Models\KategoriModel;

class KategoriSeeder extends Seeder
{
    /**
     * Seed kategori master sistem per desa. updateOrCreate pada pasangan
     * (config_id, nama) supaya desa yang sudah menambah kategori sendiri
     * tetap menerima kategori bawaan saat modul diperbarui.
     * Insert via model supaya created_by/updated_by ikut terisi.
     */
    public function run(): void
    {
        $configId = identitas('id');

        $kategori = [
            'Organik'   => 'Sampah organik (sisa makanan, daun, dll)',
            'Anorganik' => 'Sampah anorganik/plastik (botol, kardus, kertas, dll)',
            'B3'        => 'Sampah Bahan Berbahaya dan Beracun (baterai, lampu, dll)',
            'Kertas'    => 'Sampah kertas (HVS, koran, majalah, kardus)',
            'Logam'     => 'Sampah logam (kaleng, besi, tembaga, aluminium)',
            'Kaca'      => 'Sampah kaca (botol kaca, pecahan kaca)',
        ];

        foreach ($kategori as $nama => $keterangan) {
            KategoriModel::updateOrCreate(
                ['config_id' => $configId, 'nama' => $nama],
                ['keterangan' => $keterangan, 'aktif' => 1, 'is_default' => 1, 'sumber' => 'system']
            );
        }
    }
}
