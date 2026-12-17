<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\EarlyCheckoutRequest;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\SpecialAttendanceGrant;
use App\Models\User;
use App\Services\CsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AcademicAssignmentController extends Controller
{
    public function __construct(private CsvImportService $csvImportService) {}

    public function index(Request $request): View
    {
        $gurus = User::query()
            ->where('role', UserRole::Guru->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $staffs = User::query()
            ->with('workRoom.building')
            ->where('role', UserRole::Staff->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $rooms = Room::query()
            ->with('building')
            ->where('is_active', true)
            ->orderBy('building_id')
            ->orderBy('floor')
            ->orderBy('code')
            ->get();

        $selectedGuruId = $request->integer('guru_id') ?: null;

        $todayDow = today()->dayOfWeekIso;
        $gttUsers = User::query()
            ->with([
                'schedules' => fn ($q) => $q->where('day_of_week', $todayDow)->orderBy('start_time'),
                'todaySpecialAttendanceGrant.grantedBy',
            ])
            ->where('role', UserRole::Guru->value)
            ->where('employment_type', EmploymentType::TidakTetap->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $schedules = Schedule::query()
            ->with(['user', 'room.building'])
            ->when($selectedGuruId, fn ($q) => $q->where('user_id', $selectedGuruId))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return view('assignments.index', [
            'gurus' => $gurus,
            'gttUsers' => $gttUsers,
            'staffs' => $staffs,
            'rooms' => $rooms,
            'schedules' => $schedules,
            'selectedGuruId' => $selectedGuruId,
            'earlyCheckoutApprovals' => EarlyCheckoutRequest::forApprovalBoard(),
        ]);
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'room_id' => ['required', 'exists:rooms,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'subject_name' => ['required', 'string', 'max:120'],
            'class_name' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        Schedule::create([
            ...$validated,
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
        ]);

        return back()->with('success', 'Jadwal pelajaran guru berhasil ditambahkan.');
    }

    public function destroySchedule(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }

    public function importSchedules(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'replace_existing' => ['nullable', 'boolean'],
        ]);

        $result = $this->csvImportService->importSchedules(
            $request->file('csv_file'),
            $request->boolean('replace_existing')
        );

        return back()->with('import_result', [
            'title' => 'Import Jadwal Mengajar Guru',
            ...$result,
        ]);
    }

    public function downloadScheduleCsvTemplate(): Response
    {
        return response($this->csvImportService->scheduleTemplateCsv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-jadwal-guru.csv"',
        ]);
    }

    public function updateStaffWorkroom(Request $request, User $user): RedirectResponse
    {
        if ($user->role !== UserRole::Staff) {
            return back()->withErrors(['work_room_id' => 'Penempatan ruangan kerja khusus untuk akun Staff.']);
        }

        $validated = $request->validate([
            'work_room_id' => ['nullable', 'exists:rooms,id'],
            'work_shift' => ['nullable', 'string', 'max:120'],
        ]);

        $user->update([
            'work_room_id' => $validated['work_room_id'] ?? null,
            'work_shift' => $validated['work_shift'] ?? null,
        ]);

        return back()->with('success', "Ruangan kerja untuk {$user->name} berhasil diperbarui.");
    }

    public function toggleSpecialAttendance(Request $request, User $user): RedirectResponse
    {
        if (! $user->isGuruTidakTetap()) {
            return back()->withErrors([
                'special_attendance' => 'Absen khusus non-jadwal hanya berlaku untuk akun Guru Tidak Tetap (GTT).',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $existing = SpecialAttendanceGrant::query()
            ->where('user_id', $user->id)
            ->whereDate('date', today())
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('success', "Izin absen khusus hari ini untuk {$user->name} dinonaktifkan.");
        }

        SpecialAttendanceGrant::create([
            'user_id' => $user->id,
            'date' => today()->toDateString(),
            'granted_by' => $request->user()?->id,
            'reason' => trim((string) ($validated['reason'] ?? '')) ?: 'Penugasan Khusus / Non-Jadwal',
        ]);

        return back()->with('success', "Absen khusus hari ini untuk {$user->name} telah diaktifkan.");
    }

    public function bulkSpecialAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $gttUsers = User::query()
            ->whereIn('id', $validated['user_ids'])
            ->where('role', UserRole::Guru->value)
            ->where('employment_type', EmploymentType::TidakTetap->value)
            ->where('is_active', true)
            ->get();

        if ($gttUsers->isEmpty()) {
            return back()->withErrors([
                'special_attendance' => 'Pilih minimal satu Guru Tidak Tetap (GTT) yang aktif.',
            ]);
        }

        if ($validated['action'] === 'deactivate') {
            $removed = SpecialAttendanceGrant::query()
                ->whereIn('user_id', $gttUsers->pluck('id'))
                ->whereDate('date', today())
                ->delete();

            return back()->with('success', "Absen khusus hari ini dinonaktifkan untuk {$removed} Guru Tidak Tetap (GTT).");
        }

        $reason = trim((string) ($validated['reason'] ?? '')) ?: 'Penugasan Khusus / Non-Jadwal';
        $today = today()->toDateString();
        $grantedBy = $request->user()?->id;

        foreach ($gttUsers as $gtt) {
            SpecialAttendanceGrant::query()->updateOrCreate(
                ['user_id' => $gtt->id, 'date' => $today],
                ['granted_by' => $grantedBy, 'reason' => $reason]
            );
        }

        return back()->with('success', "Absen khusus hari ini diaktifkan untuk {$gttUsers->count()} Guru Tidak Tetap (GTT).");
    }
}
