<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load([
            'workRoom.building',
            'schedules.room.building',
            'todayAttendance',
            'activeRoomActivity.room.building',
        ]);

        $todayDay = (int) now()->dayOfWeekIso;
        $nowTime = now()->format('H:i:s');

        $todaySchedules = $user->schedules
            ->where('day_of_week', $todayDay)
            ->values();

        $currentSchedule = $todaySchedules->first(
            fn (Schedule $schedule): bool => $schedule->start_time <= $nowTime && $schedule->end_time >= $nowTime
        );

        $schedulesByDay = $user->schedules->groupBy('day_of_week');

        return view('home', [
            'user' => $user,
            'todaySchedules' => $todaySchedules,
            'currentSchedule' => $currentSchedule,
            'schedulesByDay' => $schedulesByDay,
            'schoolName' => Setting::getValue('school_name', 'Absensi Warga Sekolah'),
        ]);
    }
}
