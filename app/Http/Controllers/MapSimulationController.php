<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Building;
use App\Models\LeaveReport;
use App\Models\OutOfSchoolPermit;
use App\Models\RoomActivity;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\User;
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

            $gpsAgeSeconds = $act->last_gps_at
                ? max(0, (int) $act->last_gps_at->diffInSeconds(now()))
                : null;

            if ($gpsAgeSeconds === null) {
                $signalFreshness = 'stale';
                $signalFreshnessLabel = 'Belum ada ping GPS';
            } elseif ($gpsAgeSeconds <= 60) {
                $signalFreshness = 'live';
                $signalFreshnessLabel = 'Live';
            } elseif ($gpsAgeSeconds <= 900) {
                $mins = max(1, (int) floor($gpsAgeSeconds / 60));
                $signalFreshness = 'standby';
                $signalFreshnessLabel = "Standby ({$mins}m lalu)";
            } else {
                $mins = max(1, (int) floor($gpsAgeSeconds / 60));
                $signalFreshness = 'stale';
                $signalFreshnessLabel = "Perlu Update ({$mins}m lalu)";
            }

            return [
                'activity_id' => $act->id,
                'user_id' => $act->user_id,
                'name' => $act->user?->name ?? 'Warga Sekolah',
                'role' => $act->user?->role?->value ?? 'guru',
                'role_label' => $act->user?->role?->label() ?? 'Guru',
                'unit_label' => $act->user?->unit?->label(),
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
                'gps_age_seconds' => $gpsAgeSeconds,
                'signal_freshness' => $signalFreshness,
                'signal_freshness_label' => $signalFreshnessLabel,
                'wifi_verified' => (bool) $act->wifi_verified,
            ];
        })->values()->all();

        $buildingCounts = collect($avatars)->groupBy('building_id')->map->count();
        $roomCounts = collect($avatars)->groupBy('room_id')->map->count();
        $avatarsByUserId = collect($avatars)->keyBy('user_id');

        $todayAttendances = Attendance::query()
            ->whereDate('date', today())
            ->get()
            ->keyBy('user_id');

        $todayLeaves = LeaveReport::query()
            ->whereDate('date', today())
            ->get()
            ->keyBy('user_id');

        $activePermits = OutOfSchoolPermit::query()
            ->where('status', 'active')
            ->latest('departed_at')
            ->get()
            ->keyBy('user_id');

        $members = User::query()
            ->with('workRoom.building')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (User $member) use ($avatarsByUserId, $todayAttendances, $todayLeaves, $activePermits): array {
                $activeAvatar = $avatarsByUserId->get($member->id);
                $attendance = $todayAttendances->get($member->id);
                $leave = $todayLeaves->get($member->id);
                $permit = $activePermits->get($member->id);

                if ($activeAvatar) {
                    $presenceStatus = 'in_room';
                    $presenceLabel = ($activeAvatar['room_code'] ?? '').' • '.($activeAvatar['room_name'] ?? 'Di Ruangan');
                } elseif ($permit) {
                    $presenceStatus = 'out_permit';
                    $presenceLabel = $permit->typeLabel().($permit->departed_at ? ' ('.$permit->departed_at->format('H:i').')' : '');
                } elseif ($attendance && $attendance->check_out_at) {
                    $presenceStatus = 'checked_out';
                    $presenceLabel = 'Sudah Pulang ('.$attendance->check_out_at->format('H:i').')';
                } elseif ($attendance && $attendance->check_in_at) {
                    $presenceStatus = 'checked_in';
                    $presenceLabel = 'Hadir '.$attendance->check_in_at->format('H:i').' • Belum scan ruangan';
                } elseif ($leave) {
                    $presenceStatus = 'on_leave';
                    $presenceLabel = 'Izin: '.($leave->type?->label() ?? 'Tidak Masuk');
                } else {
                    $presenceStatus = 'not_present';
                    $presenceLabel = 'Belum absen masuk hari ini';
                }

                return [
                    'user_id' => $member->id,
                    'name' => $member->name,
                    'nip' => $member->nip,
                    'role' => $member->role?->value ?? 'guru',
                    'role_label' => $member->role?->label() ?? 'Guru',
                    'employment_short' => $member->isGuru() ? ($member->isGuruTidakTetap() ? 'GTT' : 'GTY') : null,
                    'unit' => $member->unit?->value,
                    'unit_label' => $member->unit?->label(),
                    'position' => $member->position,
                    'avatar_url' => $member->avatar_url,
                    'presence_status' => $presenceStatus,
                    'presence_label' => $presenceLabel,
                    'activity_id' => $activeAvatar['activity_id'] ?? null,
                    'room_id' => $activeAvatar['room_id'] ?? null,
                    'room_code' => $activeAvatar['room_code'] ?? null,
                    'room_name' => $activeAvatar['room_name'] ?? null,
                    'building_id' => $activeAvatar['building_id'] ?? null,
                    'floor' => $activeAvatar['floor'] ?? null,
                    'gps_status' => $activeAvatar['gps_status'] ?? null,
                    'entered_at_iso' => $activeAvatar['entered_at_iso'] ?? null,
                    'work_room_id' => $member->workRoom?->id,
                    'work_room_code' => $member->workRoom?->code,
                    'work_room_name' => $member->workRoom?->name,
                    'work_building_id' => $member->workRoom?->building_id,
                    'work_floor' => $member->workRoom?->floor,
                ];
            })
            ->values()
            ->all();

        return [
            'updated_at' => now()->format('H:i:s'),
            'total_active' => count($avatars),
            'valid_gps_count' => collect($avatars)->where('gps_status', 'valid')->count(),
            'alert_gps_count' => collect($avatars)->where('gps_status', 'out_of_range')->count(),
            'building_counts' => $buildingCounts,
            'room_counts' => $roomCounts,
            'avatars' => $avatars,
            'members' => $members,
        ];
    }
}
