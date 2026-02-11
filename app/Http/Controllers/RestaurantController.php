<?php

namespace Modules\Restaurant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Restaurant\Models\Restaurant;

class RestaurantController extends Controller
{
    public function index()
    {
        $restaurants = Restaurant::active()
            ->open()
            ->ordered()
            ->paginate(12);

        $recommendRestaurants = Restaurant::active()
            ->open()
            ->recommend()
            ->ordered()
            ->limit(6)
            ->get();

        return view('restaurant::index', compact('restaurants', 'recommendRestaurants'));
    }

    public function list(Request $request)
    {
        $query = Restaurant::active()->open()->ordered();

        if ($request->filled('city')) {
            $query->byCity($request->input('city'));
        }

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        if ($request->filled('category')) {
            $query->whereJsonContains('categories', $request->input('category'));
        }

        $restaurants = $query->paginate(12);

        return view('restaurant::list', compact('restaurants'));
    }

    public function show(string $slug)
    {
        $restaurant = Restaurant::where('slug', $slug)
            ->active()
            ->with(['dishCategories' => fn($q) => $q->active()->ordered(), 'dishes' => fn($q) => $q->active()->ordered()])
            ->firstOrFail();

        return view('restaurant::show', compact('restaurant'));
    }
}
