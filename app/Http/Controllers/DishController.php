<?php

namespace Modules\Restaurant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Models\Dish;

class DishController extends Controller
{
    public function menu(string $slug)
    {
        $restaurant = Restaurant::where('slug', $slug)
            ->active()
            ->with([
                'dishCategories' => fn($q) => $q->active()->ordered(),
                'dishes' => fn($q) => $q->active()->inStock()->ordered()
            ])
            ->firstOrFail();

        $dishesByCategory = $restaurant->dishes->groupBy('category_id');

        return view('restaurant::menu', compact('restaurant', 'dishesByCategory'));
    }
}
