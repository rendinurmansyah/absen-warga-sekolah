<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\RoomActivity;
use App\Models\Schedule;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class MapSimulationController extends Controller
{
    public function index(): View
    {
        $buildings = Building::query()
            ->with(['rooms' => fn ($q) => $q->where('is_active', true)->orderBy('floor')->orderBy('code')])
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->map(function (Building $building): array {
                return [
                    'id' => $building->id,
                    'code' => $building->code,
                    'name' => $building->name,
                    'description' => $building->description,
                    'floors' => $building->floors,
                    'iso_x' => $building->iso_x,
                    'iso_y' => $building->iso_y,
                    'iso_w' => $building->iso_w,
                    'iso_h' => $building->iso_h,
                    'color' => $building->color,
                    'map_image' => $building->map_image ? asset('storage/'.$building->map_image) : null,
                    'rooms' => $building->rooms->map(fn ($r): array => [
                        'id' => $r->id,
                        'building_id' => $r->building_id,
                        'floor' => $r->floor,
                        'code' => $r->code,
                        'name' => $r->name,
                        'type' => $r->type,
                        'iso_x' => $r->iso_x,
                        'iso_y' => $r->iso_y,
                        'iso_w' => $r->iso_w,
                        'iso_h' => $r->iso_h,
                        'color' => $r->color,
                        'props' => $r->resolvedProps(),
                        'radius_meters' => $r->radius_meters,
                    ])->values()->all(),
                ];
            })
            ->values();

        return view('map.index', [
            'buildings' => $buildings,
            'schoolName' => Setting::getValue('school_name', 'SMA Negeri Nusantara 1'),
            'initialLiveData' => $this->buildLivePayload(),
            'referenceFloorplanUrl' => file_exists(public_path('images/denah-sekolah.png'))
                ? asset('images/denah-sekolah.png')
                : null,
        ]);
    }

    public function liveData(): JsonResponse
    {
        return response()->json($this->buildLivePayload());
    }

    /**
     * @return array<string, mixed>
     */
    private function buildLivePayload(): array
    {
        $todayDay = (int) now()->dayOfWeekIso;
        $nowTime = now()->format('H:i:s');

        $activities = RoomActivity::query()
            ->with(['user.workRoom', 'room.building'])
            ->where('status', 'active')
            ->orderBy('entered_at')
            ->get();

        $userIds = $activities->pluck('user_id')->unique()->all();
        $schedules = Schedule::query()
            ->whereIn('user_id', $userIds)
            ->where('day_of_week', $todayDay)
            ->get()
            ->groupBy('user_id');

        $avatars = $activities->map(function (RoomActivity $act) use ($schedules, $nowTime): array {
            $userSchedules = $schedules->get($act->user_id, collect());
            $currentSchedule = $userSchedules->first(
                fn (Schedule $s): bool => $s->start_time <= $nowTime && $s->end_time >= $nowTime
            );

            $activityNote = $currentSchedule
                ? "{$currentSchedule->subject_name} ({$currentSchedule->class_name})"
                : ($act->user?->workRoom?->id === $act->room_id
                    ? 'Bertugas di Ruangan Kerja'
                    : ($act->user?->position ?? 'Sedang di ruangan'));

            return [
                'activity_id' => $act->id,
                'user_id' => $act->user_id,
                'name' => $act->user?->name ?? 'Warga Sekolah',
                'role' => $act->user?->role?->value ?? 'guru',
                'role_label' => $act->user?->role?->label() ?? 'Guru',
                'avatar_url' => $act->user?->avatar_url,
                'activity_note' => $activityNote,
                'room_id' => $act->room_id,
                'room_code' => $act->room?->code,
                'room_name' => $act->room?->name,
                'building_id' => $act->room?->building_id,
                'floor' => $act->room?->floor ?? 1,
                'entered_at_iso' => $act->entered_at?->toIso8601String(),
                'entered_at_human' => $act->entered_at?->format('H:i'),
                'elapsed_seconds' => max(0, (int) $act->entered_at?->diffInSeconds(now())),
                'gps_status' => $act->last_gps_status?->value ?? 'unknown',
                'gps_label' => $act->last_gps_status?->label() ?? 'Menunggu GPS',
                'distance_meters' => $act->last_distance_meters,
                'last_gps_at' => $act->last_gps_at?->format('H:i:s'),
            ];
        })->values()->all();

        $buildingCounts = collect($avatars)->groupBy('building_id')->map->count();
        $roomCounts = collect($avatars)->groupBy('room_id')->map->count();

        return [
            'updated_at' => now()->format('H:i:s'),
            'total_active' => count($avatars),
            'valid_gps_count' => collect($avatars)->where('gps_status', 'valid')->count(),
            'alert_gps_count' => collect($avatars)->where('gps_status', 'out_of_range')->count(),
            'building_counts' => $buildingCounts,
            'room_counts' => $roomCounts,
            'avatars' => $avatars,
        ];
    }
}
