<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Log\LogLevel;

class SecurityLog
{
    public const string CHANNEL = 'security';

    /**
     * Context keys that must never reach the logs.
     */
    private const array SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'code',
        'otp',
        'token',
        'remember_token',
    ];

    /**
     * @param  array<string, mixed>  $context
     */
    public function info(string $event, array $context = []): void
    {
        $this->write(LogLevel::INFO, $event, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function warning(string $event, array $context = []): void
    {
        $this->write(LogLevel::WARNING, $event, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function write(string $level, string $event, array $context): void
    {
        Log::channel(self::CHANNEL)->log($level, $event, [
            'user_id' => Auth::id(),
            ...Arr::except($context, self::SENSITIVE_KEYS),
            'ip' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 255),
        ]);
    }
}
