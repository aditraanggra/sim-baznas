<?php

use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('profil/foto', [ProfileController::class, 'unggahFoto'])->name('profile.foto.store');
    Route::delete('profil/foto', [ProfileController::class, 'hapusFoto'])->name('profile.foto.destroy');

    Route::get('settings', fn () => redirect()->route('password.edit'));
    Route::get('settings/profile', fn () => redirect()->route('profile.edit'));
    Route::patch('settings/profile', [ProfileController::class, 'update']);

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->name('password.update');

    Route::get('settings/two-factor', [TwoFactorController::class, 'tampilSetup'])->name('two-factor.setup');
    Route::post('settings/two-factor', [TwoFactorController::class, 'aktifkan'])->name('two-factor.aktifkan');
    Route::delete('settings/two-factor', [TwoFactorController::class, 'nonaktifkan'])->name('two-factor.nonaktifkan');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/appearance');
    })->name('appearance');
});
