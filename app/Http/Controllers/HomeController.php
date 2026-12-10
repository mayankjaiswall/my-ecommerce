<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{

    public function index()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('category_name')
            ->get();

        return view('index', [
            'categories' => $categories,
            'navCategories' => $categories,
            'deals' => Product::visibleInStorefront()->with('images')
                ->whereColumn('compare_price', '>', 'price')
                ->where('stock_quantity', '>', 0)
                ->latest()->orderByDesc('id')->limit(4)->get(),
            'products' => Product::visibleInStorefront()->with('images')
                ->latest()->orderByDesc('id')->limit(8)->get(),
        ]);
    }
}
