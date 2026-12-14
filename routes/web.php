<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => ['service' => 'Travel API', 'demo' => true, 'search' => '/api/v1/trips?departure_date='.now('Asia/Kolkata')->addDay()->toDateString()]);
