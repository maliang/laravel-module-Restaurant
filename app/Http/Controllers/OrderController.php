<?php

namespace Modules\Restaurant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Restaurant\Models\Cart;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\OrderItem;
use Modules\Restaurant\Models\Restaurant;

class OrderController extends Controller
{
    public function create(Request $request)
    {
        $userId = Auth::guard('member')->id();
        $restaurantId = $request->input('restaurant_id');

        if (!$restaurantId) {
            return redirect()->route('restaurant.cart')->withErrors(['restaurant_id' => '请选择餐厅']);
        }

        $restaurant = Restaurant::active()->open()->findOrFail($restaurantId);

        $cartItems = Cart::where('user_id', $userId)
            ->where('restaurant_id', $restaurantId)
            ->with('dish')
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('restaurant.show', $restaurant->slug)->withErrors(['cart' => '购物车为空']);
        }

        $subtotal = $cartItems->sum('subtotal');

        if ($subtotal < $restaurant->min_order_amount) {
            return back()->withErrors(['amount' => "未达到起送金额 ¥{$restaurant->min_order_amount}"]);
        }

        $deliveryFee = $restaurant->calculateDeliveryFee($subtotal);
        $packingFee = $cartItems->sum('quantity');

        return view('restaurant::order.create', compact('restaurant', 'cartItems', 'subtotal', 'deliveryFee', 'packingFee'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'restaurant_id' => 'required|exists:restaurants,id',
            'contact_name' => 'required|string|max:100',
            'contact_phone' => 'required|string|max:50',
            'delivery_address' => 'required|string|max:500',
            'delivery_type' => 'in:delivery,pickup',
            'expected_time' => 'nullable|date|after:now',
            'remark' => 'nullable|string|max:500',
            'tableware_count' => 'integer|min:0',
        ]);

        $userId = Auth::guard('member')->id();
        $restaurantId = $request->input('restaurant_id');

        $restaurant = Restaurant::active()->open()->findOrFail($restaurantId);

        $cartItems = Cart::where('user_id', $userId)
            ->where('restaurant_id', $restaurantId)
            ->with('dish')
            ->get();

        if ($cartItems->isEmpty()) {
            return back()->withErrors(['cart' => '购物车为空']);
        }

        $subtotal = $cartItems->sum('subtotal');

        if ($subtotal < $restaurant->min_order_amount) {
            return back()->withErrors(['amount' => "未达到起送金额 ¥{$restaurant->min_order_amount}"]);
        }

        $deliveryFee = $restaurant->calculateDeliveryFee($subtotal);
        $packingFee = $cartItems->sum('quantity');
        $totalAmount = $subtotal + $deliveryFee + $packingFee;

        DB::beginTransaction();
        try {
            $order = Order::create([
                'order_no' => Order::generateOrderNo(),
                'user_id' => $userId,
                'restaurant_id' => $restaurantId,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'packing_fee' => $packingFee,
                'discount_amount' => 0,
                'total_amount' => $totalAmount,
                'contact_name' => $request->input('contact_name'),
                'contact_phone' => $request->input('contact_phone'),
                'delivery_address' => $request->input('delivery_address'),
                'delivery_type' => $request->input('delivery_type', 'delivery'),
                'expected_time' => $request->input('expected_time'),
                'remark' => $request->input('remark'),
                'tableware_count' => $request->input('tableware_count', 1),
                'status' => 'pending',
            ]);

            foreach ($cartItems as $cartItem) {
                $unitPrice = $cartItem->dish->calculatePrice($cartItem->specs);

                OrderItem::create([
                    'order_id' => $order->id,
                    'dish_id' => $cartItem->dish_id,
                    'dish_name' => $cartItem->dish->name,
                    'dish_cover' => $cartItem->dish->cover,
                    'specs' => $cartItem->specs,
                    'attributes' => $cartItem->attributes,
                    'price' => $unitPrice,
                    'quantity' => $cartItem->quantity,
                    'total' => $unitPrice * $cartItem->quantity,
                ]);
            }

            // 清空购物车
            Cart::where('user_id', $userId)->where('restaurant_id', $restaurantId)->delete();

            DB::commit();

            return redirect()->route('restaurant.order.show', $order->order_no)
                ->with('success', '订单创建成功，请支付');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => '订单创建失败'])->withInput();
        }
    }

    public function show(string $orderNo)
    {
        $userId = Auth::guard('member')->id();

        $order = Order::where('order_no', $orderNo)
            ->where('user_id', $userId)
            ->with(['restaurant', 'items'])
            ->firstOrFail();

        return view('restaurant::order.show', compact('order'));
    }

    public function cancel(Request $request, string $orderNo)
    {
        $userId = Auth::guard('member')->id();

        $order = Order::where('order_no', $orderNo)
            ->where('user_id', $userId)
            ->firstOrFail();

        if (!$order->canCancel()) {
            return back()->withErrors(['order' => '当前状态不允许取消']);
        }

        $order->cancel($request->input('reason', '用户取消'));

        return back()->with('success', '订单已取消');
    }
}
