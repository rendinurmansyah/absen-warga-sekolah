<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentType;
use App\Enums\SchoolUnit;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\EarlyCheckoutRequest;
use App\Models\LeaveReport;
use App\Models\OutOfSchoolPermit;
use App\Models\RoomActivity;
use App\Models\User;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(private ExcelExportService $excelExportService) {}

    public function index(Request $request): View
    {
        $startDate = $request->string('start_date')->toString() ?: today()->subDays(6)->toDateString();
        $endDate = $request->string('end_date')->toString() ?: today()->toDateString();
        $userId = $request->integer('user_id') ?: null;
        $unitFilter = SchoolUnit::tryFrom($request->string('unit')->toString())?->value;

        $users = User::query()
            ->where('is_active', true)
            ->when($unitFilter, fn ($q) => $q->where('unit', $unitFilter))
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'role', 'employment_type', 'unit']);
        $selectedUser = $userId ? $users->firstWhere('id', $userId) : null;

        $todayDow = today()->dayOfWeekIso;
        $totalGuruStaff = User::query()
            ->whereIn('role', [UserRole::Guru->value, UserRole::Staff->value])
            ->where('is_active', true)
            ->count();

        $regularRequiredCount = User::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->where('role', UserRole::Staff->value)
                    ->orWhere(function ($sub): void {
                        $sub->where('role', UserRole::Guru->value)
                            ->where('employment_type', EmploymentType::Tetap->value);
                    });
            })
            ->count();

        $gttRequiredTodayCount = User::query()
            ->where('is_active', true)
            ->where('role', UserRole::Guru->value)
            ->where('employment_type', EmploymentType::TidakTetap->value)
            ->where(function ($q) use ($todayDow): void {
                $q->whereHas('schedules', fn ($sq) => $sq->where('day_of_week', $todayDow))
                    ->orWhereHas('todaySpecialAttendanceGrant')
                    ->orWhereHas('attendances', fn ($aq) => $aq->whereDate('date', today()))
                    ->orWhereHas('leaveReports', fn ($lq) => $lq->whereDate('date', today()));
            })
            ->count();

        $todayRequiredCount = $regularRequiredCount + $gttRequiredTodayCount;

        $todayAttendances = Attendance::query()->whereDate('date', today())->get();
        $todayPresent = $todayAttendances->count();
        $todayValid = $todayAttendances->where('is_valid', true)->count();
        $todayLate = $todayAttendances->where('is_late', true)->count();
        $todayLeave = LeaveReport::query()->whereDate('date', today())->count();
        $activeInRooms = RoomActivity::query()->where('status', 'active')->count();

        $coveredGuruStaffIds = Attendance::query()
            ->whereDate('date', today())
            ->whereHas('user', fn ($q) => $q->whereIn('role', [UserRole::Guru->value, UserRole::Staff->value]))
            ->pluck('user_id')
            ->merge(
                LeaveReport::query()
                    ->whereDate('date', today())
                    ->whereHas('user', fn ($q) => $q->whereIn('role', [UserRole::Guru->value, UserRole::Staff->value]))
                    ->pluck('user_id')
            )
            ->unique()
            ->count();

        // Chart 1: Kehadiran 7 hari terakhir (mengikuti filter user bila dipilih)
        $chartDates = collect(range(6, 0))->map(fn (int $days): string => today()->subDays($days)->toDateString());
        $dailyCounts = Attendance::query()
            ->select('date', DB::raw('COUNT(*) as total'), DB::raw('SUM(CASE WHEN is_late = 1 THEN 1 ELSE 0 END) as late_total'), DB::raw('SUM(CASE WHEN is_valid = 1 THEN 1 ELSE 0 END) as valid_total'))
            ->whereDate('date', '>=', $chartDates->first())
            ->whereDate('date', '<=', $chartDates->last())
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unitFilter, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unitFilter)))
            ->groupBy('date')
            ->get()
            ->keyBy(fn ($r) => $r->date->toDateString());

        $dailyChart = [
            'labels' => $chartDates->map(fn (string $d): string => date('d M', strtotime($d)))->values(),
            'present' => $chartDates->map(fn (string $d): int => (int) ($dailyCounts->get($d)?->total ?? 0))->values(),
            'valid' => $chartDates->map(fn (string $d): int => (int) ($dailyCounts->get($d)?->valid_total ?? 0))->values(),
            'late' => $chartDates->map(fn (string $d): int => (int) ($dailyCounts->get($d)?->late_total ?? 0))->values(),
        ];

        // Chart 2: Distribusi ruangan paling aktif pada rentang filter
        $roomUsage = RoomActivity::query()
            ->select('room_id', DB::raw('COUNT(*) as visit_count'))
            ->with('room')
            ->whereBetween('entered_at', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unitFilter, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unitFilter)))
            ->groupBy('room_id')
            ->orderByDesc('visit_count')
            ->limit(6)
            ->get();

        $roomChart = [
            'labels' => $roomUsage->map(fn ($r): string => $r->room?->name ?? 'Ruangan')->values(),
            'counts' => $roomUsage->map(fn ($r): int => (int) $r->visit_count)->values(),
        ];

        $attendances = Attendance::query()
            ->with('user')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unitFilter, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unitFilter)))
            ->orderByDesc('date')
            ->orderByDesc('check_in_at')
            ->limit(100)
            ->get();

        $roomActivities = RoomActivity::query()
            ->with(['user', 'room.building'])
            ->whereBetween('entered_at', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unitFilter, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unitFilter)))
            ->orderByDesc('entered_at')
            ->limit(100)
            ->get();

        $leaveReports = LeaveReport::query()
            ->with('user')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unitFilter, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unitFilter)))
            ->orderByDesc('date')
            ->limit(50)
            ->get();

        $outPermits = OutOfSchoolPermit::query()
            ->with('user')
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($unitFilter, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('unit', $unitFilter)))
            ->orderByDesc('departed_at')
            ->limit(50)
            ->get();

        return view('reports.index', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'userId' => $userId,
            'unitFilter' => $unitFilter,
            'units' => SchoolUnit::cases(),
            'users' => $users,
            'selectedUser' => $selectedUser,
            'filteredSummary' => [
                'present' => $attendances->count(),
                'valid' => $attendances->where('is_valid', true)->count(),
                'late' => $attendances->where('is_late', true)->count(),
                'room_sessions' => $roomActivities->count(),
                'leaves' => $leaveReports->count(),
                'out_permits' => $outPermits->count(),
            ],
            'stats' => [
                'total_guru_staff' => $totalGuruStaff,
                'today_required' => $todayRequiredCount,
                'today_present' => $todayPresent,
                'today_valid' => $todayValid,
                'today_late' => $todayLate,
                'today_leave' => $todayLeave,
                'active_in_rooms' => $activeInRooms,
                'today_absent' => max(0, $todayRequiredCount - $coveredGuruStaffIds),
            ],
            'dailyChart' => $dailyChart,
            'roomChart' => $roomChart,
            'attendances' => $attendances,
            'roomActivities' => $roomActivities,
            'leaveReports' => $leaveReports,
            'outPermits' => $outPermits,
            'earlyCheckoutApprovals' => EarlyCheckoutRequest::forApprovalBoard(),
            'statusCases' => AttendanceStatus::cases(),
        ]);
    }

    public function exportExcel(Request $request): Response
    {
        $startDate = $request->string('start_date')->toString() ?: today()->startOfMonth()->toDateString();
        $endDate = $request->string('end_date')->toString() ?: today()->toDateString();
        $userId = $request->integer('user_id') ?: null;
        $unitFilter = SchoolUnit::tryFrom($request->string('unit')->toString())?->value;

        return $this->excelExportService->downloadRecap($startDate, $endDate, $userId, $unitFilter);
    }
}
