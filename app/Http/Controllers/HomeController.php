<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
            'activeOutOfSchoolPermit',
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

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'address' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        $photoPath = $user->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('user-photos', 'public');
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'address' => $validated['address'] ?? null,
            'photo_path' => $photoPath,
        ]);

        return back()->with('success', 'Profil dan foto Anda berhasil diperbarui.');
    }
}
