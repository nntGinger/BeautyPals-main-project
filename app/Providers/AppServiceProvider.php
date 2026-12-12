<?php

namespace App\Providers;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
        ResetPassword::toMailUsing(function (User $user, string $token): MailMessage {
            $path = route('password.reset', ['token' => $token, 'email' => $user->email], absolute: false);
            $expires = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Đặt lại mật khẩu BeautyPals')
                ->greeting('Xin chào '.$user->name.',')
                ->line('BeautyPals đã nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.')
                ->action('Đặt lại mật khẩu', rtrim(config('app.url'), '/').$path)
                ->line("Liên kết này có hiệu lực trong {$expires} phút.")
                ->line('Nếu bạn không yêu cầu đặt lại mật khẩu, bạn có thể bỏ qua email này.');
        });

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
                    $navCartItemCount = (int) CartItem::query()
                        ->whereHas('cart', fn ($query) => $query->where('user_id', $user->id))
                        ->sum('qty');

                    if (Schema::hasTable('wishlists')) {
                        $navWishlistCount = (int) DB::table('wishlists')
                            ->where('user_id', $user->id)
                            ->count();
                    }
                }
            }

            $navCategories = Schema::hasTable('categories')
                ? Category::query()
                    ->whereNull('parent_id')
                    ->with(['children' => fn ($query) => $query->orderBy('id')])
                    ->orderBy('id')
                    ->get(['id', 'name', 'slug', 'parent_id'])
                : collect();

            $view->with([
                'navUnreadNotifications' => $navUnreadNotifications,
                'navCartItemCount' => $navCartItemCount,
                'navWishlistCount' => $navWishlistCount,
                'navCategories' => $navCategories,
            ]);
        });
    }
}
