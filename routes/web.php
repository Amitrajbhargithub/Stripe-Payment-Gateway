<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/add-card', function () {
    return view('add-card');
})->middleware('auth'); // Add auth middleware if needed

Route::get('/cards', function () {
    return view('cards');
})->middleware('auth');
