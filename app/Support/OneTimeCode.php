<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class OneTimeCode
{
    public function __construct(private readonly SecurityLog $securityLog) {}

    public function length(): int
    {
        return SystemSetting::currentOrNull()->otp_length ?? (int) config('dashboard.otp.length', 6);
    }

    public function expiresInMinutes(): int
    {
        return SystemSetting::currentOrNull()->otp_expires_minutes ?? (int) config('dashboard.otp.expires_in', 5);
    }

    public function maxAttempts(): int
    {
        return SystemSetting::currentOrNull()->otp_max_attempts ?? (int) config('dashboard.otp.max_attempts', 5);
    }

    public function issue(User $user, string $purpose): string
    {
        $length = $this->length();
        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        $user->forceFill([
            'otp_code' => $this->hash($user, $purpose, $code),
            'otp_created_at' => now(),
            'otp_attempts' => 0,
        ])->save();

        return $code;
    }

    public function verify(User $user, string $purpose, string $code): bool
    {
        $consumed = $this->pendingCodeQuery($user)
            ->where('otp_code', $this->hash($user, $purpose, $code))
            ->update($this->clearedColumns());

        if ($consumed === 1) {
            return true;
        }

        if ($this->hasPendingCode($user, $purpose)) {
            $this->registerFailedAttempt($user, $purpose);
        }

        return false;
    }

    public function hasPendingCode(User $user, string $purpose): bool
    {
        return $this->pendingCodeQuery($user)->exists();
    }

    public function forget(User $user, string $purpose): void
    {
        User::query()->whereKey($user->getKey())->update($this->clearedColumns());
    }

    public function hash(User $user, string $purpose, string $code): string
    {
        return hash_hmac('sha256', $purpose.'|'.$user->getKey().'|'.$code, (string) config('app.key'));
    }

    private function registerFailedAttempt(User $user, string $purpose): void
    {
        $this->pendingCodeQuery($user)->increment('otp_attempts');

        $attempts = (int) User::query()->whereKey($user->getKey())->value('otp_attempts');

        if ($attempts < $this->maxAttempts()) {
            return;
        }

        $this->forget($user, $purpose);

        $this->securityLog->warning('auth.otp.invalidated', [
            'user_id' => $user->getKey(),
            'purpose' => $purpose,
        ]);
    }

    /**
     * @return Builder<User>
     */
    private function pendingCodeQuery(User $user): Builder
    {
        return User::query()
            ->whereKey($user->getKey())
            ->whereNotNull('otp_code')
            ->where('otp_created_at', '>', now()->subMinutes($this->expiresInMinutes()));
    }

    /**
     * @return array{otp_code: null, otp_created_at: null, otp_attempts: int}
     */
    private function clearedColumns(): array
    {
        return [
            'otp_code' => null,
            'otp_created_at' => null,
            'otp_attempts' => 0,
        ];
    }
}
