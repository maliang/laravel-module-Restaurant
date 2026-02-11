<?php

use Illuminate\Support\Facades\Route;
use Modules\Restaurant\Http\Controllers\RestaurantController;
use Modules\Restaurant\Http\Controllers\DishController;
use Modules\Restaurant\Http\Controllers\CartController;
use Modules\Restaurant\Http\Controllers\OrderController;

$path = config('restaurant.path', '/restaurant');

Route::prefix($path)->group(function () {
    // 公开路由
    Route::get('/', [RestaurantController::class, 'index'])->name('restaurant.index');
    Route::get('/list', [RestaurantController::class, 'list'])->name('restaurant.list');
    Route::get('/{slug}', [RestaurantController::class, 'show'])->name('restaurant.show');
    Route::get('/{slug}/menu', [DishController::class, 'menu'])->name('restaurant.menu');

    // 需要登录的路由
    Route::middleware(['auth:member'])->group(function () {
        // 购物车
        Route::get('/cart', [CartController::class, 'index'])->name('restaurant.cart');
        Route::post('/cart', [CartController::class, 'add'])->name('restaurant.cart.add');
        Route::put('/cart/{id}', [CartController::class, 'update'])->name('restaurant.cart.update');
        Route::delete('/cart/{id}', [CartController::class, 'remove'])->name('restaurant.cart.remove');
        Route::delete('/cart', [CartController::class, 'clear'])->name('restaurant.cart.clear');

        // 订单
        Route::get('/order/create', [OrderController::class, 'create'])->name('restaurant.order.create');
        Route::post('/order', [OrderController::class, 'store'])->name('restaurant.order.store');
        Route::get('/order/{orderNo}', [OrderController::class, 'show'])->name('restaurant.order.show');
        Route::post('/order/{orderNo}/cancel', [OrderController::class, 'cancel'])->name('restaurant.order.cancel');
    });
});
