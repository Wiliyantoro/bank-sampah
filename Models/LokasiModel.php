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

use App\Models\BaseModel;
use App\Traits\Author;
use App\Traits\ConfigId;

/**
 * @property int                          $id
 * @property int                          $config_id
 * @property string                       $nama
 * @property string                       $kode
 * @property string|null                  $alamat
 * @property string                       $penanggung_jawab
 * @property string                       $no_hp
 * @property int                          $is_default
 * @property string                       $sumber
 * @property int                          $aktif
 * @property \Illuminate\Support\Carbon   $created_at
 * @property \Illuminate\Support\Carbon   $updated_at
 * @property int|null                     $created_by
 * @property int|null                     $updated_by
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Modules\BankSampah\Models\MemberModel> $member
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Modules\BankSampah\Models\TransaksiModel> $transaksi
 */

class LokasiModel extends BaseModel
{
    use Author;

    use ConfigId;

    protected $table = 'bank_sampah_lokasi';

    /**
     * issue #61: whitelist $fillable — bukan $guarded kosong.
     * userstamps (created_by/updated_by) dikelola trait inti.
     */
    protected $fillable = [
        'config_id', 'nama', 'kode', 'alamat', 'penanggung_jawab', 'no_hp', 'is_default', 'sumber', 'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'is_default' => 'boolean',
        'created_at' => 'date:Y-m-d H:i:s',
        'updated_at' => 'date:Y-m-d H:i:s',
    ];

    /**
     * Relasi ke member
     */
    public function member(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MemberModel::class, 'lokasi_id');
    }

    /**
     * Relasi ke transaksi
     */
    public function transaksi(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TransaksiModel::class, 'lokasi_id');
    }


    /**
     * Scope: hanya yang aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('aktif', 1);
    }

    /**
     * Cek apakah ini data bawaan sistem
     */
    public function isDefault(): bool
    {
        return (bool) $this->is_default;
    }
}
