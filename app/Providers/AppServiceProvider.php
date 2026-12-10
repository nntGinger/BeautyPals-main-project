<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewContract;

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
        Gate::before(
            fn (User $user) => $user->isLocked() ? false : null,
        );

        View::composer('layouts.app', function (ViewContract $view): void {
            $user = auth()->user();
            $navUnreadNotifications = 0;
            $navCartItemCount = 0;
            $navWishlistCount = 0;

            if ($user instanceof User) {
                $navUnreadNotifications = $user->userNotifications()
                    ->whereNull('read_at')
                    ->count();

                if ($user->isCustomer()) {
                    $navWishlistCount = $user->wishlistProducts()->count();
                    $navCartItemCount = (int) CartItem::query()
                        ->whereHas('cart', fn ($query) => $query->where('user_id', $user->id))
                        ->sum('qty');
                }
            }

            $view->with([
                'navUnreadNotifications' => $navUnreadNotifications,
                'navCartItemCount' => $navCartItemCount,
                'navWishlistCount' => $navWishlistCount,
            ]);
        });
    }
}
