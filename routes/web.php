<?php

use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::livewire('/login', 'pages::auth.login')->name('login');
    Route::livewire('/login/otp', 'pages::auth.otp')->name('login.otp');
    Route::livewire('/register', 'pages::auth.register')->middleware('full-name')->name('register');
    Route::livewire('/forgot-password', 'pages::auth.forgot-password')->name('password.request');
    Route::livewire('/reset-password/{token}', 'pages::auth.reset-password')->name('password.reset');
});

Route::middleware(['auth', 'auth.session', 'not.locked', 'track.activity'])->group(function (): void {
    Route::livewire('/logout', 'pages::auth.logout')->name('logout');

    Route::middleware(['email.confirmed', 'password.changed'])->group(function (): void {
        Route::livewire('/confirm-password', 'pages::auth.confirm-password')->name('password.confirm');

        Route::livewire('/', 'pages::dashboard')->name('dashboard');

        Route::livewire('/app1', 'pages::dashboard')->name('app1');
        Route::livewire('/app2', 'pages::dashboard')->name('app2');

        Route::livewire('/teste', 'pages::dashboard')->name('teste');

        Route::livewire('/change-password', 'pages::auth.change-password')
            ->name('password.change');

        Route::livewire('/preferences', 'pages::preferences')
            ->name('preferences');

        Route::livewire('/settings', 'settings::settings')
            ->middleware('password.confirm')
            ->name('settings');
    });
});
