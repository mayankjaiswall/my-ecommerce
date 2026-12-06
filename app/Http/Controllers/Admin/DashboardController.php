<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalUsers = User::count();
        $totalAdmins = User::where('role_id', 1)->count();
        $newUsersThisMonth = User::where('created_at', '>=', now()->startOfMonth())->count();

        $totalProducts = Product::count();
        $outOfStock = Product::where('stock_quantity', '<=', 0)->count();
        $lowStock = Product::needsRestock()->where('stock_quantity', '>', 0)->count();

        // Count back from the 1st so that e.g. 31 May does not skip April.
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));

        return view('admin.dashboard', [
            'totalUsers' => $totalUsers,
            'totalAdmins' => $totalAdmins,
            'totalCustomers' => $totalUsers - $totalAdmins,
            'newUsersThisMonth' => $newUsersThisMonth,

            'totalProducts' => $totalProducts,
            'activeProducts' => Product::where('is_active', true)->count(),
            'inventoryValue' => (float) Product::sum(DB::raw('price * stock_quantity')),
            'unitsInStock' => (int) Product::sum('stock_quantity'),
            'outOfStock' => $outOfStock,
            'lowStock' => $lowStock,
            'inStock' => $totalProducts - $outOfStock - $lowStock,

            'totalCategories' => Category::count(),
            'totalTags' => Tag::count(),
            'topCategories' => Category::withCount('products')
                ->orderByDesc('products_count')
                ->orderBy('category_name')
                ->take(6)
                ->get(),

            'restockProducts' => Product::with('category')
                ->needsRestock()
                ->orderBy('stock_quantity')
                ->take(6)
                ->get(),
            'recentProducts' => Product::with('category')->latest()->take(5)->get(),
            'recentUsers' => User::with('role')->latest()->take(5)->get(),

            'trendLabels' => $months->map(fn ($month) => $month->format('M Y'))->values(),
            'trendData' => $months->map(fn ($month) => User::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count())->values(),
        ]);
    }
}
