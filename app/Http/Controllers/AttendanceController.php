<?php

namespace App\Http\Controllers;

use App\Models\OutOfSchoolPermit;
use App\Models\Setting;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

        $activeOutPermit = $user->outOfSchoolPermits()
            ->where('status', 'active')
            ->latest('departed_at')
            ->first();

        $todayOutPermits = $user->outOfSchoolPermits()
            ->whereDate('date', today())
            ->orderByDesc('departed_at')
            ->get();

        return view('attendance.index', [
            'user' => $user,
            'todayAttendance' => $todayAttendance,
            'recentAttendances' => $recentAttendances,
            'activeOutPermit' => $activeOutPermit,
            'todayOutPermits' => $todayOutPermits,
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
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'permit_type' => ['nullable', Rule::in([OutOfSchoolPermit::TypeIzinKeluar, OutOfSchoolPermit::TypePembelajaranLuar])],
            'permit_note' => ['nullable', 'string', 'max:200'],
        ]);

        $result = $this->attendanceService->processGateScan(
            $request->user(),
            $validated['qr_payload'],
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            null,
            $validated['permit_type'] ?? OutOfSchoolPermit::TypePembelajaranLuar,
            $validated['permit_note'] ?? null,
            isset($validated['accuracy']) ? (float) $validated['accuracy'] : null,
        );

        $permit = $result['out_permit'] ?? null;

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
            'out_permit' => $permit ? [
                'id' => $permit->id,
                'type_label' => $permit->typeLabel(),
                'permit_type' => $permit->permit_type,
                'destination_or_note' => $permit->destination_or_note,
                'departed_at' => $permit->departed_at?->format('H:i:s'),
                'returned_at' => $permit->returned_at?->format('H:i:s'),
                'status' => $permit->status,
            ] : null,
        ], $result['success'] ? 200 : 422);
    }
}
