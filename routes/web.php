<?php

use App\Http\Controllers\AuthController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('login');
Route::post('/session', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('session.login');
Route::post('/demo', function () {
    abort_unless(config('salus.demo'), 404);
    auth()->login(User::where('email', 'patient@example.invalid')->firstOrFail());
    request()->session()->regenerate();

    return redirect('/');
})->middleware('throttle:15,1')->name('demo');
