<?php

use Illuminate\Support\Facades\Route;
use Modules\Restaurant\Http\Controllers\Merchant\RestaurantController;
use Modules\Restaurant\Http\Controllers\Merchant\DishController;
use Modules\Restaurant\Http\Controllers\Merchant\OrderController;

/*
|--------------------------------------------------------------------------
| 商户后台 API 路由 (Lartrix 二级后台)
|--------------------------------------------------------------------------
*/
Route::prefix('api/merchant/restaurant')->middleware(['auth:merchant'])->group(function () {
    Route::resource('restaurants', RestaurantController::class)->parameters(['restaurants' => 'id'])->except(['create', 'edit']);
    Route::resource('dishes', DishController::class)->parameters(['dishes' => 'id'])->except(['create', 'edit']);
    Route::resource('orders', OrderController::class)->parameters(['orders' => 'id'])->only(['index', 'show']);
    Route::post('orders/{id}/confirm', [OrderController::class, 'confirm']);
    Route::post('orders/{id}/preparing', [OrderController::class, 'startPreparing']);
    Route::post('orders/{id}/delivering', [OrderController::class, 'startDelivering']);
    Route::post('orders/{id}/complete', [OrderController::class, 'complete']);
});
