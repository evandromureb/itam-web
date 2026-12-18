<?php

declare(strict_types=1);

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('maintains a single system settings record and prevents deletion', function (): void {
    $first = SystemSetting::current();
    $second = SystemSetting::current();

    expect($first->id)->toBe(SystemSetting::SINGLETON_ID)
        ->and($second->id)->toBe(SystemSetting::SINGLETON_ID)
        ->and(SystemSetting::query()->count())->toBe(1);

    expect(fn (): ?bool => $first->delete())->toThrow(LogicException::class);
});

it('restores settings from a serializing cache store without allowing object unserialization', function (): void {
    config([
        'cache.default' => 'file',
        'cache.serializable_classes' => false,
    ]);

    SystemSetting::flushCache();
    SystemSetting::current();

    $cached = SystemSetting::current();

    expect($cached)->toBeInstanceOf(SystemSetting::class)
        ->and($cached->exists)->toBeTrue()
        ->and($cached->otp_enabled)->toBeTrue()
        ->and($cached->records_per_page_options)->toBe([10, 15, 25, 50, 100]);

    $cached->update(['app_name' => 'Atualizado']);

    expect(SystemSetting::current()->app_name)->toBe('Atualizado');

    SystemSetting::flushCache();
});

it('requires authentication and password confirmation to access settings', function (): void {
    $this->get(route('settings'))
        ->assertRedirect(route('login'));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings'))
        ->assertRedirect(route('password.confirm'));

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('settings'))
        ->assertOk()
        ->assertSee('Configurações Gerais');
});

it('switches tabs in the main settings component', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('settings::settings')
        ->assertSet('tab', 'general')
        ->call('selectTab', 'security')
        ->assertSet('tab', 'security')
        ->call('selectTab', 'invalid-tab')
        ->assertSet('tab', 'security');
});

it('updates general settings', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('settings::general')
        ->set('app_name', 'ITAM Corp')
        ->set('timezone', 'UTC')
        ->set('locale', 'en')
        ->set('date_format', 'Y-m-d')
        ->set('time_format', 'H:i:s')
        ->set('currency', 'usd')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('toast-show');

    $settings = SystemSetting::current();

    expect($settings->app_name)->toBe('ITAM Corp')
        ->and($settings->timezone)->toBe('UTC')
        ->and($settings->locale)->toBe('en')
        ->and($settings->currency)->toBe('USD')
        ->and($settings->updated_by)->toBe($user->id);
});

it('updates appearance settings and uploads branding files', function (): void {
    Storage::fake('settings');

    $user = User::factory()->create();
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"></svg>';
    $logo = UploadedFile::fake()->createWithContent('logo.svg', $svg);
    $logoDark = UploadedFile::fake()->createWithContent('logo-dark.svg', $svg);
    $favicon = UploadedFile::fake()->createWithContent('favicon.svg', $svg);

    Livewire::actingAs($user)
        ->test('settings::appearance')
        ->set('logo', $logo)
        ->set('logo_dark', $logoDark)
        ->set('favicon', $favicon)
        ->set('default_theme', 'dark')
        ->set('layout_boxed', true)
        ->set('content_centralizer', true)
        ->set('pwa_mode', false)
        ->set('sidebar_collapsed_default', true)
        ->set('dashboard_refresh_seconds', 60)
        ->set('dashboard_default_period_days', 90)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('toast-show');

    $settings = SystemSetting::current();

    expect($settings->default_theme)->toBe('dark')
        ->and($settings->layout_boxed)->toBeTrue()
        ->and($settings->content_centralizer)->toBeTrue()
        ->and($settings->pwa_mode)->toBeFalse()
        ->and($settings->sidebar_collapsed_default)->toBeTrue()
        ->and($settings->dashboard_refresh_seconds)->toBe(60)
        ->and($settings->dashboard_default_period_days)->toBe(90)
        ->and($settings->logo_path)->not->toBeNull()
        ->and($settings->logo_dark_path)->not->toBeNull()
        ->and($settings->favicon_path)->not->toBeNull();

    Storage::disk('settings')->assertExists($settings->logo_path);
    Storage::disk('settings')->assertExists($settings->logo_dark_path);
    Storage::disk('settings')->assertExists($settings->favicon_path);
});

it('updates records, session, security, legal and system settings', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('settings::records')
        ->set('records_per_page', 25)
        ->set('records_per_page_options', '10, 25, 50')
        ->set('max_export_records', 5000)
        ->set('audit_log_retention_days', 180)
        ->set('soft_delete_retention_days', 30)
        ->call('save')
        ->assertHasNoErrors();

    Livewire::actingAs($user)
        ->test('settings::session')
        ->set('session_lifetime_minutes', 60)
        ->set('password_confirm_timeout_minutes', 90)
        ->set('idle_warning_seconds', 45)
        ->set('external_request_timeout_seconds', 20)
        ->call('save')
        ->assertHasNoErrors();

    Livewire::actingAs($user)
        ->test('settings::security')
        ->set('allow_registration', false)
        ->set('require_email_verification', true)
        ->set('otp_enabled', false)
        ->set('otp_length', 8)
        ->set('otp_expires_minutes', 10)
        ->set('otp_max_attempts', 3)
        ->set('auth_max_attempts', 4)
        ->set('auth_lockout_seconds', 120)
        ->set('auth_progressive_lockout', false)
        ->set('password_min_length', 12)
        ->set('password_require_symbols', false)
        ->set('password_check_uncompromised', false)
        ->call('save')
        ->assertHasNoErrors();

    Livewire::actingAs($user)
        ->test('settings::legal')
        ->set('terms_of_use', 'Termos atualizados')
        ->set('privacy_policy', 'Política atualizada')
        ->set('require_terms_acceptance', true)
        ->call('save')
        ->assertHasNoErrors();

    Livewire::actingAs($user)
        ->test('settings::system')
        ->set('maintenance_mode', true)
        ->set('maintenance_message', 'Em manutenção programada.')
        ->set('notifications_enabled', false)
        ->call('save')
        ->assertHasNoErrors();

    $settings = SystemSetting::current();

    expect($settings->records_per_page)->toBe(25)
        ->and($settings->records_per_page_options)->toBe([10, 25, 50])
        ->and($settings->max_export_records)->toBe(5000)
        ->and($settings->session_lifetime_minutes)->toBe(60)
        ->and($settings->otp_enabled)->toBeFalse()
        ->and($settings->otp_length)->toBe(8)
        ->and($settings->password_min_length)->toBe(12)
        ->and($settings->terms_of_use)->toBe('Termos atualizados')
        ->and($settings->terms_of_use_updated_at)->not->toBeNull()
        ->and($settings->privacy_policy)->toBe('Política atualizada')
        ->and($settings->privacy_policy_updated_at)->not->toBeNull()
        ->and($settings->require_terms_acceptance)->toBeTrue()
        ->and($settings->maintenance_mode)->toBeTrue()
        ->and($settings->maintenance_message)->toBe('Em manutenção programada.')
        ->and($settings->notifications_enabled)->toBeFalse();
});

it('hides and blocks public registration when it is disabled', function (): void {
    SystemSetting::current()->update(['allow_registration' => false]);

    $this->get(route('login'))->assertOk()->assertDontSee(route('register'));
    $this->get(route('register'))->assertNotFound();
});

it('lets unconfirmed users in when email confirmation is not required', function (): void {
    SystemSetting::current()->update(['require_email_verification' => false]);

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('dashboard'))
        ->assertOk();
});

it('logs a new user in right after registration when email confirmation is not required', function (): void {
    SystemSetting::current()->update(['require_email_verification' => false]);

    Livewire::test('pages::auth.register')
        ->set('name', 'Maria da Silva')
        ->set('email', 'maria@example.com')
        ->set('email_confirmation', 'maria@example.com')
        ->set('password', 'S3nh@-Forte-2026')
        ->set('password_confirmation', 'S3nh@-Forte-2026')
        ->set('accept_terms', true)
        ->set('accept_privacy', true)
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

it('locks the login after the number of attempts set in the settings', function (): void {
    SystemSetting::current()->update(['auth_max_attempts' => 2]);
    $user = User::factory()->create();

    $component = Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password');

    $component->call('login')->call('login');

    $component->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email')
        ->assertNoRedirect();
});

it('shows the uploaded logo and the system name in the sidebar', function (): void {
    Storage::fake('settings');
    SystemSetting::current()->update(['logo_path' => 'branding/logo.svg']);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(Storage::disk('settings')->url('branding/logo.svg'))
        ->assertSee(config('app.name'));
});
