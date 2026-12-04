<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $todayAttendance = $user->attendances()->whereDate('date', today())->first();
        $recentAttendances = $user->attendances()
            ->orderByDesc('date')
            ->limit(14)
            ->get();

        return view('attendance.index', [
            'user' => $user,
            'todayAttendance' => $todayAttendance,
            'recentAttendances' => $recentAttendances,
            'windows' => [
                'check_in_start' => Setting::getValue('check_in_start', '06:00'),
                'check_in_end' => Setting::getValue('check_in_end', '08:30'),
                'late_after' => Setting::getValue('late_after', '07:15'),
                'check_out_start' => Setting::getValue('check_out_start', '13:30'),
                'check_out_end' => Setting::getValue('check_out_end', '17:30'),
            ],
        ]);
    }

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_payload' => ['required', 'string', 'max:2048'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->attendanceService->processGateScan(
            $request->user(),
            $validated['qr_payload'],
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null,
        );

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'type' => $result['type'] ?? null,
            'attendance' => isset($result['attendance']) ? [
                'check_in_at' => $result['attendance']->check_in_at?->format('H:i:s'),
                'check_out_at' => $result['attendance']->check_out_at?->format('H:i:s'),
                'scan_count' => $result['attendance']->scan_count,
                'status' => $result['attendance']->status->label(),
                'is_valid' => $result['attendance']->is_valid,
            ] : null,
        ], $result['success'] ? 200 : 422);
    }
}
