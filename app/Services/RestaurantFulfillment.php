<?php

namespace Modules\Restaurant\Services;

use Modules\Commerce\Contracts\Fulfillable;
use Modules\Commerce\Models\Order as CommerceOrder;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\OrderItem;
use Modules\Restaurant\Models\Dish;

class RestaurantFulfillment implements Fulfillable
{
    public function fulfill(CommerceOrder $order): bool
    {
        // 餐饮订单在支付后自动确认
        $restaurantOrder = Order::where('commerce_order_id', $order->id)->first();

        if ($restaurantOrder) {
            $restaurantOrder->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            // 更新菜品销量
            foreach ($restaurantOrder->items as $item) {
                Dish::where('id', $item->dish_id)->increment('sales_count', $item->quantity);
            }

            // 更新餐厅月销量
            $restaurantOrder->restaurant->increment('monthly_sales', $restaurantOrder->items->sum('quantity'));
        }

        return true;
    }

    public function cancel(CommerceOrder $order): bool
    {
        $restaurantOrder = Order::where('commerce_order_id', $order->id)->first();

        if ($restaurantOrder) {
            $restaurantOrder->cancel('订单取消');

            // 恢复菜品销量
            foreach ($restaurantOrder->items as $item) {
                Dish::where('id', $item->dish_id)->decrement('sales_count', $item->quantity);
            }

            // 恢复餐厅月销量
            $restaurantOrder->restaurant->decrement('monthly_sales', $restaurantOrder->items->sum('quantity'));
        }

        return true;
    }

    public function refund(CommerceOrder $order, float $amount): bool
    {
        return true;
    }

    public function getStatus(CommerceOrder $order): string
    {
        $restaurantOrder = Order::where('commerce_order_id', $order->id)->first();

        return $restaurantOrder ? $restaurantOrder->status : 'unknown';
    }
}
