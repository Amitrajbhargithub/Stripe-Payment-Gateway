<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;

Route::group(['middleware' => 'api', 'prefix' => 'auth'], function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::post('me', [AuthController::class, 'me']);
});

Route::get('products', [ProductController::class, 'index']);

// Protected Routes
Route::group(['middleware' => ['api', 'auth:api']], function () {
    // Admin
    Route::post('admin/commission', [AdminController::class, 'setCommission']);
    Route::get('admin/stats', [AdminController::class, 'stats']);

    // Vendor
    Route::post('products', [ProductController::class, 'store']);
    Route::get('vendor/onboarding', [PaymentController::class, 'createOnboardingLink']);
    Route::get('vendor/status', [PaymentController::class, 'checkVendorStatus']);

    // Customer
    Route::post('payment/checkout', [PaymentController::class, 'checkout']);
    Route::post('payment/confirm', [PaymentController::class, 'confirmPayment']);

    // Card Management
    Route::post('cards/add', [PaymentController::class, 'addCard']);
    Route::get('cards', [PaymentController::class, 'listCards']);
    Route::post('cards/set-default', [PaymentController::class, 'setDefaultCard']);
    Route::delete('cards/{card_id}', [PaymentController::class, 'deleteCard']);
});

Route::get('vendor/onboarding/return', [PaymentController::class, 'onboardingReturn'])->name('onboarding.return');
Route::get('vendor/onboarding/refresh', function() { return response()->json(['message' => 'refresh']); })->name('onboarding.refresh');
