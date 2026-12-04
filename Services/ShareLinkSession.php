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

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class ShareLinkSession
{
    public const LIFETIME_MINUTES = 30;

    private const MEMBER_KEY = 'bank_sampah_member_id';

    private const EXPIRES_KEY = 'bank_sampah_member_expires_at';

    public function __construct(private Session $session)
    {
    }

    public function start(int $memberId): void
    {
        if ($memberId < 1) {
            throw new InvalidArgumentException('Member ID must be positive.');
        }

        $this->session->put([
            self::MEMBER_KEY  => $memberId,
            self::EXPIRES_KEY => Carbon::now()->addMinutes(self::LIFETIME_MINUTES)->timestamp,
        ]);
    }

    public function memberId(): ?int
    {
        $memberId = $this->session->get(self::MEMBER_KEY);
        $expiresAt = $this->session->get(self::EXPIRES_KEY);

        if (! is_numeric($memberId)
            || (int) $memberId < 1
            || ! is_numeric($expiresAt)
            || (int) $expiresAt <= Carbon::now()->timestamp
        ) {
            $this->clear();

            return null;
        }

        $this->session->put(
            self::EXPIRES_KEY,
            Carbon::now()->addMinutes(self::LIFETIME_MINUTES)->timestamp
        );

        return (int) $memberId;
    }

    public function clear(): void
    {
        $this->session->forget([self::MEMBER_KEY, self::EXPIRES_KEY]);
    }
}
