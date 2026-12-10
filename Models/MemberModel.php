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
use App\Models\Penduduk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property int                          $id
 * @property int                          $config_id
 * @property string                       $uuid
 * @property string                       $no_member
 * @property string                       $nama
 * @property string|null                  $alamat
 * @property string                       $no_hp
 * @property int                          $penduduk_id
 * @property int                          $lokasi_id
 * @property float                        $saldo
 * @property int                          $poin
 * @property int                          $aktif
 * @property \Illuminate\Support\Carbon   $created_at
 * @property \Illuminate\Support\Carbon   $updated_at
 * @property int|null                     $created_by
 * @property int|null                     $updated_by
 * @property-read \Modules\BankSampah\Models\LokasiModel $lokasi
 * @property-read \App\Models\Penduduk $penduduk
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Modules\BankSampah\Models\TransaksiModel> $transaksi
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Modules\BankSampah\Models\RewardModel> $reward
 */

class MemberModel extends BaseModel
{
    use Author;

    use ConfigId;

    protected $table = 'bank_sampah_member';

    /**
     * uuid disembunyikan dari serialisasi JSON/array (D-001) — token
     * share-link tidak boleh bocor lewat respons DataTables/API.
     */
    protected $hidden = ['uuid'];

    /**
     * issue #61: whitelist $fillable — bukan $guarded kosong.
     * userstamps (created_by/updated_by) dikelola trait inti.
     */
    protected $fillable = [
        'config_id', 'penduduk_id', 'no_member', 'nama', 'alamat', 'no_hp', 'lokasi_id', 'aktif'
    // issue #61: saldo & poin diubah via method khusus (tambahSaldo/kurangiSaldo), bukan mass-assignment,
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'saldo'      => 'decimal:2',
        'poin'       => 'integer',
        'created_at' => 'date:Y-m-d H:i:s',
        'updated_at' => 'date:Y-m-d H:i:s',
    ];

    /**
     * hidden input kosong di form terkirim sbg string `''`,
     * MySQL strict menolak `''` utk kolom integer nullable (errno 1366 /
     * SQLSTATE 22007 → 500 saat simpan nasabah tanpa warga/lokasi).
     * Normalisasi di model supaya semua sumber data (insert/update) aman.
     */
    public function setPendudukIdAttribute($value): void
    {
        $this->attributes['penduduk_id'] = ($value === '' || $value === null) ? null : (int) $value;
    }

    public function setLokasiIdAttribute($value): void
    {
        $this->attributes['lokasi_id'] = ($value === '' || $value === null) ? null : (int) $value;
    }

    /**
     * Auto-generate UUID on creation
     */
    protected static function booted(): void
    {
        static::creating(function (MemberModel $member) {
            if (empty($member->uuid)) {
                $member->uuid = Str::uuid()->toString();
            }
        });

        // #103: nomor HP nasabah = satu sumber dengan data penduduk —
        // bila terhubung penduduk dan no_hp diisi, simpan juga ke
        // tweb_penduduk.telepon (tercakup semua jalur tulis).
        static::saved(function (MemberModel $member) {
            if ($member->penduduk_id && filled($member->no_hp)) {
                // ConfigId trait auto-filter by current desa
                \App\Models\Penduduk::where('id', $member->penduduk_id)
                    ->update(['telepon' => $member->no_hp]);
            }
        });
    }

    /**
     * Relasi ke lokasi
     */
    public function lokasi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LokasiModel::class, 'lokasi_id');
    }

    /**
     * Relasi ke data penduduk OpenSID (tweb_penduduk)
     */
    public function penduduk(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'penduduk_id');
    }

    /**
     * Relasi ke transaksi
     */
    public function transaksi(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TransaksiModel::class, 'member_id');
    }

    /**
     * Relasi ke reward
     */
    public function reward(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RewardModel::class, 'member_id');
    }


    /**
     * Scope: hanya yang aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('aktif', 1);
    }

    /**
     * Generate a per-desa number while the caller holds a transaction lock.
     * The config row serializes inserts even when no member row exists yet.
     */
    public static function generateNoMember(string $prefix = 'BS', ?int $configId = null): string
    {
        $configId ??= (int) identitas('id');

        if ($configId < 1 || preg_match('/^[A-Za-z0-9-]{1,14}$/D', $prefix) !== 1) {
            throw new \InvalidArgumentException('Prefix nomor member atau config ID tidak valid.');
        }

        if (DB::transactionLevel() < 1) {
            throw new \LogicException('generateNoMember() harus dipanggil di dalam transaksi.');
        }

        $config = DB::table('config')->where('id', $configId)->lockForUpdate()->first();
        if (! $config) {
            throw new \RuntimeException('Konfigurasi desa tidak ditemukan.');
        }

        $maxSequence = DB::table('bank_sampah_member')
            ->where('config_id', $configId)
            ->where('no_member', 'LIKE', $prefix . '-%')
            ->selectRaw('MAX(CAST(SUBSTR(no_member, ?) AS INTEGER)) as max_sequence', [strlen($prefix) + 2])
            ->value('max_sequence');

        $nextNumber = (int) $maxSequence + 1;
        $noMember = $prefix . '-' . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);

        if (strlen($noMember) > 20) {
            throw new \OverflowException('Nomor member berikutnya melebihi panjang kolom.');
        }

        return $noMember;
    }

    /**
     * Tambah saldo (atomic)
     */
    public function tambahSaldo(float $jumlah): bool
    {
        $affected = DB::table($this->table)
            ->where('id', $this->id)
            ->increment('saldo', $jumlah);

        if ($affected > 0) {
            $this->refresh();
            return true;
        }
        return false;
    }

    /**
     * Kurangi saldo (atomic + check)
     */
    public function kurangiSaldo(float $jumlah): bool
    {
        $affected = DB::table($this->table)
            ->where('id', $this->id)
            ->where('saldo', '>=', $jumlah)
            ->decrement('saldo', $jumlah);

        if ($affected > 0) {
            $this->refresh();
            return true;
        }
        return false;
    }

    /**
     * Tambah poin (atomic)
     */
    public function tambahPoin(int $jumlah): bool
    {
        $affected = DB::table($this->table)
            ->where('id', $this->id)
            ->increment('poin', $jumlah);

        if ($affected > 0) {
            $this->refresh();
            return true;
        }
        return false;
    }

    /**
     * Tukar poin (atomic + check)
     */
    public function tukarPoin(int $jumlah): bool
    {
        $affected = DB::table($this->table)
            ->where('id', $this->id)
            ->where('poin', '>=', $jumlah)
            ->decrement('poin', $jumlah);

        if ($affected > 0) {
            $this->refresh();
            return true;
        }
        return false;
    }

    /**
     * Reset UUID (regenerate)
     */
    public function resetUuid(): string
    {
        $this->uuid = Str::uuid()->toString();
        $this->save();
        return $this->uuid;
    }
}
