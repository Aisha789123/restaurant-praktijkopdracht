<?php

use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\Eigenaar\DishController;
use App\Http\Controllers\Eigenaar\OpeningHoursController;
use App\Http\Controllers\Eigenaar\OrderManagementController;
use App\Http\Controllers\Eigenaar\RecipeController;
use App\Http\Controllers\Eigenaar\RosterController;
use App\Http\Controllers\Eigenaar\StaffController;
use App\Http\Controllers\Eigenaar\StockController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MyRosterController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Het menu is openbaar: iedereen mag het zien, ook zonder inloggen
Route::get('/', [MenuController::class, 'index'])->name('menu');

// Winkelmand: voor gasten en klanten, niet voor eigenaar, keuken of bezorger
Route::middleware('klant-of-gast')->prefix('winkelmand')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/', [CartController::class, 'add'])->name('add');
    // {dishId} is een gewoon getal, zodat weghalen ook werkt als het gerecht niet meer bestaat
    Route::patch('/{dishId}', [CartController::class, 'update'])->whereNumber('dishId')->name('update');
    Route::delete('/{dishId}', [CartController::class, 'remove'])->whereNumber('dishId')->name('remove');
});

// Afrekenen: alleen voor een ingelogde klant. Een gast moet eerst inloggen.
Route::middleware(['auth', 'role:klant'])->prefix('afrekenen')->name('checkout.')->group(function () {
    Route::get('/', [CheckoutController::class, 'show'])->name('show');
    // Max 30 keer per minuut adres zoeken, zodat niemand PDOK via ons kan bestoken
    Route::post('/adres', [CheckoutController::class, 'lookup'])->middleware('throttle:30,1')->name('lookup');
    Route::get('/adres', [CheckoutController::class, 'preview'])->middleware('throttle:30,1')->name('preview');
    // Knop Bestellen
    Route::post('/bestellen', [OrderController::class, 'store'])->name('order');
});

// Mijn bestellingen: alleen voor een ingelogde klant, en alleen de eigen bestellingen
Route::middleware(['auth', 'role:klant'])->prefix('bestellingen')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('/{order}', [OrderController::class, 'show'])->name('show');
});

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

// Menubeheer: alleen voor de eigenaar
Route::middleware(['auth', 'role:eigenaar'])->prefix('eigenaar/gerechten')->name('eigenaar.gerechten.')->group(function () {
    Route::get('/', [DishController::class, 'index'])->name('index');
    Route::get('/nieuw', [DishController::class, 'create'])->name('create');
    Route::post('/', [DishController::class, 'store'])->name('store');
    Route::get('/{dish}/bewerken', [DishController::class, 'edit'])->name('edit');
    Route::put('/{dish}', [DishController::class, 'update'])->name('update');
    // Eén knop om een gerecht aan of uit te zetten
    Route::patch('/{dish}/aan-uit', [DishController::class, 'toggle'])->name('toggle');
    // Het recept: ingrediënten van een gerecht
    Route::post('/{dish}/ingredienten', [RecipeController::class, 'store'])->name('ingredients.store');
    Route::put('/{dish}/ingredienten/{ingredient}', [RecipeController::class, 'update'])->name('ingredients.update');
    Route::delete('/{dish}/ingredienten/{ingredient}', [RecipeController::class, 'destroy'])->name('ingredients.destroy');
});

// Voorraad: alleen voor de eigenaar
Route::middleware(['auth', 'role:eigenaar'])->prefix('eigenaar/voorraad')->name('eigenaar.voorraad.')->group(function () {
    Route::get('/', [StockController::class, 'index'])->name('index');
    // Met ?streepjescode=... zoekt de server het product op
    Route::get('/nieuw', [StockController::class, 'create'])->middleware('throttle:30,1')->name('create');
    Route::post('/', [StockController::class, 'store'])->name('store');
    Route::post('/{ingredient}/levering', [StockController::class, 'delivery'])->name('delivery');
});

// Bestellingen beheren (annuleren): alleen voor de eigenaar
Route::middleware(['auth', 'role:eigenaar'])->prefix('eigenaar/bestellingen')->name('eigenaar.bestellingen.')->group(function () {
    Route::get('/', [OrderManagementController::class, 'index'])->name('index');
    Route::patch('/{order}/annuleren', [OrderManagementController::class, 'cancel'])->name('cancel');
});

// Medewerkers beheren: alleen voor de eigenaar
Route::middleware(['auth', 'role:eigenaar'])->prefix('eigenaar/medewerkers')->name('eigenaar.medewerkers.')->group(function () {
    Route::get('/', [StaffController::class, 'index'])->name('index');
    Route::get('/nieuw', [StaffController::class, 'create'])->name('create');
    Route::post('/', [StaffController::class, 'store'])->name('store');
});

// Openingstijden: alleen voor de eigenaar
Route::middleware(['auth', 'role:eigenaar'])->prefix('eigenaar/openingstijden')->name('eigenaar.openingstijden.')->group(function () {
    Route::get('/', [OpeningHoursController::class, 'index'])->name('index');
    Route::put('/week', [OpeningHoursController::class, 'updateWeek'])->name('week');
    // Eén dag anders
    Route::post('/dagen', [OpeningHoursController::class, 'storeDay'])->name('days.store');
    Route::get('/dagen/{specialDay}/bewerken', [OpeningHoursController::class, 'editDay'])->name('days.edit');
    Route::put('/dagen/{specialDay}', [OpeningHoursController::class, 'updateDay'])->name('days.update');
    Route::delete('/dagen/{specialDay}', [OpeningHoursController::class, 'destroyDay'])->name('days.destroy');
    // Feestdagen
    Route::patch('/feestdagen/{holiday}', [OpeningHoursController::class, 'setHoliday'])->name('holidays.set');
    Route::post('/feestdagen/ophalen', [OpeningHoursController::class, 'refreshHolidays'])->name('holidays.refresh');
});

// Rooster: alleen voor de eigenaar
Route::middleware(['auth', 'role:eigenaar'])->prefix('eigenaar/rooster')->name('eigenaar.rooster.')->group(function () {
    Route::get('/', [RosterController::class, 'index'])->name('index');
    Route::post('/voorstel', [RosterController::class, 'propose'])->name('propose');
    Route::post('/vaststellen', [RosterController::class, 'publish'])->name('publish');
    Route::put('/dagen/{date}', [RosterController::class, 'updateNeed'])->where('date', '\d{4}-\d{2}-\d{2}')->name('need');
    Route::post('/diensten', [RosterController::class, 'addShift'])->name('shifts.store');
    Route::delete('/diensten/{shift}', [RosterController::class, 'removeShift'])->name('shifts.destroy');
});

// Beschikbaarheid en eigen rooster: voor keuken en bezorgers
Route::middleware(['auth', 'role:keuken,bezorger'])->prefix('rooster')->name('rooster.')->group(function () {
    Route::get('/beschikbaarheid', [AvailabilityController::class, 'index'])->name('beschikbaarheid');
    Route::put('/beschikbaarheid', [AvailabilityController::class, 'update'])->name('beschikbaarheid.update');
    Route::post('/nooit-dagen', [AvailabilityController::class, 'storeDayOff'])->name('nooit.store');
    Route::delete('/nooit-dagen/{fixedDayOff}', [AvailabilityController::class, 'destroyDayOff'])->name('nooit.destroy');
    Route::get('/mijn-rooster', [MyRosterController::class, 'index'])->name('mijn');
});

// Keuken: alleen voor de keuken
Route::middleware(['auth', 'role:keuken'])->prefix('keuken')->group(function () {
    Route::get('/', [KitchenController::class, 'index'])->name('keuken.dashboard');
    Route::patch('/bestellingen/{order}/koken', [KitchenController::class, 'start'])->name('keuken.start');
    Route::patch('/bestellingen/{order}/klaar', [KitchenController::class, 'ready'])->name('keuken.ready');
});

// Bezorger: alleen voor bezorgers
Route::middleware(['auth', 'role:bezorger'])->prefix('bezorger')->group(function () {
    Route::get('/', [CourierController::class, 'index'])->name('bezorger.dashboard');
    Route::patch('/bestellingen/{order}/meenemen', [CourierController::class, 'pickUp'])->name('bezorger.pickup');
    Route::patch('/bestellingen/{order}/bezorgd', [CourierController::class, 'deliver'])->name('bezorger.deliver');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// Onbekende pagina: toon onze eigen 404-pagina. Via deze route weet de pagina ook wie er is ingelogd.
Route::fallback(function () {
    abort(404);
});
