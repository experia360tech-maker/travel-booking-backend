<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExploreController as PublicExploreController;


Route::get('/', fn () => ['service' => 'Travel API', 'demo' => true, 'search' => '/api/v1/trips?departure_date='.now('Asia/Kolkata')->addDay()->toDateString()]);


Route::get('/explore', [PublicExploreController::class, 'index'])
    ->name('explore.index');

Route::get('/explore/{destination:slug}', [PublicExploreController::class, 'show'])
    ->name('explore.show');




Route::prefix('admin')->middleware('cache.headers:private;no_store')->controller(AdminController::class)->group(function () {
    Route::get('login', 'login')->name('login');
    Route::post('login', 'authenticate')->middleware('throttle:6,1,admin');
    Route::post('logout', 'logout')->middleware('auth');
    
    Route::middleware('auth')->group(function () {
        Route::post('{page}/search', 'searchProvider')->whereIn('page', ['flights', 'trains'])
            ->middleware('throttle:5,1,admin-provider');
        Route::get('reports/{format}', [\App\Http\Controllers\ReportController::class, 'download'])
            ->whereIn('format', ['xlsx', 'pdf']);
        Route::post('users', 'createUser')->middleware('throttle:10,1,admin-create-user');
        Route::post('trips', 'createTrip');
        Route::patch('trips/{id}', 'updateTrip')->whereNumber('id');
        Route::delete('trips/{id}', 'removeTrip')->whereNumber('id');
        Route::delete('bookings/{id}', 'cancelBooking')->whereUuid('id');
        Route::delete('users/{id}/session', 'revoke')->whereNumber('id');
    });

    // Explore Management
Route::prefix('explore')->name('admin.explore.')->controller(
    \App\Http\Controllers\Admin\ExploreController::class
)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{destination}/edit', 'edit')->name('edit');
    Route::put('/{destination}', 'update')->name('update');
    Route::delete('/{destination}', 'destroy')->name('destroy');
});

    Route::get('{page?}', 'dashboard')
    ->whereIn('page', [
        'overview',
        'bookings',
        'users',
        'trips',
        'flights',
        'trains',
        'buses',
        'hotels',
    ])
    ->middleware('auth');

});
