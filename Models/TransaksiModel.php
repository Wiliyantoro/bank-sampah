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
use Illuminate\Support\Facades\DB;

/**
 * @property int                          $id
 * @property int                          $config_id
 * @property string                       $no_transaksi
 * @property int                          $member_id
 * @property int                          $lokasi_id
 * @property mixed                        $tipe
 * @property float                        $total
 * @property float                        $bayar
 * @property int                          $poin
 * @property string|null                  $keterangan
 * @property int                          $user_id
 * @property \Illuminate\Support\Carbon   $created_at
 * @property \Illuminate\Support\Carbon   $updated_at
 * @property int|null                     $created_by
 * @property int|null                     $updated_by
 * @property-read string|null $ym          — alias selectRaw grafik dashboard
 * @property-read float       $nominal     — alias selectRaw agregasi
 * @property-read string|null $tgl         — alias selectRaw DATE() rekap laporan
 * @property-read int         $jumlah      — alias selectRaw COUNT() rekap laporan
 * @property-read \Modules\BankSampah\Models\MemberModel $member
 * @property-read \Modules\BankSampah\Models\LokasiModel $lokasi
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Modules\BankSampah\Models\TransaksiDetailModel> $detail
 */

class TransaksiModel extends BaseModel
{
    use Author;

    use ConfigId;

    protected $table = 'bank_sampah_transaksi';

    /**
     * issue #61: whitelist $fillable — bukan $guarded kosong.
     * userstamps (created_by/updated_by) dikelola trait inti.
     */
    protected $fillable = [
        'config_id', 'no_transaksi', 'member_id', 'lokasi_id', 'tipe', 'total', 'bayar', 'poin', 'keterangan', 'user_id',
    ];

    protected $casts = [
        'tipe' => TipeTransaksiEnum::class,
        'total'      => 'decimal:2',
        'bayar'      => 'decimal:2',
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
     * Relasi ke lokasi
     */
    public function lokasi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LokasiModel::class, 'lokasi_id');
    }

    /**
     * Relasi ke detail transaksi
     */
    public function detail(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TransaksiDetailModel::class, 'transaksi_id');
    }


    /**
     * Generate nomor transaksi unik per desa (thread-safe)
     * Format: TRX-YYYYMMDD-XXXX
     */
    public static function generateNoTransaksi(): string
    {
        $configId = identitas('id');
        $date = date('Ymd');
        $prefix = 'TRX-' . $date . '-';

        return DB::transaction(function () use ($configId, $prefix) {
            $last = static::where('config_id', $configId)
                ->where('no_transaksi', 'LIKE', $prefix . '%')
                ->orderBy('id', 'desc')
                ->lockForUpdate()
                ->first();

            $nextNumber = 1;
            if ($last) {
                // BS-022: parse semua digit setelah prefix (bukan -4) agar
                // nomor urut > 9999 (5+ digit) tetap terhitung tanpa duplikat —
                // str_pad(min 4) tidak memangkas angka yang lebih panjang
                $lastNumber = (int) substr($last->no_transaksi, strlen($prefix));
                $nextNumber = $lastNumber + 1;
            }

            return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        });
    }
}
