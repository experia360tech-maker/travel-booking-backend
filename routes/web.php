<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => ['service' => 'Travel API', 'demo' => true, 'search' => '/api/v1/trips?departure_date='.now('Asia/Kolkata')->addDay()->toDateString()]);

Route::prefix('admin')->middleware('cache.headers:private;no_store')->controller(AdminController::class)->group(function () {
    Route::get('login', 'login')->name('login');
    Route::post('login', 'authenticate')->middleware('throttle:6,1,admin');
    Route::post('logout', 'logout')->middleware('auth');
    
Route::get('{page?}', 'dashboard')
    ->whereIn('page', [
        'overview',
        'bookings',
        'users',
        'trips',
        'flights',
        'trains',
        'buses',
    ])
    ->middleware('auth');

});
