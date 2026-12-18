<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class OneTimeCode
{
    public function length(): int
    {
        return (int) config('dashboard.otp.length', 6);
    }

    public function expiresInMinutes(): int
    {
        return (int) config('dashboard.otp.expires_in', 10);
    }

    public function maxAttempts(): int
    {
        return (int) config('dashboard.otp.max_attempts', 5);
    }

    public function issue(User $user, string $purpose): string
    {
        $length = $this->length();
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        Cache::put($this->cacheKey($user, $purpose), Hash::make($code), now()->addMinutes($this->expiresInMinutes()));

        return $code;
    }

    public function verify(User $user, string $purpose, string $code): bool
    {
        $hash = Cache::get($this->cacheKey($user, $purpose));

        if (! is_string($hash) || ! Hash::check($code, $hash)) {
            return false;
        }

        $this->forget($user, $purpose);

        return true;
    }

    public function forget(User $user, string $purpose): void
    {
        Cache::forget($this->cacheKey($user, $purpose));
    }

    private function cacheKey(User $user, string $purpose): string
    {
        return 'otp:'.$purpose.':'.$user->getKey();
    }
}
