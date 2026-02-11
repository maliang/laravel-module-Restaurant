<?php

namespace Modules\Restaurant\Services;

use Modules\Commerce\Contracts\PriceCalculator;
use Modules\Commerce\Models\Cart;

class RestaurantPriceCalculator implements PriceCalculator
{
    public function calculateItemPrice(Cart $cartItem): float
    {
        $attributes = $cartItem->attributes ?? [];
        $unitPrice = $attributes['unit_price'] ?? $cartItem->price;
        $quantity = $attributes['quantity'] ?? $cartItem->quantity;

        return (float) $unitPrice * $quantity;
    }

    public function calculateSubtotal(array $cartItems): float
    {
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += $this->calculateItemPrice($item);
        }
        return $subtotal;
    }

    public function calculateDiscount(array $cartItems, ?string $couponCode = null): float
    {
        // 餐饮优惠券逻辑
        return 0;
    }

    public function calculateShipping(array $cartItems, ?array $address = null): float
    {
        // 配送费由餐厅设置决定
        if (empty($cartItems)) {
            return 0;
        }

        $firstItem = $cartItems[0];
        $attributes = $firstItem->attributes ?? [];
        $restaurantId = $attributes['restaurant_id'] ?? null;

        if (!$restaurantId) {
            return config('restaurant.delivery.base_fee', 5);
        }

        $restaurant = \Modules\Restaurant\Models\Restaurant::find($restaurantId);
        if (!$restaurant) {
            return config('restaurant.delivery.base_fee', 5);
        }

        $subtotal = $this->calculateSubtotal($cartItems);
        return $restaurant->calculateDeliveryFee($subtotal);
    }

    public function calculateTax(array $cartItems): float
    {
        return 0;
    }

    public function calculateTotal(array $cartItems, ?string $couponCode = null, ?array $address = null): float
    {
        $subtotal = $this->calculateSubtotal($cartItems);
        $discount = $this->calculateDiscount($cartItems, $couponCode);
        $shipping = $this->calculateShipping($cartItems, $address);
        $packingFee = $this->calculatePackingFee($cartItems);

        return max(0, $subtotal - $discount + $shipping + $packingFee);
    }

    public function calculatePackingFee(array $cartItems): float
    {
        // 包装费：每件商品1元
        $totalQuantity = 0;
        foreach ($cartItems as $item) {
            $attributes = $item->attributes ?? [];
            $totalQuantity += $attributes['quantity'] ?? $item->quantity;
        }

        return $totalQuantity * 1;
    }
}
