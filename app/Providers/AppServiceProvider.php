<?php

namespace App\Providers;

use App\Models\RoomActivity;
use App\Models\Setting;
use App\Services\WebPushService;
use Illuminate\Support\Facades\Auth;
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
        View::composer(['layouts.app', 'auth.qr-login', 'install', 'admin.settings'], function ($view): void {
            $user = Auth::user();
            $activeRoomActivity = null;
            $vapidPublicKey = null;

            if ($user && $view->name() === 'layouts.app') {
                $activeRoomActivity = RoomActivity::query()
                    ->with('room.building')
                    ->where('user_id', $user->id)
                    ->where('status', 'active')
                    ->latest('entered_at')
                    ->first();

                try {
                    $vapidPublicKey = app(WebPushService::class)->publicKey();
                } catch (\Throwable) {
                    $vapidPublicKey = null;
                }
            }

            $view->with('globalActiveActivity', $activeRoomActivity);
            $view->with('globalVapidPublicKey', $vapidPublicKey);
            $view->with('globalSchoolName', Setting::getValue('school_name', 'SMA Negeri Nusantara 1'));
            $view->with('globalAppName', Setting::appName());
            $view->with('globalAppIconUrl', Setting::appIconUrl());
        });
    }
}
