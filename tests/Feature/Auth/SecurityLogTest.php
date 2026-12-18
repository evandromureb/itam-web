<?php

use App\Models\SystemSetting;
use App\Models\User;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Psr\Log\LoggerInterface;

test('failed sign ins are recorded without the password', function (): void {
    config(['dashboard.otp.enabled' => false]);
    $securityLog = $this->spy(SecurityLog::class);
    $user = User::factory()->create();

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login');

    $securityLog->shouldHaveReceived('warning')->with(
        'auth.login.failed',
        Mockery::on(fn (array $context): bool => $context['email'] === $user->email
            && ! in_array('wrong-password', $context, true)),
    );
});

test('lockouts are recorded', function (): void {
    $securityLog = $this->spy(SecurityLog::class);
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password');

    foreach (range(1, SystemSetting::current()->auth_max_attempts + 1) as $attempt) {
        $component->call('login');
    }

    $securityLog->shouldHaveReceived('warning')->with('auth.rate_limit.lockout', Mockery::on(fn (array $context): bool => $context['operation'] === 'login'));
    $securityLog->shouldHaveReceived('warning')->with('auth.rate_limit.blocked', Mockery::on(fn (array $context): bool => $context['operation'] === 'login'));
});

test('password changes are recorded', function (): void {
    $securityLog = $this->spy(SecurityLog::class);

    Livewire::actingAs(User::factory()->create())
        ->test('pages::auth.change-password')
        ->set('current_password', 'password')
        ->set('password', strongPassword())
        ->set('password_confirmation', strongPassword())
        ->call('updatePassword')
        ->assertHasNoErrors();

    $securityLog->shouldHaveReceived('info')->with('auth.password.changed');
});

test('sensitive values never reach the security log', function (): void {
    $channel = Mockery::mock(LoggerInterface::class);
    $channel->shouldReceive('log')->once()->withArgs(
        fn (string $level, string $event, array $context): bool => $level === 'warning'
            && $event === 'auth.test'
            && $context['email'] === 'user@example.com'
            && array_key_exists('ip', $context)
            && array_intersect(array_keys($context), ['password', 'password_confirmation', 'current_password', 'code', 'otp', 'token']) === [],
    );

    Log::shouldReceive('channel')->with(SecurityLog::CHANNEL)->andReturn($channel);

    resolve(SecurityLog::class)->warning('auth.test', [
        'email' => 'user@example.com',
        'password' => 'secret',
        'password_confirmation' => 'secret',
        'current_password' => 'secret',
        'code' => '123456',
        'otp' => '123456',
        'token' => 'reset-token',
    ]);
});
