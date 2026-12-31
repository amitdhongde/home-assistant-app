<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::view('/login', 'auth.login')->name('login');
Route::post('/login', function () {
    return view('dashboard');
})->name('login.action');
Route::view('/forgot-password', 'auth.forgot-password')->name('auth.password.request');
Route::post('/forgot-password', function () {
    // Handle forgot password action
    return view('auth.reset-password');
})->name('auth.password.request.action');
Route::view('/reset-password', 'auth.reset-password')->name('auth.password.reset');
Route::post('/reset-password', function () {
    // Handle reset password action
    return view('auth.login');
})->name('auth.password.reset.action');
Route::view('/dashboard', 'dashboard')->name('dashboard');