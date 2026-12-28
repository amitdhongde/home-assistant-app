<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboard')->name('dashboard');

Route::view('/login', 'auth.login')->name('login');
Route::view('/forgot-password', 'auth.forgot-password')->name('auth.password.request');
Route::view('/reset-password', 'auth.reset-password')->name('auth.password.reset');
