<?php

namespace Modules\Restaurant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Restaurant\Models\Cart;
use Modules\Restaurant\Models\Dish;
use Modules\Restaurant\Models\Restaurant;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::guard('member')->id();
        $restaurantId = $request->input('restaurant_id');

        $query = Cart::where('user_id', $userId)->with(['dish', 'restaurant']);

        if ($restaurantId) {
            $query->where('restaurant_id', $restaurantId);
        }

        $cartItems = $query->get();

        $groupedItems = $cartItems->groupBy('restaurant_id');

        return view('restaurant::cart.index', compact('cartItems', 'groupedItems'));
    }

    public function add(Request $request)
    {
        $request->validate([
            'dish_id' => 'required|exists:restaurant_dishes,id',
            'quantity' => 'integer|min:1',
            'specs' => 'nullable|array',
            'attributes' => 'nullable|array',
        ]);

        $userId = Auth::guard('member')->id();
        $dish = Dish::with('restaurant')->findOrFail($request->input('dish_id'));

        if (!$dish->is_active || !$dish->restaurant->is_active || !$dish->restaurant->is_open) {
            return back()->withErrors(['dish_id' => '该菜品暂时无法购买']);
        }

        $specs = $request->input('specs');
        $attributes = $request->input('attributes');
        $quantity = $request->input('quantity', 1);

        // 查找是否已存在相同规格的购物车项
        $existingItem = Cart::where('user_id', $userId)
            ->where('dish_id', $dish->id)
            ->where('specs', json_encode($specs))
            ->first();

        if ($existingItem) {
            $existingItem->increment('quantity', $quantity);
        } else {
            Cart::create([
                'user_id' => $userId,
                'restaurant_id' => $dish->restaurant_id,
                'dish_id' => $dish->id,
                'specs' => $specs,
                'attributes' => $attributes,
                'quantity' => $quantity,
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => '已加入购物车']);
        }

        return back()->with('success', '已加入购物车');
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:0',
        ]);

        $userId = Auth::guard('member')->id();
        $cartItem = Cart::where('user_id', $userId)->findOrFail($id);

        $quantity = $request->input('quantity');

        if ($quantity <= 0) {
            $cartItem->delete();
        } else {
            $cartItem->update(['quantity' => $quantity]);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    public function remove(int $id)
    {
        $userId = Auth::guard('member')->id();
        Cart::where('user_id', $userId)->where('id', $id)->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', '已移除');
    }

    public function clear(Request $request)
    {
        $userId = Auth::guard('member')->id();
        $restaurantId = $request->input('restaurant_id');

        $query = Cart::where('user_id', $userId);

        if ($restaurantId) {
            $query->where('restaurant_id', $restaurantId);
        }

        $query->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', '购物车已清空');
    }
}
