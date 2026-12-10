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

use Illuminate\Support\Facades\DB;
use Modules\BankSampah\Models\LokasiModel;
use Modules\BankSampah\Models\MemberModel;
use Modules\BankSampah\Models\TransaksiModel;
use Modules\BankSampah\Http\Requests\MemberRequest;
use Modules\BankSampah\Services\IdentitasBankSampah;

class MemberController extends AdminModulController
{
    public $moduleName    = 'BankSampah';
    public $modul_ini     = 'bank-sampah';
    public $sub_modul_ini = 'bank-sampah-member';
    public $kategori_pengaturan = 'Bank Sampah';
    public $aliasController   = 'bank-sampah.member';

    public function __construct()
    {
        parent::__construct();
        isCan('b');
    }

    /**
     * Daftar nasabah (filtered per desa)
     */
    public function index()
    {
        if (request()->ajax()) {
            return datatables()->of(MemberModel::query()->with('lokasi')->withCount('transaksi'))
                ->addIndexColumn()
                ->addColumn('aksi', static function ($row): string {
                    $aksi = '<a href="' . ci_route('bank-sampah.member.detail', $row->id) . '" class="btn btn-default btn-sm" title="Detail"><i class="fa fa-eye"></i></a> ';
                    if (can('u')) {
                        $aksi .= '<a href="' . ci_route('bank-sampah.member.form', $row->id) . '" class="btn btn-warning btn-sm" title="Ubah"><i class="fa fa-edit"></i></a> ';
                    }
                    if (can('b')) {
                        $aksi .= '<a href="' . ci_route('bank-sampah.member.kartu', $row->id) . '" class="btn btn-default btn-sm" title="Cetak Kartu"><i class="fa fa-id-card"></i></a> ';
                    }
                    if (can('h')) {
                        if ((int) $row->transaksi_count === 0) {
                            $aksi .= '<a href="#" data-href="' . ci_route('bank-sampah.member.delete', $row->id) . '" class="btn btn-danger btn-sm btn-hapus" title="Hapus"><i class="fa fa-trash"></i></a>';
                        }
                    }
                    return $aksi;
                })
                ->rawColumns(['aksi'])
                ->make();
        }

        $lokasiList = LokasiModel::query()->aktif()->orderBy('nama')->get();

        return view('banksampah::backend.member.index', compact('lokasiList'));
    }

    /**
     * Form tambah/ubah nasabah ($id null = tambah)
     */
    public function form($id = null)
    {
        $member    = $id ? MemberModel::query()->findOrFail($id) : null;
        $noMember  = $member ? $member->no_member : null;
        $lokasiList = LokasiModel::query()->aktif()->orderBy('nama')->get();

        // #103: No HP ambil dari data penduduk bila terhubung
        $noHpAwal = null;
        if ($member && $member->penduduk_id) {
            // ConfigId trait auto-filter by current desa
            $telepon = \App\Models\Penduduk::where('id', $member->penduduk_id)
                ->value('telepon');
            $noHpAwal = $telepon ?: $member->no_hp;
        }

        return view('banksampah::backend.member.form', [
            'member'      => $member,
            'noMember'    => $noMember,
            'lokasiList'  => $lokasiList,
            'noHpAwal'    => $noHpAwal,
            'form_action' => $id
                ? ci_route('bank-sampah.member.update', $id)
                : ci_route('bank-sampah.member.insert'),
        ]);
    }

    public function insert()
    {
        isCan('u');

        $req = bank_sampah_request(MemberRequest::class);
        $data = $req->validated();

        $prefix = setting('bank_sampah_prefix_no_member') ?: 'BS';
        DB::transaction(function () use ($prefix, $data): void {
            $configId = (int) identitas('id');
            $noMember = MemberModel::generateNoMember($prefix, $configId);

            MemberModel::create([
                'no_member'   => $noMember,
                'nama'        => $data['nama'],
                'no_hp'       => $data['no_hp'] ?? null,
                'alamat'      => $data['alamat'] ?? null,
                'penduduk_id' => $data['penduduk_id'] ?? null,
                'lokasi_id'   => $data['lokasi_id'] ?? null,
                'aktif'       => (int) ($data['aktif'] ?? 1),
            ]);
        });

        return redirect_with('success', 'Nasabah berhasil ditambahkan', ci_route('bank-sampah.member'));
    }

    public function update($id = null)
    {
        isCan('u');
        $member   = MemberModel::query()->findOrFail($id);

        $req = bank_sampah_request(MemberRequest::class, 'updateRules');
        $data = $req->validated();

        $member->update([
            'nama'        => $data['nama'],
            'no_hp'       => $data['no_hp'] ?? null,
            'alamat'      => $data['alamat'] ?? null,
            'penduduk_id' => $data['penduduk_id'] ?? null,
            'lokasi_id'   => $data['lokasi_id'] ?? null,
            'aktif'       => (int) ($data['aktif'] ?? 1),
        ]);

        return redirect_with('success', 'Nasabah berhasil diubah', ci_route('bank-sampah.member'));
    }

    public function delete($id = null): void
    {
        isCan('h');
        $member = MemberModel::query()->findOrFail($id);

        if ($member->transaksi()->exists()) {
            redirect_with('error', 'Tidak bisa hapus, nasabah masih memiliki transaksi', ci_route('bank-sampah.member'));
            return;
        }

        $member->delete();

        redirect_with('success', 'Nasabah berhasil dihapus', ci_route('bank-sampah.member'));
    }

}
