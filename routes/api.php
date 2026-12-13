<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Owner\OwnerBookingController;
use App\Http\Controllers\Owner\OwnerEarningController;
use App\Http\Controllers\Owner\OwnerFieldController;
use App\Http\Controllers\Owner\OwnerFieldPhotoController;
use App\Http\Controllers\Player\PlayerBookingController;
use App\Http\Controllers\Player\PlayerFieldController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ---------- Auth ----------
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // ---------- Public: تصفح الملاعب ----------
    Route::get('fields', [PlayerFieldController::class, 'index']);
    Route::get('fields/{id}', [PlayerFieldController::class, 'show'])->whereNumber('id');
    Route::get('fields/{id}/slots', [PlayerFieldController::class, 'slots'])->whereNumber('id');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        // ---------- Player ----------
        Route::middleware('role:player')->group(function () {
            Route::get('bookings', [PlayerBookingController::class, 'index']);
            Route::post('bookings', [PlayerBookingController::class, 'store'])->middleware('throttle:20,1');
            Route::get('bookings/{id}', [PlayerBookingController::class, 'show'])->whereNumber('id');
            Route::post('bookings/{id}/cancel', [PlayerBookingController::class, 'cancel'])->whereNumber('id');
            // POST bookings/{id}/pay  <- بعدين مع الدفع
        });

        // ---------- Owner ----------
        Route::prefix('owner')->middleware('role:owner')->group(function () {
            Route::get('fields', [OwnerFieldController::class, 'index']);
            Route::post('fields', [OwnerFieldController::class, 'store']);
            Route::get('fields/{id}', [OwnerFieldController::class, 'show'])->whereNumber('id');
            Route::match(['put', 'patch'], 'fields/{id}', [OwnerFieldController::class, 'update'])->whereNumber('id');
            Route::delete('fields/{id}', [OwnerFieldController::class, 'destroy'])->whereNumber('id');

            Route::post('fields/{field}/photos', [OwnerFieldPhotoController::class, 'store'])->whereNumber('field');
            Route::patch('fields/{field}/photos/{photo}/cover', [OwnerFieldPhotoController::class, 'cover'])
                ->whereNumber(['field', 'photo']);
            Route::delete('fields/{field}/photos/{photo}', [OwnerFieldPhotoController::class, 'destroy'])
                ->whereNumber(['field', 'photo']);

            Route::get('bookings', [OwnerBookingController::class, 'index']);
            Route::get('earnings', [OwnerEarningController::class, 'index']);
        });
    });
});
