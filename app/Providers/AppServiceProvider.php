<?php

namespace App\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * View Composer: Truyền dữ liệu thông báo vào layout app.blade.php
     * để hiển thị chuông thông báo trên Navbar.
     *
     * Cách hoạt động:
     * - Chỉ chạy 1 query duy nhất cho TẤT CẢ các trang dùng layout 'layouts.app'.
     * - Truyền $unreadNotificationsCount (số badge) và $latestNotifications (5 cái mới nhất).
     * - Tránh N+1 query vì không query trực tiếp trong Blade.
     *
     * @return void
     */
    public function boot()
    {
        // ── VIEW COMPOSER: Thông báo cho Navbar ──
        View::composer('layouts.app', function ($view) {
            if (Auth::check()) {
                $userId = Auth::id();

                // Đếm thông báo chưa đọc (read_at IS NULL)
                $unreadNotificationsCount = Notification::where('user_id', $userId)
                    ->whereNull('read_at')
                    ->count();

                // 5 thông báo mới nhất (bất kể đã đọc hay chưa)
                $latestNotifications = Notification::where('user_id', $userId)
                    ->orderBy('created_at', 'desc')
                    ->take(5)
                    ->get();

                $view->with([
                    'unreadNotificationsCount' => $unreadNotificationsCount,
                    'latestNotifications'      => $latestNotifications,
                ]);
            } else {
                $view->with([
                    'unreadNotificationsCount' => 0,
                    'latestNotifications'      => collect(),
                ]);
            }
        });
    }
}
