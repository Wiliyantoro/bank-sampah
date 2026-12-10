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
 * @property int                          $kategori_id
 * @property string                       $nama
 * @property string                       $satuan
 * @property float                        $harga_beli
 * @property float                        $harga_jual
 * @property float                        $stok
 * @property int                          $is_default
 * @property string                       $sumber
 * @property int                          $aktif
 * @property \Illuminate\Support\Carbon   $created_at
 * @property \Illuminate\Support\Carbon   $updated_at
 * @property int|null                     $created_by
 * @property int|null                     $updated_by
 * @property-read \Modules\BankSampah\Models\KategoriModel $kategori
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Modules\BankSampah\Models\TransaksiDetailModel> $transaksiDetail
 */

class SampahModel extends BaseModel
{
    use Author;

    use ConfigId;

    protected $table = 'bank_sampah_sampah';

    /**
     * issue #61: whitelist $fillable — bukan $guarded kosong.
     * userstamps (created_by/updated_by) dikelola trait inti.
     */
    protected $fillable = [
        'config_id', 'kategori_id', 'nama', 'satuan', 'harga_beli', 'harga_jual', 'stok', 'is_default', 'sumber', 'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'is_default' => 'boolean',
        'harga_beli' => 'decimal:2',
        'harga_jual' => 'decimal:2',
        'stok'       => 'decimal:2',
        'created_at' => 'date:Y-m-d H:i:s',
        'updated_at' => 'date:Y-m-d H:i:s',
    ];

    /**
     * Relasi ke kategori
     */
    public function kategori(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(KategoriModel::class, 'kategori_id');
    }

    /**
     * Relasi ke detail transaksi
     */
    public function transaksiDetail(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TransaksiDetailModel::class, 'sampah_id');
    }


    /**
     * Scope: hanya yang aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('aktif', 1);
    }

    /**
     * Scope: hanya data bawaan (seeder)
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', 1);
    }

    /**
     * Scope: hanya data custom desa
     */
    public function scopeCustom($query)
    {
        return $query->where('is_default', 0);
    }

    /**
     * Cek apakah ini data bawaan sistem
     */
    public function isDefault(): bool
    {
        return (bool) $this->is_default;
    }

    /**
     * Cek apakah ini data custom desa
     */
    public function isCustom(): bool
    {
        return ! $this->isDefault();
    }

    /**
     * Tambah stok — atomik (UPDATE stok = stok + $jumlah), anti lost update
     */
    public function tambahStok(float $jumlah): bool
    {
        $affected = static::query()
            ->whereKey($this->getKey())
            ->increment('stok', $jumlah);

        // Sinkronkan nilai in-memory dari DB (refresh() no-op untuk model
        // yang belum persist — baca eksplisit agar selalu akurat)
        if ($affected > 0) {
            $stokBaru = static::query()->whereKey($this->getKey())->value('stok');
            if ($stokBaru !== null) {
                $this->stok = $stokBaru;
                $this->exists = true;
            }
        }

        return $affected > 0;
    }

    /**
     * Kurangi stok — atomik dengan guard stok >= jumlah.
     * Cek ketersediaan dan pengurangan dilakukan dalam 1 statement agar
     * dua transaksi tarik konkuren tidak bisa membuat stok minus.
     */
    public function kurangiStok(float $jumlah): bool
    {
        $affected = static::query()
            ->whereKey($this->getKey())
            ->where('stok', '>=', $jumlah)
            ->decrement('stok', $jumlah);

        if ($affected > 0) {
            $stokBaru = static::query()->whereKey($this->getKey())->value('stok');
            if ($stokBaru !== null) {
                $this->stok = $stokBaru;
                $this->exists = true;
            }
        }

        return $affected > 0;
    }
}
