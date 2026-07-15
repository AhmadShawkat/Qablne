<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\CategoriesController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['message' => 'TechHire API is running.']);
});


Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->prefix('category')->group(function () {
    Route::get('',[CategoriesController::class,'index']);
    Route::get('{category}',[CategoriesController::class,'show']);
    Route::post('',[CategoriesController::class,'store']);
    Route::put('{category}',[CategoriesController::class,'update']);
    Route::delete('{category}',[CategoriesController::class,'destroy']);
});
