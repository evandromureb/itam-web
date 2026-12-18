<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    config()->set('app.debug', false);
});

it('renders each custom error page with the dedicated error layout', function (int $status, string $expectedHeading, string $expectedAction): void {
    Route::get("/_test/errors/{$status}", fn () => abort($status));

    $response = $this->get("/_test/errors/{$status}");

    $response
        ->assertStatus($status)
        ->assertSee('data-error-layout', false)
        ->assertSee("data-error-code=\"{$status}\"", false)
        ->assertDontSee('data-auth-layout', false)
        ->assertDontSee('data-flux-main', false)
        ->assertSee((string) $status)
        ->assertSee(__($expectedHeading))
        ->assertSee(__($expectedAction));
})->with([
    '400 Bad Request' => [400, 'Bad request', 'Go back'],
    '401 Unauthenticated' => [401, 'Authentication required', 'Log in'],
    '403 Forbidden' => [403, 'Access denied', 'Go back'],
    '404 Not Found' => [404, 'Page not found', 'Back to home'],
    '419 Page Expired' => [419, 'Session expired', 'Try again'],
    '422 Unprocessable Content' => [422, 'Invalid submitted data', 'Go back'],
    '429 Too Many Requests' => [429, 'Too many requests', 'Try again'],
    '500 Server Error' => [500, 'Internal server error', 'Try again'],
    '503 Service Unavailable' => [503, 'Service temporarily unavailable', 'Try again'],
]);

it('renders the custom 404 page for unknown routes', function (): void {
    $this->get('/rota-inexistente-para-teste-404')
        ->assertNotFound()
        ->assertSee('data-error-layout', false)
        ->assertSee('data-error-code="404"', false)
        ->assertSee(__('Page not found'));
});

it('does not expose sensitive exception details on server error pages', function (): void {
    Route::get('/_test/errors/sensitive-exception', function (): never {
        throw new RuntimeException('SQLSTATE[28000] secret_db_password_leak');
    });

    $this->get('/_test/errors/sensitive-exception')
        ->assertInternalServerError()
        ->assertSee('data-error-layout', false)
        ->assertSee(__('Internal server error'))
        ->assertDontSee('SQLSTATE[28000]')
        ->assertDontSee('secret_db_password_leak');
});

it('does not expose raw abort messages on forbidden pages', function (): void {
    Route::get('/_test/errors/sensitive-403', fn () => abort(403, 'Internal policy secret detail'));

    $this->get('/_test/errors/sensitive-403')
        ->assertForbidden()
        ->assertSee('data-error-layout', false)
        ->assertSee(__('Access denied'))
        ->assertDontSee('Internal policy secret detail');
});

it('renders the standardized error page for livewire requests', function (): void {
    Route::get('/_test/errors/livewire-403', fn () => abort(403));

    $this->withHeaders([
        'X-Livewire' => 'true',
        'Accept' => 'application/json',
    ])->get('/_test/errors/livewire-403')
        ->assertForbidden()
        ->assertSee('data-error-layout', false)
        ->assertSee('data-error-code="403"', false)
        ->assertSee(__('Access denied'));
});

it('keeps json error responses for api requests', function (): void {
    Route::get('/api/_test/not-found', fn () => abort(404));

    $this->getJson('/api/_test/not-found')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
