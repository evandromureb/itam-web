<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $echoName = fn (Request $request): array => $request->only('name', 'full_name');

    Route::match(['get', 'post'], '/_test/full-name', $echoName)->middleware(['web', 'full-name']);
    Route::post('/_test/custom-field', $echoName)->middleware(['web', 'full-name:full_name']);
});

test('it normalizes the whitespace of valid full names', function (): void {
    $this->postJson('/_test/full-name', ['name' => "  Maria \t da   Silva  "])
        ->assertOk()
        ->assertExactJson(['name' => 'Maria da Silva']);
});

test('it accepts compound names', function (string $name): void {
    $this->postJson('/_test/full-name', ['name' => $name])
        ->assertOk()
        ->assertExactJson(['name' => $name]);
})->with([
    'Ana Maria de Souza',
    "Jean-Luc O'Neil",
    'José dos Santos Júnior',
]);

test('it rejects names without a first and last name', function (mixed $name): void {
    $this->postJson('/_test/full-name', ['name' => $name])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
})->with([
    'single name' => ['Maria'],
    'only spaces' => ['    '],
    'empty' => [''],
    'missing' => [null],
    'particle as last name' => ['Maria de'],
    'digits' => ['Maria 123'],
    'not a string' => [['Maria', 'Silva']],
]);

test('it redirects back with errors for regular form submissions', function (): void {
    $this->from('/register')
        ->post('/_test/full-name', ['name' => 'Maria'])
        ->assertRedirect('/register')
        ->assertSessionHasErrors('name');
});

test('it does not interfere with safe requests', function (): void {
    $this->getJson('/_test/full-name?name=Maria')
        ->assertOk()
        ->assertExactJson(['name' => 'Maria']);
});

test('it can validate a custom field', function (): void {
    $this->postJson('/_test/custom-field', ['full_name' => '  Maria   Silva '])
        ->assertOk()
        ->assertExactJson(['full_name' => 'Maria Silva']);

    $this->postJson('/_test/custom-field', ['full_name' => 'Maria'])
        ->assertJsonValidationErrors('full_name');
});
