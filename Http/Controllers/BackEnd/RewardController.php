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

use Modules\BankSampah\Http\Requests\TukarPoinRequest;
use Modules\BankSampah\Services\LaporanBankSampah;
use Modules\BankSampah\Services\TukarPoinAction;
use Illuminate\Support\Facades\Cache;
use Modules\BankSampah\Exceptions\NasabahNonaktifException;
use Modules\BankSampah\Exceptions\PoinTidakCukupException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\BankSampah\Models\MemberModel;
use Modules\BankSampah\Models\RewardModel;

class RewardController extends AdminModulController
{
    public $moduleName    = 'BankSampah';
    public $modul_ini     = 'bank-sampah';
    public $sub_modul_ini = 'bank-sampah-reward';
    public $kategori_pengaturan = 'Bank Sampah';
    public $aliasController   = 'bank-sampah.reward';

    public function __construct()
    {
        parent::__construct();
        isCan('b');
    }

    /**
     * Dashboard reward & poin (filtered per desa)
     */
    public function index()
    {
        if (request()->ajax()) {
            return datatables()->of(MemberModel::query()->aktif()->orderBy('poin', 'desc'))
                ->addIndexColumn()
                ->addColumn('aksi', static function ($row): string {
                    $aksi = '<a href="' . ci_route('bank-sampah.reward.riwayat', $row->id) . '" class="btn btn-default btn-sm" title="Riwayat Poin"><i class="fa fa-history"></i></a> ';
                    if (can('u')) {
                        $aksi .= '<a href="' . ci_route('bank-sampah.reward.tukar', $row->id) . '" class="btn btn-info btn-sm" title="Tukar Poin"><i class="fa fa-exchange"></i></a>';
                    }
                    return $aksi;
                })
                ->rawColumns(['aksi'])
                ->make();
        }

        $totalPoin = MemberModel::query()->aktif()->sum('poin');

        $riwayatReward = RewardModel::query()->with('member')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('banksampah::backend.reward.index', compact('totalPoin', 'riwayatReward'));
    }

    /**
     * Form tukar poin
     */
    public function formTukar($memberId)
    {
        $member = MemberModel::query()->findOrFail($memberId);
        $config = [
            'reward' => [
                'enabled'            => setting('bank_sampah_reward_aktif') == 1,
                'minimal_poin_tukar' => (int) (setting('bank_sampah_minimal_poin_tukar') ?: 100),
            ],
        ];

        return view('banksampah::backend.reward.form_tukar', compact('member', 'config'));
    }

    /**
     * Proses tukar poin
     */
    public function prosesTukar($memberId)
    {
        isCan('u');
        // issue #65: validasi via FormRequest; logic bisnis via Service/Action
        $req = TukarPoinRequest::createFrom(request());
        $req->validate($req->rules(), $req->messages());

        $member  = MemberModel::query()->findOrFail($memberId);
        $minimal = (int) (setting('bank_sampah_minimal_poin_tukar') ?: 100);

        if ($member->poin < $req->input('poin')) {
            return redirect_with('error', 'Poin tidak mencukupi. Poin saat ini: ' . $member->poin, ci_route('bank-sampah.reward'));
        }

        if ((int) $req->input('poin') < $minimal) {
            return redirect_with('error', "Minimal poin untuk tukar adalah {$minimal}", ci_route('bank-sampah.reward'));
        }

        try {
            app(TukarPoinAction::class)->handle($member, (int) $req->input('poin'), (string) $req->input('keterangan'));

            $configId = identitas('id');
            Cache::forget(LaporanBankSampah::cacheKeyDashboard($configId, (int) date('n'), (int) date('Y')));
            Cache::forget("banksampah_dash_grafik_{$configId}");

            return redirect_with('success', 'Berhasil menukar ' . $req->input('poin') . ' poin untuk ' . $member->nama, ci_route('bank-sampah.reward'));
        } catch (PoinTidakCukupException) {
            return redirect_with('error', 'Poin tidak mencukupi. Silakan coba lagi.', ci_route('bank-sampah.reward'));
        } catch (NasabahNonaktifException) {
            return redirect_with('error', 'Nasabah berstatus nonaktif. Aktifkan dulu untuk menukar poin.', ci_route('bank-sampah.reward'));
        } catch (Throwable $e) {
            // Pesan exception bisa bocorkan SQL/tabel/path — log penuh, UI generik.
            Log::error('[BankSampah] prosesTukar gagal', ['exception' => $e]);

            return redirect_with('error', 'Gagal menukar poin. Silakan coba lagi.', ci_route('bank-sampah.reward'));
        }
    }

    /**
     * Riwayat poin per nasabah
     */
    public function riwayat($memberId)
    {
        if (request()->ajax()) {
            return datatables()->of(RewardModel::query()->where('member_id', $memberId))
                ->addIndexColumn()
                ->make();
        }

        $member = MemberModel::query()->findOrFail($memberId);

        return view('banksampah::backend.reward.riwayat', compact('member'));
    }
}
