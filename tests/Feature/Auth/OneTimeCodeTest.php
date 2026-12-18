<?php

use App\Models\User;
use App\Support\OneTimeCode;
use Illuminate\Support\Facades\Cache;

test('codes are numeric with the configured length', function (): void {
    config(['dashboard.otp.length' => 8]);

    $code = resolve(OneTimeCode::class)->issue(User::factory()->create(), 'login');

    expect($code)->toMatch('/^\d{8}$/');
});

test('codes are never stored in plain text', function (): void {
    Cache::spy();

    $code = resolve(OneTimeCode::class)->issue(User::factory()->create(), 'login');

    Cache::shouldHaveReceived('put')->withArgs(
        fn (string $key, mixed $value): bool => is_string($value) && ! str_contains($value, $code),
    );
});

test('a code can only be used once', function (): void {
    $user = User::factory()->create();
    $oneTimeCode = resolve(OneTimeCode::class);
    $code = $oneTimeCode->issue($user, 'login');

    expect($oneTimeCode->verify($user, 'login', $code))->toBeTrue()
        ->and($oneTimeCode->verify($user, 'login', $code))->toBeFalse();
});

test('a code expires after the configured time', function (): void {
    $user = User::factory()->create();
    $oneTimeCode = resolve(OneTimeCode::class);
    $code = $oneTimeCode->issue($user, 'login');

    expect($oneTimeCode->expiresInMinutes())->toBe(5);

    $this->travel(5)->minutes();
    $this->travel(1)->second();

    expect($oneTimeCode->verify($user, 'login', $code))->toBeFalse();
});

test('issuing a new code invalidates the previous one', function (): void {
    $user = User::factory()->create();
    $oneTimeCode = resolve(OneTimeCode::class);
    $firstCode = $oneTimeCode->issue($user, 'login');
    $secondCode = $oneTimeCode->issue($user, 'login');

    if ($firstCode === $secondCode) {
        $this->markTestSkipped('Both random codes collided.');
    }

    expect($oneTimeCode->verify($user, 'login', $firstCode))->toBeFalse()
        ->and($oneTimeCode->verify($user, 'login', $secondCode))->toBeTrue();
});

test('a code is invalidated after too many wrong guesses', function (): void {
    $user = User::factory()->create();
    $oneTimeCode = resolve(OneTimeCode::class);
    $code = $oneTimeCode->issue($user, 'login');
    $wrongCode = str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);

    foreach (range(1, $oneTimeCode->maxAttempts()) as $attempt) {
        $oneTimeCode->verify($user, 'login', $wrongCode);
    }

    expect($oneTimeCode->verify($user, 'login', $code))->toBeFalse()
        ->and($oneTimeCode->hasPendingCode($user, 'login'))->toBeFalse();
});

test('a code only works for its user and purpose', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $oneTimeCode = resolve(OneTimeCode::class);
    $code = $oneTimeCode->issue($user, 'login');

    expect($oneTimeCode->verify($user, 'email-verification', $code))->toBeFalse()
        ->and($oneTimeCode->verify($otherUser, 'login', $code))->toBeFalse()
        ->and($oneTimeCode->verify($user, 'login', $code))->toBeTrue();
});
