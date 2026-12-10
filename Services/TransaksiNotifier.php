<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Modules\BankSampah\Services;

use App\Models\PendudukMandiri;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\BankSampah\Models\MemberModel;
use Throwable;

/**
 * Efek samping pasca-transaksi: notifikasi in-app warga + flush cache
 * dashboard. Dipisah dari TransaksiController agar controller tetap
 * fokus pada alur transaksi (P2 issue #107).
 */
class TransaksiNotifier
{
    /**
     * issue #56: notifikasi in-app ke nasabah lewat log_notifikasi_mandiri
     * (dashboard Layanan Mandiri inti). Gagal tidak mengganggu transaksi.
     * Kontrak FK inti: id_user_mandiri = tweb_penduduk_mandiri.id_pend.
     */
    public function notifyWarga(MemberModel $member, string $judul, string $isi): void
    {
        try {
            // ConfigId trait auto-filter by current desa
            $mandiri = PendudukMandiri::where('id_pend', $member->penduduk_id)
                ->value('id_pend');

            if (empty($mandiri)) {
                return;
            }

            // Model inti (fillable cocok: id_user_mandiri, config_id, judul,
            // isi, payload, read) — timestamps otomatis dari Eloquent.
            \App\Models\LogNotifikasiMandiri::create([
                'id_user_mandiri' => $mandiri,
                'config_id'       => identitas('id'),
                'judul'           => $judul,
                'isi'             => $isi,
                'payload'         => 'bank-sampah',
                'read'            => 0,
            ]);
        } catch (Throwable $e) {
            Log::warning('[BankSampah] Gagal kirim notifikasi in-app warga', [
                'member_id' => $member->id,
                'exception' => $e,
            ]);
        }
    }

    /**
     * issue #64: cache dashboard/grafik basi setelah transaksi — dibuang
     * langsung setelah commit (dulu: 0 Cache::forget, angka basi).
     */
    public function flushDashboardCache(): void
    {
        $configId = identitas('id');

        Cache::forget(LaporanBankSampah::cacheKeyDashboard($configId, (int) date('n'), (int) date('Y')));
        Cache::forget("banksampah_dash_grafik_{$configId}");
    }
}
