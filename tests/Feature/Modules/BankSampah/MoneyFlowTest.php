<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */

namespace Tests\Feature\Modules\BankSampah;

use Illuminate\Support\Facades\DB;
use Modules\BankSampah\Exceptions\NasabahNonaktifException;
use Modules\BankSampah\Exceptions\PoinTidakCukupException;
use Modules\BankSampah\Exceptions\SampahNonaktifException;
use Modules\BankSampah\Exceptions\SaldoTidakCukupException;
use Modules\BankSampah\Models\MemberModel;
use Modules\BankSampah\Models\RewardModel;
use Modules\BankSampah\Models\SampahModel;
use Modules\BankSampah\Models\TransaksiModel;
use Modules\BankSampah\Services\LaporanBankSampah;
use Modules\BankSampah\Services\ProsesSetorAction;
use Modules\BankSampah\Services\ProsesTarikAction;
use Modules\BankSampah\Services\TukarPoinAction;
use Modules\BankSampah\Tests\Support\SettingStore;
use Modules\BankSampah\Tests\TestCase;

/**
 * Feature test alur uang (checklist #107 butir 7):
 * setor, tarik, tukar poin, rekap laporan, dan isolasi config_id.
 *
 * Dijalankan pada SQLite in-memory harness — action bisnis dipakai
 * apa adanya (tanpa mock), sehingga rollback transaksi dan scope
 * desa teruji perilaku, bukan teks sumber.
 */
class MoneyFlowTest extends TestCase
{
    protected function setUp(): void
    {
        $this->mockSetting();

        parent::setUp();

        $this->createBankSampahTables();

        SettingStore::set([
            'bank_sampah_poin_per_kg'  => 10,
            'bank_sampah_reward_aktif' => 1,
        ]);
    }

    /**
     * setting() = helper core; di harness didefinisikan sekali per proses
     * dengan guard function_exists, membaca SettingStore. App penuh memakai
     * setting() asli (guard terlewat).
     */
    protected function mockSetting(): void
    {
        if (! function_exists('setting')) {
            eval('
                function setting($key = null, $default = null) {
                    return \\Modules\\BankSampah\\Tests\\Support\\SettingStore::get($key, $default);
                }
            ');
        }
    }

    protected function buatNasabah(array $overrides = []): object
    {
        return $this->createMember(array_merge([
            'saldo' => 0,
            'poin'  => 0,
            'aktif' => 1,
        ], $overrides));
    }

    protected function buatSampah(array $overrides = []): object
    {
        return $this->createSampah(array_merge([
            'nama'       => 'Plastik',
            'satuan'     => 'kg',
            'harga_beli' => 2000,
            'stok'       => 0,
            'aktif'      => 1,
        ], $overrides));
    }

    // ==================== SETOR ====================

    public function test_setor_updates_saldo_poin_stok_and_creates_rows(): void
    {
        $member = $this->buatNasabah();
        $sampah = $this->buatSampah();

        [$m, $total, $totalBerat, $poin, $transaksi] = app(ProsesSetorAction::class)
            ->handle($member->id, null, [['sampah_id' => $sampah->id, 'berat' => 2.5]], 'Setor pagi');

        $this->assertEquals(5000.0, (float) $total);    // 2.5 kg × Rp2.000
        $this->assertEquals(2.5, (float) $totalBerat);
        $this->assertEquals(25, $poin);                 // 2.5 kg × 10 poin/kg

        $m = MemberModel::query()->find($member->id);
        $this->assertEquals(5000.0, (float) $m->saldo);
        $this->assertEquals(25, $m->poin);

        $this->assertEquals(2.5, (float) SampahModel::query()->find($sampah->id)->stok);

        $this->assertMatchesRegularExpression('/^TRX-\d{8}-\d{4}$/', $transaksi->no_transaksi);
        $this->assertSame('setor', $transaksi->tipe->value);

        $detail = DB::table('bank_sampah_transaksi_detail')->where('transaksi_id', $transaksi->id)->first();
        $this->assertNotNull($detail, 'baris detail transaksi harus terbentuk');
        $this->assertEquals(2000.0, (float) $detail->harga);
        $this->assertEquals(5000.0, (float) $detail->subtotal);

        $reward = RewardModel::query()->where('transaksi_id', $transaksi->id)->first();
        $this->assertNotNull($reward, 'reward ADD harus terbentuk saat reward_aktif');
        $this->assertSame('add', $reward->tipe->value);
        $this->assertEquals(25, $reward->poin);
    }

    public function test_setor_sums_multiple_items_and_updates_each_stock(): void
    {
        $member  = $this->buatNasabah();
        $plastik = $this->buatSampah(['nama' => 'Plastik', 'harga_beli' => 2000]);
        $kertas  = $this->buatSampah(['nama' => 'Kertas', 'harga_beli' => 1500]);

        [, $total, $totalBerat, , $transaksi] = app(ProsesSetorAction::class)
            ->handle($member->id, null, [
                ['sampah_id' => $plastik->id, 'berat' => 2.0],   // 4000
                ['sampah_id' => $kertas->id, 'berat' => 1.0],    // 1500
            ]);

        $this->assertEquals(5500.0, (float) $total);
        $this->assertEquals(3.0, (float) $totalBerat);
        $this->assertSame(2, DB::table('bank_sampah_transaksi_detail')->where('transaksi_id', $transaksi->id)->count());
        $this->assertEquals(2.0, (float) SampahModel::query()->find($plastik->id)->stok);
        $this->assertEquals(1.0, (float) SampahModel::query()->find($kertas->id)->stok);
    }

    public function test_setor_rejects_nonactive_member(): void
    {
        $member = $this->buatNasabah(['aktif' => 0]);
        $sampah = $this->buatSampah();

        try {
            app(ProsesSetorAction::class)->handle($member->id, null, [['sampah_id' => $sampah->id, 'berat' => 1]]);
            $this->fail('NasabahNonaktifException diharapkan');
        } catch (NasabahNonaktifException) {
            $this->assertSame(0, TransaksiModel::query()->count(), 'tidak boleh ada transaksi tertinggal');
        }
    }

    public function test_setor_rejects_nonactive_sampah(): void
    {
        $member = $this->buatNasabah();
        $sampah = $this->buatSampah(['aktif' => 0]);

        try {
            app(ProsesSetorAction::class)->handle($member->id, null, [['sampah_id' => $sampah->id, 'berat' => 1]]);
            $this->fail('SampahNonaktifException diharapkan');
        } catch (SampahNonaktifException) {
            $this->assertEquals(0.0, (float) MemberModel::query()->find($member->id)->saldo, 'saldo tidak boleh berubah');
            $this->assertSame(0, TransaksiModel::query()->count());
        }
    }

    // ==================== TARIK ====================

    public function test_tarik_decrements_saldo_and_creates_transaksi(): void
    {
        $member = $this->buatNasabah(['saldo' => 10000]);

        [$m, $transaksi] = app(ProsesTarikAction::class)->handle($member->id, 4000.0, 'Penarikan');

        $this->assertSame('tarik', $transaksi->tipe->value);
        $this->assertEquals(6000.0, (float) MemberModel::query()->find($member->id)->saldo);
    }

    public function test_tarik_insufficient_saldo_throws_and_rolls_back(): void
    {
        $member = $this->buatNasabah(['saldo' => 1000]);

        try {
            app(ProsesTarikAction::class)->handle($member->id, 5000.0);
            $this->fail('SaldoTidakCukupException diharapkan');
        } catch (SaldoTidakCukupException) {
            // saldo utuh + baris transaksi hasil rollback (create sebelum guard)
            $this->assertEquals(1000.0, (float) MemberModel::query()->find($member->id)->saldo);
            $this->assertSame(0, TransaksiModel::query()->count(), 'transaksi yang sudah dibuat harus ter-rollback');
        }
    }

    // ==================== TUKAR POIN ====================

    public function test_tukar_poin_decrements_and_creates_reward(): void
    {
        $member = MemberModel::query()->findOrFail($this->buatNasabah(['poin' => 100])->id);

        app(TukarPoinAction::class)->handle($member, 30, 'Hadiah Alain');

        $this->assertEquals(70, MemberModel::query()->find($member->id)->poin);

        $reward = RewardModel::query()->where('member_id', $member->id)->first();
        $this->assertNotNull($reward);
        $this->assertSame('tukar', $reward->tipe->value);
        $this->assertEquals(30, $reward->poin);
    }

    public function test_tukar_poin_insufficient_throws_and_keeps_poin(): void
    {
        $member = MemberModel::query()->findOrFail($this->buatNasabah(['poin' => 10])->id);

        try {
            app(TukarPoinAction::class)->handle($member, 50, 'Kedaluwarsa');
            $this->fail('PoinTidakCukupException diharapkan');
        } catch (PoinTidakCukupException) {
            $this->assertEquals(10, MemberModel::query()->find($member->id)->poin);
            $this->assertSame(0, RewardModel::query()->count());
        }
    }

    // ==================== LAPORAN ====================

    public function test_laporan_rekap_aggregates_setor_and_tarik(): void
    {
        $member = $this->buatNasabah(['saldo' => 20000]);
        $sampah = $this->buatSampah(['harga_beli' => 1000]);

        app(ProsesSetorAction::class)->handle($member->id, null, [['sampah_id' => $sampah->id, 'berat' => 5]]);  // 5000
        app(ProsesSetorAction::class)->handle($member->id, null, [['sampah_id' => $sampah->id, 'berat' => 3]]);  // 3000
        app(ProsesTarikAction::class)->handle($member->id, 2000.0);

        $rekap = app(LaporanBankSampah::class)->dataRekap((int) date('n'), (int) date('Y'));

        $this->assertEquals(2, $rekap['totalSetor']->jumlah);
        $this->assertEquals(8000.0, (float) $rekap['totalSetor']->nominal);
        $this->assertEquals(1, $rekap['totalTarik']->jumlah);
        $this->assertEquals(2000.0, (float) $rekap['totalTarik']->nominal);
        $this->assertArrayHasKey('rekapHarian', $rekap);
        $this->assertNotEmpty($rekap['rekapHarian'], 'rekap harian terisi untuk bulan berjalan');
    }

    // ==================== ISOLASI config_id ====================

    public function test_config_id_scope_hides_other_village_data(): void
    {
        $own = $this->buatNasabah();

        // Data desa lain (config_id=2) — di-insert langsung (bypass model)
        DB::table('bank_sampah_member')->insert([
            'config_id'  => 2,
            'uuid'       => '22222222-2222-2222-2222-222222222222',
            'no_member'  => 'BS-99999',
            'nama'       => 'Nasabah Desa Lain',
            'saldo'      => 7777,
            'poin'       => 0,
            'aktif'      => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherId = (int) DB::table('bank_sampah_member')->where('config_id', 2)->value('id');

        $this->assertNotNull(MemberModel::query()->find($own->id), 'data desa sendiri terlihat');
        $this->assertNull(MemberModel::query()->find($otherId), 'data desa lain TIDAK boleh terlihat');
        $this->assertSame(1, MemberModel::query()->count(), 'count ter-scope per desa');
    }
}
