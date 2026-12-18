<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * A single rate limit applied to an authentication operation (e.g. "login per email and IP").
 */
final readonly class AuthLimit
{
    public function __construct(
        public string $operation,
        public string $identifier,
        public int $maxAttempts,
        public int $decaySeconds,
        public bool $progressive = false,
        public ?string $message = null,
    ) {}

    public function key(): string
    {
        return 'auth:'.$this->operation.':'.Str::transliterate(Str::lower($this->identifier));
    }

    public function lockoutsKey(): string
    {
        return $this->key().':lockouts';
    }
}
