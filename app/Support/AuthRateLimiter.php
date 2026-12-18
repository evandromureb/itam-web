<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonInterval;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthRateLimiter
{
    /**
     * Each lockout of a progressive limit multiplies the next block window by this factor.
     */
    public const int PROGRESSIVE_MULTIPLIER = 2;

    /**
     * Upper bound for a progressive block window.
     */
    public const int MAX_DECAY_SECONDS = 3600;

    /**
     * How long previous lockouts are remembered to compute progressive windows.
     */
    public const int LOCKOUT_MEMORY_SECONDS = 86400;

    public function __construct(private readonly SecurityLog $securityLog) {}

    /**
     * Abort with a validation error on $field when any of the limits is exhausted.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(string $field, AuthLimit ...$limits): void
    {
        foreach ($limits as $limit) {
            if (! RateLimiter::tooManyAttempts($limit->key(), $limit->maxAttempts)) {
                continue;
            }

            $seconds = RateLimiter::availableIn($limit->key());

            event(new Lockout(request()));

            $this->securityLog->warning('auth.rate_limit.blocked', [
                'operation' => $limit->operation,
                'available_in' => $seconds,
            ]);

            throw ValidationException::withMessages([
                $field => $this->lockoutMessage($seconds, $limit->message),
            ]);
        }
    }

    public function hit(AuthLimit ...$limits): void
    {
        foreach ($limits as $limit) {
            $attempts = RateLimiter::hit($limit->key(), $this->decaySecondsFor($limit));

            if ($attempts !== $limit->maxAttempts || $limit->maxAttempts === 1) {
                continue;
            }

            if ($limit->progressive) {
                RateLimiter::hit($limit->lockoutsKey(), self::LOCKOUT_MEMORY_SECONDS);
            }

            $this->securityLog->warning('auth.rate_limit.lockout', [
                'operation' => $limit->operation,
                'available_in' => RateLimiter::availableIn($limit->key()),
            ]);
        }
    }

    public function clear(AuthLimit ...$limits): void
    {
        foreach ($limits as $limit) {
            RateLimiter::clear($limit->key());
            RateLimiter::clear($limit->lockoutsKey());
        }
    }

    /**
     * @param  string|null  $message  Untranslated message with a ":time" placeholder.
     */
    public function lockoutMessage(int $seconds, ?string $message = null): string
    {
        $remaining = CarbonInterval::seconds(max($seconds, 1))
            ->cascade()
            ->locale(app()->getLocale())
            ->forHumans(['parts' => 2, 'join' => true]);

        return __($message ?? 'Too many attempts. For your security, access was temporarily blocked. Try again in :time.', [
            'time' => $remaining,
        ]);
    }

    private function decaySecondsFor(AuthLimit $limit): int
    {
        if (! $limit->progressive) {
            return $limit->decaySeconds;
        }

        $previousLockouts = RateLimiter::attempts($limit->lockoutsKey());

        return min($limit->decaySeconds * (self::PROGRESSIVE_MULTIPLIER ** $previousLockouts), self::MAX_DECAY_SECONDS);
    }
}
