<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::view('/', 'dashboard.index')->name('home');

Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');

Route::view('/dashboard', 'dashboard.index')->name('dashboard');
Route::view('/whatsapp-numbers', 'dashboard.whatsapp-numbers')->name('whatsapp-numbers');
Route::view('/send-status', 'dashboard.send-status')->name('send-status');
Route::view('/current-statuses', 'dashboard.current-statuses')->name('current-statuses');
Route::view('/scheduled-statuses', 'dashboard.scheduled-statuses')->name('scheduled-statuses');
Route::view('/content-library', 'dashboard.content-library')->name('content-library');
Route::view('/hadith-studio', 'dashboard.hadith-studio')->name('hadith-studio');
Route::view('/status-history', 'dashboard.status-history')->name('status-history');
Route::view('/test-case', 'dashboard.test-case')->name('test-case');
Route::view('/settings', 'dashboard.settings')->name('settings');
