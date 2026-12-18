<?php

use App\Models\User;

test('guests are redirected to the login page', function (): void {
    $this->get('/')->assertRedirect(route('login'));
});

test('authenticated users can access the dashboard', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk();
});
