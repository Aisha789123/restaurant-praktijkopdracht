<?php

use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Het menu is openbaar: iedereen mag het zien, ook zonder inloggen
Route::get('/', [MenuController::class, 'index'])->name('menu');

Route::get('/dashboard', function () {
    // Kijk naar de rol en stuur door naar het juiste scherm
    return match (auth()->user()->role) {
        'eigenaar' => redirect()->route('eigenaar.dashboard'),
        'keuken' => redirect()->route('keuken.dashboard'),
        'bezorger' => redirect()->route('bezorger.dashboard'),
        // Een klant (of een andere rol) gaat naar het menu
        default => redirect()->route('menu'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

// Alleen de eigenaar mag op deze pagina komen
Route::get('/eigenaar', function () {
    return view('eigenaar.dashboard');
})->middleware(['auth', 'role:eigenaar'])->name('eigenaar.dashboard');

// Alleen de keuken mag op deze pagina komen
Route::get('/keuken', function () {
    return view('keuken.dashboard');
})->middleware(['auth', 'role:keuken'])->name('keuken.dashboard');

// Alleen de bezorger mag op deze pagina komen
Route::get('/bezorger', function () {
    return view('bezorger.dashboard');
})->middleware(['auth', 'role:bezorger'])->name('bezorger.dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';