<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::dashboard')->name('dashboard');

Route::livewire('/app1', 'pages::dashboard')->name('app1');
Route::livewire('/app2', 'pages::dashboard')->name('app2');

Route::livewire('/teste', 'pages::dashboard')->name('teste');
