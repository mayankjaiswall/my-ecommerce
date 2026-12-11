<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            if (! isset($view->getData()['navCategories'])) {
                $view->with('navCategories', Category::where('is_active', true)
                    ->orderBy('category_name')
                    ->get());
            }
        });

        View::composer('layouts.admin', function ($view) {
            $view->with('stockAlertCount', Product::needsRestock()->count())
                ->with('stockAlerts', Product::needsRestock()
                    ->orderBy('stock_quantity')
                    ->take(5)
                    ->get());
        });
    }
}
