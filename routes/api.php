<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\InventoryTransactionController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\StockAlertController;

// LOGIN
Route::post('/login', [AuthController::class, 'login']);

// ROUTE YANG MEMBUTUHKAN LOGIN
Route::middleware('auth:sanctum')->group(function () {

    // AUTHENTICATION
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // DASHBOARD
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // KATEGORI
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);

    // SUPPLIER
    Route::get('/suppliers', [SupplierController::class, 'index']);
    Route::get('/suppliers/{id}', [SupplierController::class, 'show']);

    // PRODUK
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);

    // STOK MENIPIS
    Route::get('/stock-alerts', [StockAlertController::class, 'index']);

    // TRANSAKSI INVENTORY
    Route::get('/transactions', [InventoryTransactionController::class, 'index']);
    Route::get('/transactions/{id}', [InventoryTransactionController::class, 'show']);
    Route::post('/transactions', [InventoryTransactionController::class, 'store']);

    // LAPORAN INVENTORY
    Route::get('/reports/inventory', [InventoryTransactionController::class, 'report']);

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
    });
});
