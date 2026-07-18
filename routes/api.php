<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\CategoriesController;
use App\Http\Controllers\Api\CompaniesController;
use App\Http\Controllers\Api\ProfilesController;
use App\Http\Controllers\Api\TagsController;
use App\Http\Controllers\Api\UsersController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['message' => 'TechHire API is running.']);
});


Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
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

Route::middleware('auth:sanctum')->prefix('tag')->group(function () {
    Route::get('',[TagsController::class,'index']);
    Route::get('{tag}',[TagsController::class,'show']);
    Route::post('',[TagsController::class,'store']);
    Route::put('{tag}',[TagsController::class,'update']);
    Route::delete('{tag}',[TagsController::class,'destroy']);
});

Route::middleware('auth:sanctum')->prefix('company')->group(function () {
    Route::get('',[CompaniesController::class,'index']);
    Route::get('{company}',[CompaniesController::class,'show']);
    Route::post('',[CompaniesController::class,'store']);
    Route::put('{company}',[CompaniesController::class,'update']);
    Route::delete('{company}',[CompaniesController::class,'destroy']);
});

Route::middleware('auth:sanctum')->prefix('profile')->group(function () {
    Route::get('', [ProfilesController::class, 'show']);
    Route::put('', [ProfilesController::class, 'update']);
});

Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::post('/users', [UsersController::class, 'store']);
    Route::get('/users', [UsersController::class, 'index']);
    Route::get('/users/{user}', [UsersController::class, 'show']);
    Route::put('/users/{user}', [UsersController::class, 'update']);        // name/email only, any owner or admin
    Route::delete('/users/{user}', [UsersController::class, 'destroy']);
    Route::put('/users/{user}/status', [UsersController::class, 'updateStatus']); // admin only
    Route::put('/users/{user}/role', [UsersController::class, 'updateRole']);     // admin only
});
