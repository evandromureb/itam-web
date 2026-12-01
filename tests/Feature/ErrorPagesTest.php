<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Route::middleware('web')->get('/_test/error/{code}', fn (int $code) => abort($code, 'SQLSTATE detalhe interno'));
});

test('renders the standard error page for each HTTP code', function (int $code, string $title, bool $offersRetry): void {
    $response = $this->get("/_test/error/{$code}")
        ->assertStatus($code)
        ->assertSee($title)
        ->assertSee('Go to home page')
        ->assertDontSee('SQLSTATE detalhe interno');

    $offersRetry ? $response->assertSee('Try again') : $response->assertDontSee('Try again');
})->with([
    '403' => [403, 'Forbidden', false],
    '404' => [404, 'Not Found', false],
    '419' => [419, 'Page Expired', true],
    '429' => [429, 'Too Many Requests', true],
    '500' => [500, 'Server Error', true],
    '503' => [503, 'Service Unavailable', true],
]);
