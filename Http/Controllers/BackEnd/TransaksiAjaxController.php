<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

defined('BASEPATH') || exit('No direct script access allowed');

use Modules\BankSampah\Models\MemberModel;
use Modules\BankSampah\Models\SampahModel;

/**
 * Endpoint AJAX transaksi (select2 select2/cari). Dipisah dari
 * TransaksiController — pola sama dengan MemberAjaxController (D-004).
 */
class TransaksiAjaxController extends AdminModulController
{
    public $moduleName    = 'BankSampah';
    public $modul_ini     = 'bank-sampah';
    public $sub_modul_ini = 'bank-sampah-transaksi';
    public $kategori_pengaturan = 'Bank Sampah';
    public $aliasController   = 'bank-sampah.transaksi';

    public function __construct()
    {
        parent::__construct();
        isCan('b');
    }

    /**
     * issue #64: AJAX cari nasabah untuk select2 (dropdown transaksi
     * tidak lagi menarik semua member aktif saat render form).
     */
    public function cariMember()
    {
        $query = MemberModel::query()->aktif()->orderBy('nama')->limit(20);

        // issue #66: when() menggantikan if manual agar query builder tetap
        // satu rantai; filled() dipakai sebagai semantik "param dikirim isi"
        $query->when(request()->filled('q'), function ($q) {
            $safeCari = bank_sampah_safe_like(trim((string) request('q')));
            $q->where(function ($w) use ($safeCari) {
                $w->where('nama', 'LIKE', "%{$safeCari}%")
                  ->orWhere('no_member', 'LIKE', "%{$safeCari}%");
            });
        });

        return response()->json([
            'results' => $query->get()
                ->map(static fn ($m) => [
                    'id'   => $m->id,
                    'text' => $m->no_member . ' - ' . $m->nama . ' (Rp ' . number_format($m->saldo, 0, ',', '.') . ')',
                ]),
        ]);
    }

    public function getMember()
    {
        $member = MemberModel::query()->findOrFail(request('id'));

        return response()->json([
            'id'        => $member->id,
            'no_member' => $member->no_member,
            'nama'      => $member->nama,
            'saldo'     => $member->saldo,
            'poin'      => $member->poin,
            'no_hp'     => $member->no_hp,
        ]);
    }

    /**
     * Get harga sampah via AJAX
     */
    public function getSampah()
    {
        $sampah = SampahModel::query()->with('kategori')->findOrFail(request('id'));

        return response()->json([
            'id'         => $sampah->id,
            'nama'       => $sampah->nama,
            'satuan'     => $sampah->satuan,
            'harga_beli' => $sampah->harga_beli,
            'kategori'   => $sampah->kategori->nama,
        ]);
    }
}
