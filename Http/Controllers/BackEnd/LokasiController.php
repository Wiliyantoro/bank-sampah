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

use Modules\BankSampah\Models\LokasiModel;
use Modules\BankSampah\Http\Requests\LokasiRequest;

class LokasiController extends AdminModulController
{
    public $moduleName    = 'BankSampah';
    public $modul_ini     = 'bank-sampah';
    public $sub_modul_ini = 'bank-sampah-lokasi';
    public $kategori_pengaturan = 'Bank Sampah';
    public $aliasController   = 'bank-sampah.lokasi';

    public function __construct()
    {
        parent::__construct();
        isCan('b');
    }

    public function index()
    {
        if (request()->ajax()) {
            return datatables()->of(LokasiModel::query()->withCount(['member', 'transaksi']))
                ->addIndexColumn()
                ->addColumn('aksi', static function ($row): string {
                    $aksi = '';
                    if (can('u')) {
                        $aksi .= '<a href="' . ci_route('bank-sampah.lokasi.form', $row->id) . '" class="btn btn-warning btn-sm" title="Ubah"><i class="fa fa-edit"></i></a> ';
                    }
                    if (can('h') && ! $row->isDefault()) {
                        $aksi .= '<a href="#" data-href="' . ci_route('bank-sampah.lokasi.delete', $row->id) . '" class="btn btn-danger btn-sm btn-hapus" title="Hapus"><i class="fa fa-trash"></i></a>';
                    }
                    return $aksi;
                })
                ->editColumn('is_default', static function ($row): string {
                    return $row->isDefault()
                        ? '<span class="label label-info">Bawaan</span>'
                        : '<span class="label label-success">Desa</span>';
                })
                ->rawColumns(['aksi', 'is_default'])
                ->make();
        }

        return view('banksampah::backend.lokasi.index');
    }

    /**
     * Form tambah/ubah lokasi ($id null = tambah)
     */
    public function form($id = null)
    {
        $lokasi = $id ? LokasiModel::query()->findOrFail($id) : null;

        return view('banksampah::backend.lokasi.form', [
            'lokasi'      => $lokasi,
            'form_action' => $id
                ? ci_route('bank-sampah.lokasi.update', $id)
                : ci_route('bank-sampah.lokasi.insert'),
        ]);
    }

    public function insert()
    {
        isCan('u');

        $req = bank_sampah_request(LokasiRequest::class);
        $data = $req->validated();

        LokasiModel::create([
            'nama'             => $data['nama'],
            'kode'             => $data['kode'],
            'alamat'           => $data['alamat'] ?? null,
            'penanggung_jawab' => $data['penanggung_jawab'] ?? null,
            'no_hp'            => $data['no_hp'] ?? null,
            'aktif'            => (int) ($data['aktif'] ?? 1),
            'is_default'       => 0, // data custom desa
            'sumber'           => 'desa',
        ]);

        return redirect_with('success', 'Lokasi/TPS berhasil ditambahkan', ci_route('bank-sampah.lokasi'));
    }

    public function update($id = null)
    {
        isCan('u');
        $lokasi   = LokasiModel::query()->findOrFail($id);

        $req = bank_sampah_request(LokasiRequest::class, 'updateRules', [(int) $id]);
        $data = $req->validated();

        $lokasi->update([
            'nama'             => $data['nama'],
            'kode'             => $data['kode'],
            'alamat'           => $data['alamat'] ?? null,
            'penanggung_jawab' => $data['penanggung_jawab'] ?? null,
            'no_hp'            => $data['no_hp'] ?? null,
            'aktif'            => (int) ($data['aktif'] ?? 1),
        ]);

        return redirect_with('success', 'Lokasi/TPS berhasil diubah', ci_route('bank-sampah.lokasi'));
    }

    public function delete($id = null): void
    {
        isCan('h');
        $lokasi = LokasiModel::query()->findOrFail($id);

        if ($lokasi->isDefault()) {
            redirect_with('error', 'Data bawaan sistem tidak bisa dihapus', ci_route('bank-sampah.lokasi'));
            return;
        }

        if ($lokasi->member()->exists()) {
            redirect_with('error', 'Tidak bisa hapus, masih ada nasabah di lokasi ini', ci_route('bank-sampah.lokasi'));
            return;
        }

        $lokasi->delete();

        redirect_with('success', 'Lokasi/TPS berhasil dihapus', ci_route('bank-sampah.lokasi'));
    }
}
