<?php

namespace App\Providers;

use App\Models\RoomActivity;
use App\Models\Setting;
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
        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();
            $activeRoomActivity = null;

            if ($user) {
                $activeRoomActivity = RoomActivity::query()
                    ->with('room.building')
                    ->where('user_id', $user->id)
                    ->where('status', 'active')
                    ->latest('entered_at')
                    ->first();
            }

            $view->with('globalActiveActivity', $activeRoomActivity);
            $view->with('globalSchoolName', Setting::getValue('school_name', 'SMA Negeri Nusantara 1'));
        });
    }
}
