<?php

namespace Tests\Feature\Modules\BankSampah;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Facade;
use Modules\BankSampah\Services\SecurityManager;
use Modules\BankSampah\Services\ShareLinkSession;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Illuminate\Contracts\Session\Session;

class ShareLinkSecurityTest extends TestCase
{
    private Repository $cache;

    private SecurityManager $security;

    protected function setUp(): void
    {
        parent::setUp();
        $app = new Container();
        $app->instance('log', new NullLogger());
        Container::setInstance($app);
        Facade::setFacadeApplication($app);

        $this->cache = new Repository(new ArrayStore());
        $this->security = new SecurityManager($this->cache);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Facade::setFacadeApplication(null);
        Container::setInstance(new Container());
        parent::tearDown();
    }

    public function testGetInspectionDoesNotConsumeTokenAndPostConsumptionIsOneTime(): void
    {
        $token = $this->security->createExpiringToken(17, 60, 1);

        self::assertSame(['member_id' => 17, 'config_id' => 1], $this->security->inspectExpiringToken($token, 1));
        self::assertSame(['member_id' => 17, 'config_id' => 1], $this->security->inspectExpiringToken($token, 1));
        self::assertSame(17, $this->security->validateExpiringToken($token, 1));
        self::assertNull($this->security->validateExpiringToken($token, 1));
    }

    public function testTokenIsTenantScopedWithoutBurningItForOtherTenants(): void
    {
        $token = $this->security->createExpiringToken(17, 60, 1);
        $otherTenantToken = $this->security->createExpiringToken(17, 60, 2);

        self::assertNull($this->security->inspectExpiringToken($token, 2));
        self::assertNull($this->security->validateExpiringToken($token, 2));
        self::assertSame(['member_id' => 17, 'config_id' => 1], $this->security->inspectExpiringToken($token, 1));
        self::assertSame(['member_id' => 17, 'config_id' => 2], $this->security->inspectExpiringToken($otherTenantToken, 2));
        self::assertTrue($this->security->revokeExpiringToken(17, 2));
        self::assertNull($this->security->inspectExpiringToken($otherTenantToken, 2));
        self::assertSame(['member_id' => 17, 'config_id' => 1], $this->security->inspectExpiringToken($token, 1));
    }

    public function testNewTokenReplacesPreviousTokenForSameMember(): void
    {
        $oldToken = $this->security->createExpiringToken(17, 60, 1);
        $newToken = $this->security->createExpiringToken(17, 60, 1);

        self::assertNull($this->security->inspectExpiringToken($oldToken, 1));
        self::assertSame(['member_id' => 17, 'config_id' => 1], $this->security->inspectExpiringToken($newToken, 1));
    }

    public function testRevokingMemberLinkInvalidatesCurrentToken(): void
    {
        $token = $this->security->createExpiringToken(17, 60, 1);

        self::assertTrue($this->security->revokeExpiringToken(17, 1));
        self::assertNull($this->security->inspectExpiringToken($token, 1));
        self::assertNull($this->security->validateExpiringToken($token, 1));
        self::assertFalse($this->security->revokeExpiringToken(17, 1));
    }

    public function testExpiredTokenIsRejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00'));
        $token = $this->security->createExpiringToken(17, 1, 1);
        Carbon::setTestNow(Carbon::parse('2026-12-04 10:02:00'));

        self::assertNull($this->security->inspectExpiringToken($token, 1));
        self::assertNull($this->security->validateExpiringToken($token, 1));
    }

    public function testShareLinkSessionExpiresAfterIdleTimeout(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00'));
        $session = $this->makeSessionStore();
        $shareSession = new ShareLinkSession($session);
        $shareSession->start(17);

        Carbon::setTestNow(Carbon::parse('2026-12-04 10:29:00'));
        self::assertSame(17, $shareSession->memberId());

        Carbon::setTestNow(Carbon::parse('2026-12-04 10:58:00'));
        self::assertSame(17, $shareSession->memberId());

        Carbon::setTestNow(Carbon::parse('2026-12-04 11:29:00'));
        self::assertNull($shareSession->memberId());
        self::assertNull($session->get('bank_sampah_member_id'));
        self::assertNull($session->get('bank_sampah_member_expires_at'));
    }

    public function testGetRoutePreviewsAndPostRouteConsumesToken(): void
    {
        $root = dirname(__DIR__, 4);
        $routes = file_get_contents($root . '/Modules/BankSampah/Routes/web.php');
        $controller = file_get_contents($root . '/Modules/BankSampah/Http/Controllers/FrontEnd/WargaController.php');
        $adminController = file_get_contents($root . '/Modules/BankSampah/Http/Controllers/BackEnd/MemberAkunController.php');
        $view = file_get_contents($root . '/Modules/BankSampah/Views/frontend/warga/share-confirm.blade.php');
        $previewStart = strpos($controller, 'public function shareAccess');
        $exchangeStart = strpos($controller, 'public function exchangeShareToken');
        $preview = substr($controller, $previewStart, $exchangeStart - $previewStart);
        $exchangeEnd = strpos($controller, 'private function applyShareLinkRateLimit', $exchangeStart);
        $exchange = substr($controller, $exchangeStart, $exchangeEnd - $exchangeStart);

        self::assertStringContainsString("Route::get('share/{token}', 'WargaController@shareAccess')", $routes);
        self::assertStringContainsString("Route::post('share', 'WargaController@exchangeShareToken')", $routes);
        self::assertStringContainsString('inspectExpiringToken((string) $token', $preview);
        self::assertStringNotContainsString('validateExpiringToken(', $preview);
        self::assertStringNotContainsString('session()->put(', $preview);
        self::assertStringNotContainsString('logEvent(', $preview);
        self::assertStringContainsString('validateExpiringToken($token, $configId)', $exchange);
        self::assertStringContainsString('applyShareLinkRateLimit(', $exchange);
        self::assertStringContainsString('form_open(url(\'bank-sampah/warga/share\'))', $view);
        self::assertStringContainsString('name="token"', $view);
        self::assertStringContainsString('revokeExpiringToken(', $adminController);
        self::assertStringNotContainsString("'uuid'       =>", $adminController);
    }

    public function testShareLinkAttemptsAreRateLimited(): void
    {
        $key = 'share_link_test_ip';
        for ($attempt = 0; $attempt < 10; $attempt++) {
            self::assertFalse($this->security->checkRateLimit($key, 10, 15)['blocked']);
            $this->security->recordAttempt($key, 10, 15);
        }

        self::assertTrue($this->security->checkRateLimit($key, 10, 15)['blocked']);
    }

    private function makeSessionStore(): Session
    {
        $state = [];
        $session = $this->createStub(Session::class);
        $session->method('get')->willReturnCallback(static function ($key, $default = null) use (&$state) {
            return $state[$key] ?? $default;
        });
        $session->method('put')->willReturnCallback(static function ($key, $value = null) use (&$state): void {
            if (is_array($key)) {
                $state = array_merge($state, $key);
            } else {
                $state[$key] = $value;
            }
        });
        $session->method('forget')->willReturnCallback(static function ($keys) use (&$state): void {
            foreach ((array) $keys as $key) {
                unset($state[$key]);
            }
        });

        return $session;
    }
}
