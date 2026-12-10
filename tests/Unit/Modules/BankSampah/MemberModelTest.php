<?php

/*
 * File ini bagian dari OpenSID - Modul Bank Sampah
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 */
namespace Modules\BankSampah\Tests\Unit\Modules\BankSampah;

use Modules\BankSampah\Tests\TestCase;

class MemberModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createBankSampahTables();
    }

    public function test_table_name(): void
    {
        $model = new \Modules\BankSampah\Models\MemberModel();
        $this->assertEquals('bank_sampah_member', $model->getTable());
    }

    public function test_hidden_attributes(): void
    {
        $model = new \Modules\BankSampah\Models\MemberModel();
        $hidden = $model->getHidden();
        
        // D-001: pin modul dihapus; token share-link yang disembunyikan
        $this->assertContains('uuid', $hidden);
    }

    public function test_uuid_is_generated_on_creation(): void
    {
        // Lewat Eloquent::create supaya hook creating() model berjalan
        // (createMember helper pakai DB::table yang bypass hook).
        $member = \Modules\BankSampah\Models\MemberModel::create([
            'config_id' => $this->configId,
            'no_member' => 'BS-90001',
            'nama'      => 'Nasabah UUID',
        ]);

        $this->assertNotEmpty($member->uuid);
    }

    public function test_tambah_saldo_increments_atomically(): void
    {
        $member = $this->createMember(['saldo' => 1000]);
        
        $model = \Modules\BankSampah\Models\MemberModel::find($member->id);
        $result = $model->tambahSaldo(500);
        
        // Check database directly
        $saldo = \DB::table('bank_sampah_member')
            ->where('id', $member->id)
            ->value('saldo');
        
        $this->assertEquals(1500, $saldo);
    }

    public function test_kurangi_saldo_decrements_atomically(): void
    {
        $member = $this->createMember(['saldo' => 1000]);
        
        $model = \Modules\BankSampah\Models\MemberModel::find($member->id);
        $result = $model->kurangiSaldo(300);
        
        $saldo = \DB::table('bank_sampah_member')
            ->where('id', $member->id)
            ->value('saldo');
        
        $this->assertEquals(700, $saldo);
    }

    public function test_kurangi_saldo_fails_when_insufficient(): void
    {
        $member = $this->createMember(['saldo' => 100]);
        
        $model = \Modules\BankSampah\Models\MemberModel::find($member->id);
        $result = $model->kurangiSaldo(500);
        
        $this->assertFalse($result);
        
        // Saldo should remain unchanged
        $saldo = \DB::table('bank_sampah_member')
            ->where('id', $member->id)
            ->value('saldo');
        
        $this->assertEquals(100, $saldo);
    }

    public function test_tambah_poin_increments_atomically(): void
    {
        $member = $this->createMember(['poin' => 50]);
        
        $model = \Modules\BankSampah\Models\MemberModel::find($member->id);
        $result = $model->tambahPoin(25);
        
        $poin = \DB::table('bank_sampah_member')
            ->where('id', $member->id)
            ->value('poin');
        
        $this->assertEquals(75, $poin);
    }

    public function test_tukar_poin_decrements_atomically(): void
    {
        $member = $this->createMember(['poin' => 100]);
        
        $model = \Modules\BankSampah\Models\MemberModel::find($member->id);
        $result = $model->tukarPoin(30);
        
        $poin = \DB::table('bank_sampah_member')
            ->where('id', $member->id)
            ->value('poin');
        
        $this->assertEquals(70, $poin);
    }

    public function test_tukar_poin_fails_when_insufficient(): void
    {
        $member = $this->createMember(['poin' => 10]);
        
        $model = \Modules\BankSampah\Models\MemberModel::find($member->id);
        $result = $model->tukarPoin(50);
        
        $this->assertFalse($result);
        
        // Poin should remain unchanged
        $poin = \DB::table('bank_sampah_member')
            ->where('id', $member->id)
            ->value('poin');
        
        $this->assertEquals(10, $poin);
    }

    public function test_generate_no_member_unique_per_desa(): void
    {
        $this->createMember(['no_member' => 'BS-00001']);

        $noMember = \DB::transaction(fn () => \Modules\BankSampah\Models\MemberModel::generateNoMember('BS', $this->configId));

        $this->assertSame('BS-00002', $noMember);
    }

    public function test_generated_numbers_increment_when_inserted_inside_each_desa_transaction(): void
    {
        \DB::table('config')->insert([
            'id' => 2,
            'nama_desa' => 'Desa Test 2',
            'nama_kecamatan' => 'Kecamatan Test',
            'nama_kabupaten' => 'Kabupaten Test',
            'created_at' => now(),
        ]);

        $first = \DB::transaction(function (): string {
            $number = \Modules\BankSampah\Models\MemberModel::generateNoMember('BS', $this->configId);
            $this->createMember(['no_member' => $number]);

            return $number;
        });
        $second = \DB::transaction(function (): string {
            $number = \Modules\BankSampah\Models\MemberModel::generateNoMember('BS', $this->configId);
            $this->createMember(['no_member' => $number]);

            return $number;
        });
        $otherVillage = \DB::transaction(function (): string {
            $number = \Modules\BankSampah\Models\MemberModel::generateNoMember('BS', 2);
            $this->createMember(['config_id' => 2, 'no_member' => $number]);

            return $number;
        });

        $this->assertSame('BS-00001', $first);
        $this->assertSame('BS-00002', $second);
        $this->assertSame('BS-00001', $otherVillage);
    }
}
