<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

function something(): void {}

function strongPassword(): string
{
    return 'Kp9!vTz#2qLm';
}

function lockoutMessagePrefix(): string
{
    return Str::before(__('Too many attempts. For your security, access was temporarily blocked. Try again in :time.'), ':time');
}
