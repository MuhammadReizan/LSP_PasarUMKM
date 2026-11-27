<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CartService::class);
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        Paginator::defaultView('components.pagination');

        // jumlah item keranjang tersedia di semua layout publik
        View::composer('components.layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('cartCount', $user && $user->isBuyer() && $user->isApproved()
                ? app(CartService::class)->count()
                : 0);
        });
    }
}
