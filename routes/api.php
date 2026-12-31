<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\ProductController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    // AUTHENTICATION
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // KATEGORI: ADMIN DAN STAFF
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);

    // SUPPLIER: ADMIN DAN STAFF
    Route::get('/suppliers', [SupplierController::class, 'index']);
    Route::get('/suppliers/{id}', [SupplierController::class, 'show']);

    // PRODUK: ADMIN DAN STAFF
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);

    // KHUSUS ADMIN
    Route::middleware('role:ADMIN')->group(function () {

        // CRUD KATEGORI
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{id}', [CategoryController::class, 'update']);
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

        // CRUD SUPPLIER
        Route::post('/suppliers', [SupplierController::class, 'store']);
        Route::put('/suppliers/{id}', [SupplierController::class, 'update']);
        Route::delete('/suppliers/{id}', [SupplierController::class, 'destroy']);

        // CRUD PRODUK
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);

        // TEST ADMIN SEMENTARA
        Route::get('/admin/test', function () {
            return response()->json([
                'success' => true,
                'message' => 'Akses Admin berhasil.',
            ]);
        });
    });

    // TEST STAFF SEMENTARA
    Route::middleware('role:STAFF')->group(function () {
        Route::get('/staff/test', function () {
            return response()->json([
                'success' => true,
                'message' => 'Akses Staff berhasil.',
            ]);
        });
    });
});
