<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Middleware\EnsureGuest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureGuest::class)->group(function () {
    // Alternatively we can also define which middleware should be applied to the route like this:
    // Route::post('/register', RegisterController::class)->middleware(EnsureGuest::class);
    // For now that is not necessary because each controller only uses one middleware.
    Route::post('/register', RegisterController::class);
    Route::post('/login', LoginController::class);
    Route::get('/health', function () {
        return ['status' => 'ok'];
    });
});

Route::get('/articles', [ArticleController::class, 'index']);
Route::get('/authors', [ArticleController::class, 'authors']);

Route::middleware('auth')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', LogoutController::class);
    Route::post('/articles', [ArticleController::class, 'store']);
    Route::put('/articles/{article}', [ArticleController::class, 'update']);
    Route::delete('/articles/{article}', [ArticleController::class, 'destroy']);
    Route::get('/health/authenticated', function () {
        return ['status' => 'ok'];
    });
});
