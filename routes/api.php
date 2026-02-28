<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\KasirController;
use App\Http\Controllers\Api\ChefController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

Route::post('/login', [AuthController::class, 'login']);

// Public Routes (Guest)
Route::get('/menu', [MenuController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store']);

Route::get('/meja/by-nomor/{nomor}', function ($nomor) {
    $meja = \App\Models\Meja::where('nomor_meja', $nomor)->first();

    if (!$meja) {
        return response()->json(['message' => 'Meja tidak ditemukan.'], 404);
    }

    return response()->json([
        'id'         => $meja->id,
        'nomor_meja' => $meja->nomor_meja,
        'status'     => $meja->status,
    ]);
});

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', function () {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->load('karyawan');
        return response()->json([
            'id'    => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => $user->karyawan->jabatan ?? null
        ]);
    });

    Route::post('/logout', function (Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil']);
    });

    // Chef Routes
    Route::post('/menu/stock', [MenuController::class, 'updateStock']);

    // Owner Routes - Menu & Category CRUD
    Route::get('/admin/menus', [MenuController::class, 'getAllMenus']);
    Route::post('/admin/menus', [MenuController::class, 'store']);
    Route::put('/admin/menus/{id}', [MenuController::class, 'update']);
    Route::delete('/admin/menus/{id}', [MenuController::class, 'destroy']);

    Route::get('/admin/categories', [CategoryController::class, 'index']);
    Route::post('/admin/categories', [CategoryController::class, 'store']);
    Route::put('/admin/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/admin/categories/{id}', [CategoryController::class, 'destroy']);

    // ─── Kasir Routes ────────────────────────────────────────────
    Route::prefix('kasir')->group(function () {
        Route::get('/orders', [KasirController::class, 'index']);
        Route::get('/orders/{id}', [KasirController::class, 'show']);
        Route::post('/orders/{id}/payment', [KasirController::class, 'processPayment']);
    }); // <-- kurung tutup prefix dipindah ke sini

     // ─── Chef Routes ─────────────────────────────────────────────
    Route::prefix('chef')->group(function () {
        Route::get('/orders', [ChefController::class, 'orders']);
        Route::patch('/orders/{id}/status', [ChefController::class, 'updateStatus']);
        Route::get('/menus-stock', [ChefController::class, 'menusWithStock']);
        Route::post('/stock/bulk', [ChefController::class, 'bulkUpdateStock']);
    });

}); // <-- kurung tutup middleware
