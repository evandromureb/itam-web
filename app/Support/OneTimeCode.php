<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Issues and verifies short numeric one-time codes.
 *
 * Codes are generated with a CSPRNG, stored only as an HMAC bound to the user and purpose,
 * expire after a short time, are single use, and are invalidated when a new code is issued
 * or when too many wrong guesses are made against them.
 */
class OneTimeCode
{
    private const int LOCK_SECONDS = 5;

    public function __construct(private readonly SecurityLog $securityLog) {}

    public function length(): int
    {
        return (int) config('dashboard.otp.length', 6);
    }

    public function expiresInMinutes(): int
    {
        return (int) config('dashboard.otp.expires_in', 5);
    }

    public function maxAttempts(): int
    {
        return (int) config('dashboard.otp.max_attempts', 5);
    }

    public function issue(User $user, string $purpose): string
    {
        $length = $this->length();
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes($this->expiresInMinutes());

        Cache::forget($this->attemptsKey($user, $purpose));
        Cache::put($this->cacheKey($user, $purpose), $this->hash($user, $purpose, $code), $expiresAt);

        return $code;
    }

    public function verify(User $user, string $purpose, string $code): bool
    {
        $lock = Cache::lock($this->cacheKey($user, $purpose).':lock', self::LOCK_SECONDS);

        if (! $lock->get()) {
            return false;
        }

        try {
            $hash = Cache::get($this->cacheKey($user, $purpose));

            if (! is_string($hash)) {
                return false;
            }

            if (! hash_equals($hash, $this->hash($user, $purpose, $code))) {
                $this->registerFailedAttempt($user, $purpose);

                return false;
            }

            $this->forget($user, $purpose);

            return true;
        } finally {
            $lock->release();
        }
    }

    public function hasPendingCode(User $user, string $purpose): bool
    {
        return Cache::has($this->cacheKey($user, $purpose));
    }

    public function forget(User $user, string $purpose): void
    {
        Cache::forget($this->cacheKey($user, $purpose));
        Cache::forget($this->attemptsKey($user, $purpose));
    }

    private function registerFailedAttempt(User $user, string $purpose): void
    {
        $attemptsKey = $this->attemptsKey($user, $purpose);

        Cache::add($attemptsKey, 0, now()->addMinutes($this->expiresInMinutes()));

        if ((int) Cache::increment($attemptsKey) < $this->maxAttempts()) {
            return;
        }

        $this->forget($user, $purpose);

        $this->securityLog->warning('auth.otp.invalidated', [
            'user_id' => $user->getKey(),
            'purpose' => $purpose,
        ]);
    }

    private function hash(User $user, string $purpose, string $code): string
    {
        return hash_hmac('sha256', $purpose.'|'.$user->getKey().'|'.$code, (string) config('app.key'));
    }

    private function cacheKey(User $user, string $purpose): string
    {
        return 'otp:'.$purpose.':'.$user->getKey();
    }

    private function attemptsKey(User $user, string $purpose): string
    {
        return $this->cacheKey($user, $purpose).':attempts';
    }
}
