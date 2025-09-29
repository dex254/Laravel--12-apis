<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GoogleApiController;

// Route::get('/', function () {
//     return view('welcome');
// });
Route::get('/', function () {
    return view('API.login');
});


//ggoigle


// Redirect user to Google
Route::get('/auth/google', [GoogleApiController::class, 'redirectToGoogle'])->name('google.login');

// Handle Google callback
Route::get('/auth/google/callback', [GoogleApiController::class, 'handleGoogleCallback']);
// Route::get('/home', [ApiController::class, 'apiDashboard'])->name('API.Dashboard');
Route::get('/Sign_up', [ApiController::class, 'signup'])->name('API.Register');
Route::post('/mpesa/callback', [MpesaController::class, 'stkCallback'])->name('mpesa.callback');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
