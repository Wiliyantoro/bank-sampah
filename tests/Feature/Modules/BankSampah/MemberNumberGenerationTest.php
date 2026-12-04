<?php

namespace Tests\Feature\Modules\BankSampah;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Modules\BankSampah\Models\MemberModel;
use PHPUnit\Framework\TestCase;

class MemberNumberGenerationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $app = new Container();
        Container::setInstance($app);
        $capsule = new Capsule($app);
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
        $app->instance('db', $capsule->getDatabaseManager());
        $app->instance('db.schema', $capsule->getConnection()->getSchemaBuilder());
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);

        Schema::create('config', static function (Blueprint $table): void {
            $table->increments('id');
        });
        Schema::create('bank_sampah_member', static function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('config_id');
            $table->string('no_member', 20);
            $table->unique(['config_id', 'no_member']);
        });
        DB::table('config')->insert([['id' => 1], ['id' => 2]]);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(new Container());
        \Illuminate\Database\Eloquent\Model::unsetConnectionResolver();
        parent::tearDown();
    }

    public function testGeneratorRequiresAnOuterInsertTransaction(): void
    {
        $this->expectException(\LogicException::class);
        MemberModel::generateNoMember('BS', 1);
    }

    public function testNumbersIncrementAndRemainScopedPerVillage(): void
    {
        $firstVillageNumbers = DB::transaction(function (): array {
            $first = MemberModel::generateNoMember('BS', 1);
            DB::table('bank_sampah_member')->insert(['config_id' => 1, 'no_member' => $first]);

            $second = MemberModel::generateNoMember('BS', 1);
            DB::table('bank_sampah_member')->insert(['config_id' => 1, 'no_member' => $second]);

            return [$first, $second];
        });
        $otherVillageNumber = DB::transaction(function (): string {
            $number = MemberModel::generateNoMember('BS', 2);
            DB::table('bank_sampah_member')->insert(['config_id' => 2, 'no_member' => $number]);

            return $number;
        });

        self::assertSame(['BS-00001', 'BS-00002'], $firstVillageNumbers);
        self::assertSame('BS-00001', $otherVillageNumber);
    }

    public function testGeneratorLocksTheStableVillageRow(): void
    {
        $model = file_get_contents(dirname(__DIR__, 4) . '/Modules/BankSampah/Models/MemberModel.php');
        $generatorStart = strpos($model, 'public static function generateNoMember');
        $saldoMethodStart = strpos($model, 'public function tambahSaldo', $generatorStart);
        $generator = substr($model, $generatorStart, $saldoMethodStart - $generatorStart);

        self::assertStringContainsString('DB::transactionLevel()', $generator);
        self::assertStringContainsString('DB::table(\'config\')->where(\'id\', $configId)->lockForUpdate()->first()', $generator);
        self::assertStringContainsString('MAX(CAST(SUBSTR(no_member, ?) AS INTEGER))', $generator);
    }

    public function testCreateFormDoesNotGenerateOrReserveMemberNumber(): void
    {
        $controller = file_get_contents(dirname(__DIR__, 4) . '/Modules/BankSampah/Http/Controllers/BackEnd/MemberController.php');
        $formStart = strpos($controller, 'public function form(');
        $insertStart = strpos($controller, 'public function insert()', $formStart);
        $formMethod = substr($controller, $formStart, $insertStart - $formStart);

        self::assertStringNotContainsString('generateNoMember(', $formMethod);

        $view = file_get_contents(dirname(__DIR__, 4) . '/Modules/BankSampah/Views/backend/member/form.blade.php');
        self::assertStringNotContainsString('name="no_member"', $view);
        self::assertStringContainsString('Nomor dibuat server saat nasabah disimpan', $view);
    }

    public function testInsertGeneratesNumberInsideCreateTransaction(): void
    {
        $controller = file_get_contents(dirname(__DIR__, 4) . '/Modules/BankSampah/Http/Controllers/BackEnd/MemberController.php');
        $insertStart = strpos($controller, 'public function insert()');
        $updateStart = strpos($controller, 'public function update(', $insertStart);
        $insertMethod = substr($controller, $insertStart, $updateStart - $insertStart);

        self::assertStringContainsString('DB::transaction(', $insertMethod);
        self::assertStringContainsString('MemberModel::generateNoMember(', $insertMethod);
        self::assertStringNotContainsString("request('no_member')", $insertMethod);
    }
}
