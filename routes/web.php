<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\ChefWebController;
use App\Http\Controllers\CashierWebController;
use App\Http\Controllers\WaiterWebController;

// ─── Root ───────────────────────────────────────────────────────
Route::get('/', function () {
    return redirect()->route('login');
});

// ─── Auth ───────────────────────────────────────────────────────
Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [WebAuthController::class, 'login']);
Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

// ─── Kiosk (Guest — No Auth) ───────────────────────────────────
Route::prefix('kiosk/table/{tableId}')->group(function () {
    Route::get('/',              [KioskController::class, 'welcome'])->name('kiosk.welcome');
    Route::get('/menu',          [KioskController::class, 'menu'])->name('kiosk.menu');
    Route::get('/cart',          [KioskController::class, 'cart'])->name('kiosk.cart');
    Route::post('/order',        [KioskController::class, 'storeOrder'])->name('kiosk.order');
    Route::get('/confirmation/{orderId}', [KioskController::class, 'confirmation'])->name('kiosk.confirmation');
});

// ─── Staff (Auth Required) ─────────────────────────────────────
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Owner routes
    Route::prefix('owner')->group(function () {
        Route::get('/',              [OwnerController::class, 'index'])->name('owner.index');
        Route::get('/menus',         [OwnerController::class, 'menus'])->name('owner.menus');
        Route::post('/menus',        [OwnerController::class, 'storeMenu'])->name('owner.menus.store');
        Route::put('/menus/{id}',    [OwnerController::class, 'updateMenu'])->name('owner.menus.update');
        Route::delete('/menus/{id}', [OwnerController::class, 'deleteMenu'])->name('owner.menus.delete');

        Route::get('/categories',         [OwnerController::class, 'categories'])->name('owner.categories');
        Route::post('/categories',        [OwnerController::class, 'storeCategory'])->name('owner.categories.store');
        Route::put('/categories/{id}',    [OwnerController::class, 'updateCategory'])->name('owner.categories.update');
        Route::delete('/categories/{id}', [OwnerController::class, 'deleteCategory'])->name('owner.categories.delete');

        Route::get('/staff',         [OwnerController::class, 'staff'])->name('owner.staff');
        Route::post('/staff',        [OwnerController::class, 'storeStaff'])->name('owner.staff.store');
        Route::put('/staff/{id}',    [OwnerController::class, 'updateStaff'])->name('owner.staff.update');
        Route::delete('/staff/{id}', [OwnerController::class, 'deleteStaff'])->name('owner.staff.delete');

        Route::get('/reports',       [OwnerController::class, 'reports'])->name('owner.reports');
    });

    // Chef routes
    Route::prefix('chef')->group(function () {
        Route::get('/',                    [ChefWebController::class, 'index'])->name('chef.index');
        Route::get('/orders-data',         [ChefWebController::class, 'ordersData'])->name('chef.orders.data');
        Route::patch('/orders/{id}/status',[ChefWebController::class, 'updateStatus'])->name('chef.orders.status');
        Route::get('/stock-data',          [ChefWebController::class, 'stockData'])->name('chef.stock.data');
        Route::post('/stock',              [ChefWebController::class, 'saveStock'])->name('chef.stock.save');
    });

    // Cashier routes
    Route::prefix('cashier')->group(function () {
        Route::get('/',                    [CashierWebController::class, 'index'])->name('cashier.index');
        Route::get('/orders-data',         [CashierWebController::class, 'ordersData'])->name('cashier.orders.data');
        Route::get('/orders/{id}',         [CashierWebController::class, 'orderDetail'])->name('cashier.orders.detail');
        Route::post('/orders/{id}/pay',    [CashierWebController::class, 'processPayment'])->name('cashier.orders.pay');
    });

    // Waiter routes
    Route::prefix('waiter')->group(function () {
        Route::get('/',                    [WaiterWebController::class, 'index'])->name('waiter.index');
        Route::get('/tables-data',         [WaiterWebController::class, 'tablesData'])->name('waiter.tables.data');
        Route::post('/tables/{id}/reset',  [WaiterWebController::class, 'resetTable'])->name('waiter.tables.reset');
    });
});
