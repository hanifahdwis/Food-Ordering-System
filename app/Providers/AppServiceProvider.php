<?php

namespace App\Providers;

use App\Models\DiningTable;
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
        // Dining tables for the dropdown in the checkout modal (needed on every public page)
        View::composer('public.partials.checkout-modal', function ($view) {
            $view->with('tables', DiningTable::all()->sortBy(fn ($table) => (int) $table->table_name)->values());
        });
    }
}