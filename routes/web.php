<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Where officers land after logging in (Role::homePath()).
// TODO (Aya): build the officer dashboard screen (resources/views/officer/dashboard.blade.php).
Route::view('/officer', 'officer.dashboard')
    ->middleware(['auth', 'verified', 'officer'])
    ->name('officer.dashboard');
