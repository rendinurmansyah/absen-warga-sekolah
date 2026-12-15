<?php

namespace App\Http\Controllers;

use App\Models\OutOfSchoolPermit;
use App\Services\AttendanceService;
use App\Services\QrTokenService;
use App\Services\RoomActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomScanController extends Controller
{
    public function __construct(
        private RoomActivityService $roomActivityService,
        private QrTokenService $qrTokenService,
        private AttendanceService $attendanceService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load([
            'activeRoomActivity.room.building',
            'workRoom.building',
            'todayAttendance',
        ]);

        $todayActivities = $user->roomActivities()
            ->with('room.building')
            ->whereDate('entered_at', today())
            ->orderByDesc('entered_at')
            ->get();

        return view('rooms.scan', [
            'user' => $user,
            'activeActivity' => $user->activeRoomActivity,
            'todayAttendance' => $user->todayAttendance,
            'todayActivities' => $todayActivities,
        ]);
    }

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_payload' => ['required', 'string', 'max:2048'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($this->qrTokenService->isValidOutPermitQr($validated['qr_payload'])) {
            $permitResult = $this->attendanceService->processOutPermitScan(
                $request->user(),
                $validated['qr_payload'],
                OutOfSchoolPermit::TypePembelajaranLuar,
                null,
                isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                isset($validated['longitude']) ? (float) $validated['longitude'] : null,
                null,
                isset($validated['accuracy']) ? (float) $validated['accuracy'] : null,
            );

            return response()->json([
                'success' => $permitResult['success'],
                'message' => $permitResult['message'],
                'action' => $permitResult['type'] ?? null,
                'activity' => null,
            ], $permitResult['success'] ? 200 : 422);
        }

        $result = $this->roomActivityService->processRoomScan(
            $request->user(),
            $validated['qr_payload'],
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            isset($validated['accuracy']) ? (float) $validated['accuracy'] : null,
            $request->ip(),
        );

        $activity = $result['activity'] ?? null;

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'action' => $result['action'] ?? null,
            'activity' => $activity ? [
                'id' => $activity->id,
                'room_name' => $activity->room?->name,
                'room_code' => $activity->room?->code,
                'building_name' => $activity->room?->building?->name,
                'floor' => $activity->room?->floor,
                'entered_at_iso' => $activity->entered_at?->toIso8601String(),
                'entered_at_human' => $activity->entered_at?->format('H:i:s'),
                'exited_at_human' => $activity->exited_at?->format('H:i:s'),
                'exit_lat' => $activity->exit_lat,
                'exit_lng' => $activity->exit_lng,
                'status' => $activity->status,
                'gps_status' => $activity->last_gps_status?->value,
                'gps_label' => $activity->last_gps_status?->label(),
                'distance_meters' => $activity->last_distance_meters,
                'last_gps_at' => $activity->last_gps_at?->format('H:i:s'),
                'wifi_verified' => (bool) $activity->wifi_verified,
            ] : null,
        ], $result['success'] ? 200 : 422);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        $activity = $this->roomActivityService->updateHeartbeat(
            $request->user(),
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            isset($validated['accuracy']) ? (float) $validated['accuracy'] : null,
            $request->ip(),
        );

        if (! $activity) {
            return response()->json([
                'success' => false,
                'active' => false,
                'message' => 'Tidak ada sesi ruangan aktif.',
            ]);
        }

        return response()->json([
            'success' => true,
            'active' => true,
            'gps_status' => $activity->last_gps_status?->value,
            'gps_label' => $activity->last_gps_status?->label(),
            'distance_meters' => $activity->last_distance_meters,
            'last_gps_at' => $activity->last_gps_at?->format('H:i:s'),
            'wifi_verified' => (bool) $activity->wifi_verified,
        ]);
    }
}
