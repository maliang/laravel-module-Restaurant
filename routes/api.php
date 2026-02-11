<?php

use Illuminate\Support\Facades\Route;
use Modules\Restaurant\Http\Controllers\Admin\RestaurantController;
use Modules\Restaurant\Http\Controllers\Admin\DishController;
use Modules\Restaurant\Http\Controllers\Admin\OrderController;

/*
|--------------------------------------------------------------------------
| 后台管理 API 路由
|--------------------------------------------------------------------------
*/
Route::prefix('api/admin/restaurant')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    Route::resource('restaurants', RestaurantController::class)->parameters(['restaurants' => 'id'])->except(['create', 'edit']);
    Route::resource('dishes', DishController::class)->parameters(['dishes' => 'id'])->except(['create', 'edit']);
    Route::resource('orders', OrderController::class)->parameters(['orders' => 'id'])->only(['index', 'show']);
});
