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

use Modules\BankSampah\Services\SecurityManager;
use Modules\BankSampah\Services\ShareLinkSession;
use Modules\BankSampah\Models\MemberModel;
use Modules\BankSampah\Models\TransaksiModel;

/**
 * Dashboard warga — FRONTEND (publik).
 *
 * Autentikasi penuh Layanan Mandiri (D-001) belum tersedia. Akses warga
 * sementara memakai share-link satu kali; sesi modul berakhir setelah
 * 30 menit tidak aktif dan tidak mengubah sesi Layanan Mandiri inti.
 */
class WargaController extends WebModulController
{
    private const SHARE_LINK_RATE_LIMIT_DECAY_MINUTES = 15;

    private const SHARE_LINK_EXCHANGE_MAX_ATTEMPTS = 10;

    public $moduleName = 'BankSampah';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Dashboard warga
     */
    public function index()
    {
        $member  = null;
        $riwayat = collect();

        if (setting('bank_sampah_warga_aktif') != 1) {
            return view('banksampah::frontend.warga.index', [
                'member'        => null,
                'riwayat'       => collect(),
                'mandiriLogin'  => null,
                'error'         => 'Dashboard nasabah sedang tidak aktif.',
            ]);
        }

        $member = $this->memberSaatIni();

        if ($member && setting('bank_sampah_show_riwayat') == 1) {
            $riwayat = TransaksiModel::query()
                ->where('member_id', $member->id)
                ->orderBy('created_at', 'desc')
                ->limit((int) (setting('bank_sampah_max_riwayat') ?: 20))
                ->get();
        }

        return view('banksampah::frontend.warga.index', [
            'member'        => $member,
            'riwayat'       => $riwayat,
            'mandiriLogin'  => null,
            'error'         => null,
        ]);
    }

    /**
     * Tentukan member dari sesi share-link yang punya idle timeout.
     */
    protected function memberSaatIni()
    {
        $memberId = app(ShareLinkSession::class)->memberId();

        if (! $memberId) {
            return null;
        }

        $member = MemberModel::query()->where('aktif', 1)->find($memberId);

        if (! $member) {
            app(ShareLinkSession::class)->clear();
        }

        return $member;
    }

    /**
     * GET hanya menampilkan konfirmasi. Pemindai tautan tidak mengonsumsi token.
     */
    public function shareAccess($token)
    {
        if (setting('bank_sampah_warga_aktif') != 1) {
            return $this->shareConfirmation(null, 'Akses dashboard nasabah sedang tidak aktif.', 410);
        }

        $security = app(SecurityManager::class);
        $shareData = $security->inspectExpiringToken((string) $token, (int) identitas('id'));

        if ($shareData === null) {
            return $this->shareConfirmation(null, 'Tautan tidak valid, sudah dipakai, dicabut, atau kedaluwarsa.', 404);
        }

        return $this->shareConfirmation((string) $token);
    }

    /**
     * POST explicitly exchanges a one-time share token for a short-lived session.
     */
    public function exchangeShareToken()
    {
        $security = app(SecurityManager::class);
        $rateLimitResponse = $this->applyShareLinkRateLimit(
            $security,
            'exchange',
            self::SHARE_LINK_EXCHANGE_MAX_ATTEMPTS
        );

        if ($rateLimitResponse) {
            return $rateLimitResponse;
        }

        if (setting('bank_sampah_warga_aktif') != 1) {
            return redirect(url('bank-sampah/warga'))->with('error', 'Akses dashboard nasabah sedang tidak aktif.');
        }

        $token = (string) request()->input('token', '');
        $configId = (int) identitas('id');
        $memberId = $security->validateExpiringToken($token, $configId);

        if (! $memberId) {
            $security->logEvent('share_link_unavailable', ['reason' => 'invalid_expired_used_or_revoked'], 'warning');

            return redirect(url('bank-sampah/warga'))->with('error', 'Tautan tidak valid, sudah dipakai, dicabut, atau kedaluwarsa.');
        }

        $member = MemberModel::query()->where('aktif', 1)->find($memberId);

        if (! $member) {
            $security->logEvent('share_link_member_unavailable', ['member_id' => $memberId], 'warning');

            return redirect(url('bank-sampah/warga'))->with('error', 'Data nasabah sudah tidak tersedia. Minta tautan baru kepada petugas.');
        }

        session()->regenerate();
        app(ShareLinkSession::class)->start((int) $member->id);
        $security->logEvent('share_link_login', ['member_id' => $member->id]);

        return redirect(url('bank-sampah/warga'));
    }

    private function applyShareLinkRateLimit(SecurityManager $security, string $bucket, int $maxAttempts)
    {
        $ip = (string) (request()->ip() ?: request()->server('REMOTE_ADDR', 'unknown'));
        $rateLimitKey = 'share_link_' . $bucket . '_' . hash('sha256', $ip);
        $rateLimit = $security->checkRateLimit(
            $rateLimitKey,
            $maxAttempts,
            self::SHARE_LINK_RATE_LIMIT_DECAY_MINUTES
        );

        if ($rateLimit['blocked']) {
            $response = $this->shareConfirmation(
                null,
                'Terlalu banyak percobaan. Coba lagi setelah beberapa saat.',
                429
            );

            return $response->header('Retry-After', (string) $rateLimit['retry_after']);
        }

        $security->recordAttempt(
            $rateLimitKey,
            $maxAttempts,
            self::SHARE_LINK_RATE_LIMIT_DECAY_MINUTES
        );

        return null;
    }

    private function shareConfirmation(?string $token, ?string $error = null, int $status = 200)
    {
        return response()->view('banksampah::frontend.warga.share-confirm', [
            'token' => $token,
            'error' => $error,
        ], $status)
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Logout warga — hanya hapus sesi milik modul.
     * Sesi Layanan Mandiri inti TIDAK disentuh.
     */
    public function logout()
    {
        app(ShareLinkSession::class)->clear();

        return redirect(url('bank-sampah/warga'));
    }
}
