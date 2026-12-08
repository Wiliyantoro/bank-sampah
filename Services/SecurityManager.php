<?php

/*
 *
 * File ini bagian dari OpenSID - Modul Bank Sampah
 * Security Manager - Handles audit logging, rate limiting, and encryption
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2016 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 *
 */

namespace Modules\BankSampah\Services;

use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SecurityManager
{
    protected ?CacheRepository $cacheRepository = null;

    public function __construct(?CacheRepository $cacheRepository = null)
    {
        $this->cacheRepository = $cacheRepository;
    }

    protected function cacheRepository(): CacheRepository
    {
        return $this->cacheRepository ?? Cache::store();
    }

    /**
     * Laravel RateLimiter (BS-028: hit() atomic increment, bukan get+put)
     */
    protected ?RateLimiter $rateLimiter = null;

    /**
     * Maximum PIN attempts before lockout
     */
    protected int $maxPinAttempts = 5;

    /**
     * Lockout duration in minutes
     */
    protected int $lockoutMinutes = 15;

    /**
     * Maximum warga login attempts per IP
     */
    protected int $maxLoginAttempts = 10;

    /**
     * Maximum warga login attempts per no_member (anti brute-force via rotasi IP)
     */
    protected int $maxMemberLoginAttempts = 5;

    /**
     * Member login lockout duration in minutes
     */
    protected int $memberLockoutMinutes = 30;

    /**
     * Login lockout duration in minutes
     */
    protected int $loginLockoutMinutes = 30;

    // ==================== RATE LIMITING ====================

    /**
     * Laravel RateLimiter instance (cache store bawaan aplikasi).
     * BS-028: counter lewat increment() yang atomic pada driver
     * redis/memcached — tidak lagi get-then-put yang kalah race.
     */
    protected function rateLimiter(): RateLimiter
    {
        if ($this->rateLimiter === null) {
            $this->rateLimiter = new RateLimiter($this->cacheRepository());
        }

        return $this->rateLimiter;
    }

    /**
     * Check rate limit for a given key
     *
     * BS-028: dibangun di atas Laravel RateLimiter (timer + hits atomik).
     * Key lama `banksampah_rl_*` tidak dipakai lagi — RateLimiter menyimpan
     * `<key>:timer` dan `<key>:hits` di cache store.
     */
    public function checkRateLimit(string $key, int $maxAttempts, int $decayMinutes): array
    {
        $limiter = $this->rateLimiter();

        if ($limiter->tooManyAttempts($key, $maxAttempts)) {
            return [
                'remaining'   => 0,
                'blocked'     => true,
                'retry_after' => $limiter->availableIn($key),
            ];
        }

        return [
            'remaining'   => $limiter->remaining($key, $maxAttempts),
            'blocked'     => false,
            'retry_after' => 0,
        ];
    }

    /**
     * Record a rate limit attempt (atomic increment)
     */
    public function recordAttempt(string $key, int $maxAttempts, int $decayMinutes): void
    {
        $limiter = $this->rateLimiter();

        $limiter->hit($key, $decayMinutes * 60);

        if ($limiter->tooManyAttempts($key, $maxAttempts)) {
            Log::warning("BankSampah: Rate limit exceeded for key: {$key}");
        }
    }

    /**
     * Reset rate limit
     */
    public function resetRateLimit(string $key): void
    {
        $this->rateLimiter()->clear($key);
    }

    /**
     * Check PIN rate limit
     */
    public function checkPinRateLimit(int $memberId): array
    {
        return $this->checkRateLimit(
            'pin_' . $memberId,
            $this->maxPinAttempts,
            $this->lockoutMinutes
        );
    }

    /**
     * Record PIN attempt
     */
    public function recordPinAttempt(int $memberId): void
    {
        $this->recordAttempt(
            'pin_' . $memberId,
            $this->maxPinAttempts,
            $this->lockoutMinutes
        );
    }

    /**
     * Reset PIN rate limit
     */
    public function resetPinRateLimit(int $memberId): void
    {
        $this->resetRateLimit('pin_' . $memberId);
    }

    /**
     * Check warga login rate limit.
     * Dua bucket: per-IP DAN per no_member (global, tahan rotasi IP).
     * Bucket member lebih ketat (5 percobaan/30 menit) vs bucket IP (10/30 menit).
     */
    public function checkLoginRateLimit(string $ip, ?string $noMember = null): array
    {
        $result = $this->checkRateLimit(
            'login_' . $ip,
            $this->maxLoginAttempts,
            $this->loginLockoutMinutes
        );

        if ($result['blocked'] || $noMember === null) {
            return $result;
        }

        $memberResult = $this->checkRateLimit(
            'login_member_' . md5($noMember),
            $this->maxMemberLoginAttempts,
            $this->memberLockoutMinutes
        );

        if ($memberResult['blocked']) {
            return [
                'remaining'   => 0,
                'blocked'     => true,
                'retry_after' => $memberResult['retry_after'],
            ];
        }

        return $result;
    }

    /**
     * Record login attempt.
     * Mencatat ke bucket IP DAN bucket member (jika noMember diketahui).
     */
    public function recordLoginAttempt(string $ip, ?string $noMember = null): void
    {
        $this->recordAttempt(
            'login_' . $ip,
            $this->maxLoginAttempts,
            $this->loginLockoutMinutes
        );

        if ($noMember !== null) {
            $this->recordAttempt(
                'login_member_' . md5($noMember),
                $this->maxMemberLoginAttempts,
                $this->memberLockoutMinutes
            );
        }
    }

    // ==================== AUDIT LOGGING ====================

    /**
     * Log security event
     */
    public function logEvent(string $event, array $data = [], string $level = 'info'): void
    {
        $logData = [
            'timestamp' => now()->toIso8601String(),
            'event'     => $event,
            'ip'        => request()->ip(),
            'user_agent' => request()->userAgent(),
            'user_id'   => auth()->id(),
            'data'      => $data,
        ];

        // Simpan ke database
        try {
            DB::table('bank_sampah_audit_log')->insert([
                'config_id'  => identitas('id'), // BS-008: scope per desa (DB::table bypass Eloquent creating event)
                'event'      => $event,
                'user_id'    => auth()->id(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'data'       => json_encode($data),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Fallback ke Laravel log
            Log::error('BankSampah: Failed to write audit log', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }

        // Log ke logger default (BS-009): tidak lagi membaca channel dari
        // config — pengaturan modul kini ada di Pengaturan Aplikasi.
        Log::{$level}("[BankSampah] {$event}", $logData);
    }

    /**
     * Log login attempt
     */
    public function logLoginAttempt(string $noMember, bool $success, string $reason = ''): void
    {
        $this->logEvent('warga_login', [
            'no_member' => $noMember,
            'success'   => $success,
            'reason'    => $reason,
        ], $success ? 'info' : 'warning');
    }

    /**
     * Log PIN verification
     */
    public function logPinVerification(int $memberId, bool $success): void
    {
        $this->logEvent('pin_verification', [
            'member_id' => $memberId,
            'success'   => $success,
        ], $success ? 'info' : 'warning');
    }

    /**
     * Log transaction
     */
    public function logTransaction(string $type, int $memberId, float $amount): void
    {
        $this->logEvent('transaction', [
            'type'      => $type,
            'member_id' => $memberId,
            'amount'    => $amount,
        ]);
    }

    /**
     * Log UUID access
     */
    public function logUuidAccess(string $uuid, bool $success): void
    {
        $this->logEvent('uuid_access', [
            'uuid'    => substr($uuid, 0, 8) . '...', // Partial UUID for privacy
            'success' => $success,
        ], $success ? 'info' : 'warning');
    }

    // ==================== ENCRYPTION ====================

    /**
     * Encrypt sensitive data
     */
    public function encrypt(string $data): string
    {
        return Crypt::encryptString($data);
    }

    /**
     * Decrypt sensitive data
     */
    public function decrypt(string $encryptedData): string
    {
        return Crypt::decryptString($encryptedData);
    }

    /**
     * Hash PIN with bcrypt
     */
    public function hashPin(string $pin): string
    {
        return Hash::make($pin);
    }

    /**
     * Verify PIN
     */
    public function verifyPin(string $pin, string $hash): bool
    {
        return Hash::check($pin, $hash);
    }

    // ==================== TOKEN MANAGEMENT ====================

    /**
     * Generate secure UUID token
     */
    public function generateToken(): string
    {
        return Str::uuid()->toString();
    }

    /**
     * Generate secure random token
     */
    public function generateRandomToken(int $length = 64): string
    {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Create a one-time expiring token for a member in one desa.
     */
    public function createExpiringToken(int $memberId, int $expireMinutes = 60, ?int $configId = null): string
    {
        if ($memberId < 1 || $expireMinutes < 1) {
            throw new \InvalidArgumentException('Member ID and expiry must be positive.');
        }

        $configId ??= (int) identitas('id');
        if ($configId < 1) {
            throw new \InvalidArgumentException('A valid desa config ID is required.');
        }

        $token = $this->generateRandomToken(64);
        $tokenHash = hash('sha256', $token);
        $expiresAt = now()->addMinutes($expireMinutes);
        $memberKey = $this->memberTokenIndexKey($configId, $memberId);
        $previousHash = $this->cacheRepository()->get($memberKey);

        if (is_string($previousHash) && preg_match('/^[a-f0-9]{64}$/D', $previousHash) === 1) {
            $this->cacheRepository()->forget($this->tokenCacheKey($previousHash));
        }

        $tokenStored = $this->cacheRepository()->put($this->tokenCacheKey($tokenHash), [
            'member_id'  => $memberId,
            'config_id'  => $configId,
            'token_hash' => $tokenHash,
            'created_at' => now()->timestamp,
            'expires_at' => $expiresAt->timestamp,
        ], $expiresAt);

        if (! $tokenStored) {
            throw new \RuntimeException('Unable to store the share token.');
        }

        $indexStored = $this->cacheRepository()->put($memberKey, $tokenHash, $expiresAt);
        if (! $indexStored) {
            $this->cacheRepository()->forget($this->tokenCacheKey($tokenHash));
            throw new \RuntimeException('Unable to index the share token.');
        }

        return $token;
    }

    /**
     * Inspect a token without consuming it. Intended for the GET confirmation page only.
     *
     * @return array{member_id:int, config_id:int}|null
     */
    public function inspectExpiringToken(string $token, int $configId): ?array
    {
        if ($configId < 1 || preg_match('/^[a-f0-9]{64}$/D', $token) !== 1) {
            return null;
        }

        $tokenHash = hash('sha256', $token);
        $data = $this->cacheRepository()->get($this->tokenCacheKey($tokenHash));

        if (! is_array($data)
            || ! isset($data['member_id'], $data['config_id'], $data['token_hash'], $data['expires_at'])
            || (int) $data['config_id'] !== $configId
            || (int) $data['expires_at'] <= now()->timestamp
            || ! hash_equals($tokenHash, (string) $data['token_hash'])
        ) {
            return null;
        }

        $currentHash = $this->cacheRepository()->get(
            $this->memberTokenIndexKey((int) $data['config_id'], (int) $data['member_id'])
        );

        if (! is_string($currentHash) || ! hash_equals($tokenHash, $currentHash)) {
            return null;
        }

        return [
            'member_id' => (int) $data['member_id'],
            'config_id' => (int) $data['config_id'],
        ];
    }

    /**
     * Consume a one-time token after explicit POST confirmation.
     */
    public function validateExpiringToken(string $token, ?int $configId = null): ?int
    {
        $configId ??= (int) identitas('id');
        $data = $this->inspectExpiringToken($token, $configId);

        if ($data === null) {
            return null;
        }

        $tokenHash = hash('sha256', $token);
        $tokenKey = $this->tokenCacheKey($tokenHash);
        $currentData = $this->cacheRepository()->get($tokenKey);
        if (! is_array($currentData)
            || (int) ($currentData['config_id'] ?? 0) !== $configId
            || ! hash_equals($tokenHash, (string) ($this->cacheRepository()->get(
                $this->memberTokenIndexKey($configId, $data['member_id'])
            ) ?? ''))
        ) {
            return null;
        }

        $expiresIn = (int) $currentData['expires_at'] - now()->timestamp;
        if ($expiresIn < 1) {
            return null;
        }

        $consumed = $this->cacheRepository()->add(
            $this->consumedTokenCacheKey($tokenHash),
            true,
            now()->addSeconds($expiresIn)
        );

        if (! $consumed) {
            return null;
        }

        $currentHash = $this->cacheRepository()->get($this->memberTokenIndexKey($configId, $data['member_id']));
        $currentData = $this->cacheRepository()->get($tokenKey);
        if (! is_array($currentData)
            || (int) ($currentData['config_id'] ?? 0) !== $configId
            || ! is_string($currentHash)
            || ! hash_equals($tokenHash, $currentHash)
        ) {
            return null;
        }

        $this->cacheRepository()->forget($tokenKey);

        return $data['member_id'];
    }

    /**
     * Revoke the currently active share token for a member in the given desa.
     */
    public function revokeExpiringToken(int $memberId, int $configId): bool
    {
        if ($memberId < 1 || $configId < 1) {
            return false;
        }

        $memberKey = $this->memberTokenIndexKey($configId, $memberId);
        $tokenHash = $this->cacheRepository()->pull($memberKey);

        if (! is_string($tokenHash) || preg_match('/^[a-f0-9]{64}$/D', $tokenHash) !== 1) {
            return false;
        }

        $this->cacheRepository()->forget($this->tokenCacheKey($tokenHash));

        return true;
    }

    private function tokenCacheKey(string $tokenHash): string
    {
        return 'banksampah_token_v2_' . $tokenHash;
    }

    private function consumedTokenCacheKey(string $tokenHash): string
    {
        return 'banksampah_token_consumed_v2_' . $tokenHash;
    }

    private function memberTokenIndexKey(int $configId, int $memberId): string
    {
        return 'banksampah_member_token_v2_' . $configId . '_' . $memberId;
    }

    // ==================== INPUT VALIDATION ====================

    /**
     * Sanitize string input
     */
    public function sanitize(string $input): string
    {
        $input = strip_tags($input);
        // Raw strip_tags only — safe with PDO binding; let view layer encode
        $input = trim($input);
        $input = str_replace(chr(0), '', $input);

        return $input;
    }

    /**
     * Validate PIN format (4-6 digits)
     */
    public function validatePinFormat(string $pin): bool
    {
        return preg_match('/^\d{4,6}$/', $pin) === 1;
    }

    /**
     * Check if PIN is a commonly used / weak PIN
     * Blacklist common patterns that are easily guessed.
     */
    public function isCommonPin(string $pin): bool
    {
        $commonPins = [
            // All same digits
            '0000', '1111', '2222', '3333', '4444',
            '5555', '6666', '7777', '8888', '9999',
            // Sequential
            '1234', '4321', '0123', '12345', '123456',
            '6543', '54321', '654321',
            // Keyboard patterns
            '1122', '1212', '1010', '2020',
            // Year patterns
            '2000', '2001', '2002', '2003', '2004', '2005',
            '2010', '2015', '2020', '2021', '2022', '2023', '2024', '2025', '2026',
            // Common words as numbers
            '1001', '1002', '1003', '2000', '3000',
            // Dates
            '0101', '0202', '0303', '0404', '0505',
            '0606', '0707', '0808', '0909', '1010',
            '1111', '1212', '3112', '1231',
        ];

        return in_array($pin, $commonPins, true);
    }

    /**
     * Validate UUID format
     */
    public function validateUuid(string $uuid): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid) === 1;
    }

    /**
     * Mask phone number for display
     */
    public function maskPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        $length = strlen($phone);

        if ($length <= 6) {
            return str_repeat('*', $length);
        }

        return substr($phone, 0, 3) . str_repeat('*', $length - 6) . substr($phone, -3);
    }

    /**
     * Detect suspicious input.
     *
     * CATATAN (BS-012): JANGAN memakai method ini untuk memblokir input normal —
     * regex ini positif palsu (false positive) tinggi (kata umum OR/AND/SELECT,
     * apostrophe, dash). Lapisan proteksi yang benar: validasi Laravel,
     * parameter binding, dan Blade escaping. Gunakan hanya untuk log/forensik.
     */
    public function detectSuspiciousInput(string $input): bool
    {
        // SQL injection patterns
        $sqlPatterns = [
            '/(\b(SELECT|INSERT|UPDATE|DELETE|DROP|CREATE|ALTER|EXEC|EXECUTE)\b)/i',
            '/(\b(UNION|OR|AND)\b.*\b(SELECT|INSERT|UPDATE|DELETE)\b)/i',
            '/(\'|\"|;|--|\/\*|\*\/)/',
            '/(\b(BENCHMARK|SLEEP|LOAD_FILE|INTO\s+(OUTFILE|DUMPFILE))\b)/i',
        ];

        // XSS patterns
        $xssPatterns = [
            '/<script\b[^>]*>(.*?)<\/script>/is',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe\b/i',
            '/<object\b/i',
            '/<embed\b/i',
        ];

        foreach (array_merge($sqlPatterns, $xssPatterns) as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }

        return false;
    }
}
