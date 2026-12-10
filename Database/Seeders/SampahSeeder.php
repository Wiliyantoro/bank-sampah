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
use Modules\BankSampah\Models\SampahModel;

class SampahSeeder extends Seeder
{
    /**
     * Seed jenis sampah master per desa. updateOrCreate pada pasangan
     * (config_id, nama) supaya desa yang sudah menambah jenis sendiri
     * tetap menerima jenis bawaan saat modul diperbarui.
     * Insert via model supaya created_by/updated_by ikut terisi.
     */
    public function run(): void
    {
        $configId = identitas('id');

        $kategoriMap = $this->resolveKategoriMap($configId);

        // Harga bernilai nol sampai tiap desa menetapkan tarif lokalnya.
        $sampah = [
            // === Organik ===
            ['kategori' => 'Organik',   'nama' => 'Sisa Makanan',       'satuan' => 'kg'],
            ['kategori' => 'Organik',   'nama' => 'Daun Kering',        'satuan' => 'kg'],
            ['kategori' => 'Organik',   'nama' => 'Ranting/Pohon',      'satuan' => 'kg'],

            // === Anorganik ===
            ['kategori' => 'Anorganik', 'nama' => 'Botol Plastik (PET)', 'satuan' => 'kg'],
            ['kategori' => 'Anorganik', 'nama' => 'Plastik Campur',     'satuan' => 'kg'],
            ['kategori' => 'Anorganik', 'nama' => 'Plastik Kresek',     'satuan' => 'kg'],

            // === Kertas ===
            ['kategori' => 'Kertas',    'nama' => 'Kertas HVS',         'satuan' => 'kg'],
            ['kategori' => 'Kertas',    'nama' => 'Koran/Majalah',      'satuan' => 'kg'],
            ['kategori' => 'Kertas',    'nama' => 'Kardus',             'satuan' => 'kg'],

            // === Logam ===
            ['kategori' => 'Logam',     'nama' => 'Kaleng Aluminium',   'satuan' => 'kg'],
            ['kategori' => 'Logam',     'nama' => 'Besi',               'satuan' => 'kg'],
            ['kategori' => 'Logam',     'nama' => 'Tembaga',            'satuan' => 'kg'],

            // === Kaca ===
            ['kategori' => 'Kaca',      'nama' => 'Botol Kaca',         'satuan' => 'kg'],
            ['kategori' => 'Kaca',      'nama' => 'Pecahan Kaca',       'satuan' => 'kg'],

            // === B3 ===
            ['kategori' => 'B3',        'nama' => 'Baterai',            'satuan' => 'kg'],
            ['kategori' => 'B3',        'nama' => 'Lampu Neon',         'satuan' => 'pcs'],
        ];

        foreach ($sampah as $jenis) {
            $kategoriId = $kategoriMap[$jenis['kategori']] ?? null;

            if ($kategoriId === null) {
                // Kategori induk tidak ada di desa ini; lewati agar tidak
                // menulis baris dengan FK rusak.
                continue;
            }

            SampahModel::updateOrCreate(
                ['config_id' => $configId, 'nama' => $jenis['nama']],
                [
                    'kategori_id' => $kategoriId,
                    'satuan'      => $jenis['satuan'],
                    'harga_beli'  => 0,
                    'harga_jual'  => 0,
                    'stok'        => 0,
                    'aktif'       => 1,
                    'is_default'  => 1,
                    'sumber'      => 'system',
                ]
            );
        }
    }

    /**
     * Resolve kategori_id berdasarkan nama kategori untuk desa tertentu.
     * Mengembalikan array ['Organik' => 1, 'Anorganik' => 2, ...]
     */
    private function resolveKategoriMap(int $configId): array
    {
        $kategoriNames = ['Organik', 'Anorganik', 'B3', 'Kertas', 'Logam', 'Kaca'];
        $map = [];

        foreach ($kategoriNames as $nama) {
            $kategori = KategoriModel::query()
                ->where('config_id', $configId)
                ->where('nama', $nama)
                ->first();

            if ($kategori) {
                $map[$nama] = $kategori->id;
            }
        }

        return $map;
    }
}
