<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Modules\BankSampah\Models;

use Modules\BankSampah\Enums\RewardTipeEnum;
use Modules\BankSampah\Enums\TipeTransaksiEnum;
use App\Models\BaseModel;
use App\Traits\Author;
use App\Traits\ConfigId;

/**
 * @property int                          $id
 * @property int                          $config_id
 * @property int                          $member_id
 * @property int                          $transaksi_id
 * @property mixed                        $tipe
 * @property int                          $poin
 * @property string                       $keterangan
 * @property \Illuminate\Support\Carbon   $created_at
 * @property \Illuminate\Support\Carbon   $updated_at
 * @property int|null                     $created_by
 * @property int|null                     $updated_by
 * @property-read \Modules\BankSampah\Models\MemberModel $member
 * @property-read \Modules\BankSampah\Models\TransaksiModel $transaksi
 */

class RewardModel extends BaseModel
{
    use Author;

    use ConfigId;

    protected $table = 'bank_sampah_reward';

    /**
     * issue #61: whitelist $fillable — bukan $guarded kosong.
     * userstamps (created_by/updated_by) dikelola trait inti.
     */
    protected $fillable = [
        'config_id', 'member_id', 'transaksi_id', 'tipe', 'poin', 'keterangan',
    ];

    protected $casts = [
        'tipe'       => RewardTipeEnum::class,
        'poin'       => 'integer',
        'created_at' => 'date:Y-m-d H:i:s',
        'updated_at' => 'date:Y-m-d H:i:s',
    ];

    /**
     * Relasi ke member
     */

    public function member(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MemberModel::class, 'member_id');
    }

    /**
     * Relasi ke transaksi
     */
    public function transaksi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TransaksiModel::class, 'transaksi_id');
    }

}
