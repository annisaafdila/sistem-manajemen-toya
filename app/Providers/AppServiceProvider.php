<?php

namespace App\Providers;

use App\Models\Order;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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
        Paginator::defaultView('vendor.pagination.toya');

        View::composer('*', function ($view) {
            try {
                if (Schema::hasTable('orders')) {
                    $pendingOrdersCount = Auth::check()
                        ? Order::where('status', 'menunggu_konfirmasi')->count()
                        : 0;
                    $view->with('pendingOrdersCount', $pendingOrdersCount);
                }
            } catch (\Throwable) {
                $view->with('pendingOrdersCount', 0);
            }
        });
    }
}
