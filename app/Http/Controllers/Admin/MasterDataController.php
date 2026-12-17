<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmploymentType;
use App\Enums\SchoolUnit;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Building;
use App\Models\EarlyCheckoutRequest;
use App\Models\LeaveReport;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\Setting;
use App\Models\User;
use App\Services\CsvImportService;
use App\Services\QrTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class MasterDataController extends Controller
{
    public function __construct(
        private QrTokenService $qrTokenService,
        private CsvImportService $csvImportService,
    ) {}

    public function dashboard(): View
    {
        $totalUsers = User::query()->where('is_active', true)->count();
        $totalGuru = User::query()->where('role', UserRole::Guru->value)->where('is_active', true)->count();
        $totalStaff = User::query()->where('role', UserRole::Staff->value)->where('is_active', true)->count();
        $totalRooms = Room::query()->where('is_active', true)->count();
        $totalBuildings = Building::query()->where('is_active', true)->count();

        $todayAttendances = Attendance::query()->with('user')->whereDate('date', today())->get();
        $activeRooms = RoomActivity::query()->with(['user', 'room.building'])->where('status', 'active')->orderByDesc('entered_at')->get();
        $todayLeaves = LeaveReport::query()->with('user')->whereDate('date', today())->get();

        return view('admin.dashboard', [
            'stats' => [
                'total_users' => $totalUsers,
                'total_guru' => $totalGuru,
                'total_staff' => $totalStaff,
                'total_rooms' => $totalRooms,
                'total_buildings' => $totalBuildings,
                'today_present' => $todayAttendances->count(),
                'today_valid' => $todayAttendances->where('is_valid', true)->count(),
                'active_in_rooms' => $activeRooms->count(),
                'today_leaves' => $todayLeaves->count(),
            ],
            'activeRooms' => $activeRooms,
            'todayAttendances' => $todayAttendances->take(8),
            'todayLeaves' => $todayLeaves,
            'earlyCheckoutApprovals' => EarlyCheckoutRequest::forApprovalBoard(),
        ]);
    }

    public function users(Request $request): View
    {
        $roleFilter = $request->string('role')->toString();
        $unitFilter = $request->string('unit')->toString();

        $users = User::query()
            ->with(['workRoom.building', 'todaySpecialAttendanceGrant'])
            ->when($roleFilter !== '', fn ($q) => $q->where('role', $roleFilter))
            ->when($unitFilter !== '', fn ($q) => $q->where('unit', $unitFilter))
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $rooms = Room::query()->with('building')->orderBy('code')->get();

        return view('admin.users', [
            'users' => $users,
            'rooms' => $rooms,
            'roles' => UserRole::cases(),
            'employmentTypes' => EmploymentType::cases(),
            'units' => SchoolUnit::cases(),
            'assignableRoles' => request()->user()?->isAdmin()
                ? UserRole::cases()
                : array_values(array_filter(UserRole::cases(), fn (UserRole $r): bool => $r !== UserRole::Admin)),
            'roleFilter' => $roleFilter,
            'unitFilter' => $unitFilter,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['nullable', 'string', 'max:50', 'unique:users,nip'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'employment_type' => ['nullable', Rule::enum(EmploymentType::class)],
            'unit' => ['nullable', Rule::enum(SchoolUnit::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'address' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'string', 'max:120'],
            'additional_duty' => ['nullable', 'string', 'max:120'],
            'subjects_text' => ['nullable', 'string', 'max:500'],
            'work_room_id' => ['nullable', 'exists:rooms,id'],
            'work_shift' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        if (! $request->user()->isAdmin() && $validated['role'] === UserRole::Admin->value) {
            abort(403, 'Hanya Admin yang dapat membuat akun Admin.');
        }

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('user-photos', 'public')
            : null;

        $subjects = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($validated['subjects_text'] ?? ''))
        )));

        if (! $request->user()->isAdmin() && $validated['role'] === UserRole::Admin->value) {
            abort(403, 'Hanya Admin yang dapat menetapkan role Admin.');
        }

        $employmentType = $validated['role'] === UserRole::Guru->value
            ? ($validated['employment_type'] ?? EmploymentType::Tetap->value)
            : EmploymentType::Tetap->value;

        User::create([
            'nip' => $validated['nip'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'role' => $validated['role'],
            'employment_type' => $employmentType,
            'unit' => $validated['unit'] ?? null,
            'photo_path' => $photoPath,
            'phone' => $validated['phone'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'address' => $validated['address'] ?? null,
            'position' => $validated['position'] ?? null,
            'additional_duty' => $validated['additional_duty'] ?? null,
            'subjects' => $subjects,
            'work_room_id' => $validated['work_room_id'] ?? null,
            'work_shift' => $validated['work_shift'] ?? null,
        ]);

        return back()->with('success', 'Data warga sekolah & QR login terenkripsi otomatis berhasil dibuat.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isAdmin() && $user->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengubah akun Admin.');
        }

        $validated = $request->validate([
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'employment_type' => ['nullable', Rule::enum(EmploymentType::class)],
            'unit' => ['nullable', Rule::enum(SchoolUnit::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'address' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'string', 'max:120'],
            'additional_duty' => ['nullable', 'string', 'max:120'],
            'subjects_text' => ['nullable', 'string', 'max:500'],
            'work_room_id' => ['nullable', 'exists:rooms,id'],
            'work_shift' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        $photoPath = $user->photo_path;
        if ($request->boolean('remove_photo') && $photoPath) {
            Storage::disk('public')->delete($photoPath);
            $photoPath = null;
        }
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('user-photos', 'public');
        }

        $subjects = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($validated['subjects_text'] ?? ''))
        )));

        if (! $request->user()->isAdmin() && $validated['role'] === UserRole::Admin->value) {
            abort(403, 'Hanya Admin yang dapat menetapkan role Admin.');
        }

        $employmentType = $validated['role'] === UserRole::Guru->value
            ? ($validated['employment_type'] ?? ($user->employment_type?->value ?? EmploymentType::Tetap->value))
            : EmploymentType::Tetap->value;

        $user->update([
            'nip' => $validated['nip'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'role' => $validated['role'],
            'employment_type' => $employmentType,
            'unit' => $validated['unit'] ?? null,
            'photo_path' => $photoPath,
            'phone' => $validated['phone'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'address' => $validated['address'] ?? null,
            'position' => $validated['position'] ?? null,
            'additional_duty' => $validated['additional_duty'] ?? null,
            'subjects' => $subjects,
            'work_room_id' => $validated['work_room_id'] ?? null,
            'work_shift' => $validated['work_shift'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Data {$user->name} berhasil diperbarui.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Tidak dapat menghapus akun yang sedang login.']);
        }

        if (! $request->user()->isAdmin() && $user->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat menghapus akun Admin.');
        }

        $user->delete();

        return back()->with('success', 'Data pengguna berhasil dihapus.');
    }

    public function regenerateUserQr(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isAdmin() && $user->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mereset QR akun Admin.');
        }
        $user->update([
            'qr_secret' => Str::random(32),
            'token_version' => ((int) $user->token_version) + 1,
        ]);

        return back()->with('success', "QR Login terenkripsi untuk {$user->name} diperbarui. Kartu lama tidak lagi berlaku.");
    }

    public function rooms(): View
    {
        $buildings = Building::query()->with(['rooms' => fn ($q) => $q->orderBy('floor')->orderBy('code')])->orderBy('code')->get();

        return view('admin.rooms', [
            'buildings' => $buildings,
        ]);
    }

    public function storeBuilding(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:buildings,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'floors' => ['required', 'integer', 'min:1', 'max:10'],
            'iso_x' => ['required', 'integer', 'min:0', 'max:800'],
            'iso_y' => ['required', 'integer', 'min:0', 'max:800'],
            'color' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:500'],
            'map_image' => ['nullable', 'image', 'max:4096'],
        ]);

        $mapImage = $request->hasFile('map_image')
            ? $request->file('map_image')->store('building-maps', 'public')
            : null;

        Building::create([
            ...$validated,
            'color' => $validated['color'] ?: '#2563eb',
            'map_image' => $mapImage,
        ]);

        return back()->with('success', 'Gedung baru berhasil ditambahkan ke Virtual Map Sekolah.');
    }

    public function updateBuilding(Request $request, Building $building): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('buildings', 'code')->ignore($building->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'floors' => ['required', 'integer', 'min:1', 'max:10'],
            'iso_x' => ['required', 'integer', 'min:0', 'max:800'],
            'iso_y' => ['required', 'integer', 'min:0', 'max:800'],
            'color' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:500'],
            'map_image' => ['nullable', 'image', 'max:4096'],
        ]);

        $mapImage = $building->map_image;
        if ($request->hasFile('map_image')) {
            $mapImage = $request->file('map_image')->store('building-maps', 'public');
        }

        $building->update([
            ...$validated,
            'map_image' => $mapImage,
        ]);

        return back()->with('success', "Data {$building->name} berhasil diperbarui.");
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'building_id' => ['required', 'exists:buildings,id'],
            'floor' => ['required', 'integer', 'min:1', 'max:10'],
            'code' => ['required', 'string', 'max:30', 'unique:rooms,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', 'max:30'],
            'iso_x' => ['required', 'integer', 'min:0', 'max:800'],
            'iso_y' => ['required', 'integer', 'min:0', 'max:800'],
            'iso_w' => ['required', 'integer', 'min:60', 'max:400'],
            'iso_h' => ['required', 'integer', 'min:50', 'max:350'],
            'color' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:2', 'max:300'],
        ]);

        Room::create([
            ...$validated,
            'color' => $validated['color'] ?: '#0ea5e9',
        ]);

        return back()->with('success', 'Ruangan & QR statis otomatis berhasil ditambahkan.');
    }

    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'building_id' => ['required', 'exists:buildings,id'],
            'floor' => ['required', 'integer', 'min:1', 'max:10'],
            'code' => ['required', 'string', 'max:30', Rule::unique('rooms', 'code')->ignore($room->id)],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', 'max:30'],
            'iso_x' => ['required', 'integer', 'min:0', 'max:800'],
            'iso_y' => ['required', 'integer', 'min:0', 'max:800'],
            'iso_w' => ['required', 'integer', 'min:60', 'max:400'],
            'iso_h' => ['required', 'integer', 'min:50', 'max:350'],
            'color' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:2', 'max:300'],
        ]);

        $room->update($validated);

        return back()->with('success', "Ruangan {$room->name} berhasil diperbarui.");
    }

    public function destroyRoom(Room $room): RedirectResponse
    {
        $room->delete();

        return back()->with('success', 'Ruangan berhasil dihapus.');
    }

    public function regenerateRoomQr(Room $room): RedirectResponse
    {
        $room->update([
            'qr_token' => 'RM-'.Str::upper(Str::random(16)),
        ]);

        return back()->with('success', "QR Ruangan {$room->name} berhasil diperbarui.");
    }

    public function qrCenter(): View
    {
        $gatePayload = $this->qrTokenService->makeGatePayload();
        $gateQrSvg = $this->qrTokenService->renderSvg($gatePayload, 'w-full h-full');

        $outPermitPayload = $this->qrTokenService->makeOutPermitPayload();
        $outPermitQrSvg = $this->qrTokenService->renderSvg($outPermitPayload, 'w-full h-full');

        $buildings = Building::query()->where('is_active', true)->orderBy('code')->get();

        $rooms = Room::query()->with('building')->where('is_active', true)->orderBy('building_id')->orderBy('floor')->orderBy('code')->get()
            ->map(function (Room $room): array {
                $payload = $this->qrTokenService->makeRoomPayload($room);

                return [
                    'room' => $room,
                    'payload' => $payload,
                    'svg' => $this->qrTokenService->renderSvg($payload, 'w-full h-full'),
                ];
            });

        $users = User::query()->where('is_active', true)->orderBy('role')->orderBy('name')->get()
            ->map(function (User $user): array {
                $payload = $this->qrTokenService->makeLoginPayload($user);

                return [
                    'user' => $user,
                    'payload' => $payload,
                    'svg' => $this->qrTokenService->renderSvg($payload, 'w-full h-full'),
                ];
            });

        return view('admin.qr-center', [
            'schoolName' => Setting::getValue('school_name', 'SMA Negeri Nusantara 1'),
            'buildings' => $buildings,
            'roles' => UserRole::cases(),
            'units' => SchoolUnit::cases(),
            'gatePayload' => $gatePayload,
            'gateQrSvg' => $gateQrSvg,
            'outPermitPayload' => $outPermitPayload,
            'outPermitQrSvg' => $outPermitQrSvg,
            'roomQrs' => $rooms,
            'userQrs' => $users,
        ]);
    }

    public function imports(): View
    {
        return view('admin.imports');
    }

    public function importUsersCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $result = $this->csvImportService->importUsers($request->file('csv_file'));

        return back()->with('import_result', [
            'title' => 'Import Data Guru & Staff',
            ...$result,
        ]);
    }

    public function importRoomsCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $result = $this->csvImportService->importRooms($request->file('csv_file'));

        return back()->with('import_result', [
            'title' => 'Import Data Ruangan',
            ...$result,
        ]);
    }

    public function importSchedulesCsv(Request $request): RedirectResponse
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

    public function downloadCsvTemplate(string $type): Response
    {
        if ($type === 'rooms') {
            $csv = "building_code,floor,code,name,type,iso_x,iso_y,iso_w,iso_h,latitude,longitude,radius_meters\n"
                ."GD-A,1,A-105,Ruang BK,kantor,120,140,140,100,-6.2087700,106.8456100,35\n"
                ."GD-B,2,B-202,Ruang Multimedia,lab,120,140,160,110,-6.2085250,106.8459000,35\n";
            $filename = 'template-import-ruangan.csv';
        } elseif ($type === 'schedules') {
            $csv = $this->csvImportService->scheduleTemplateCsv();
            $filename = 'template-import-jadwal-guru.csv';
        } else {
            $csv = "nuptk,name,role,employment_type,unit,phone,gender,position,additional_duty,subjects,work_room_code,work_shift,address\n"
                ."198901012015011009,Drs. Hendra Wijaya,guru,tetap,smk_amaliah_1,081234567801,L,Guru Fisika,Pembina OSIS,Fisika|IPA,,,'Jl. Merdeka No. 10'\n"
                ."199205052019012003,Rina Lestari S.Pd,guru,tidak_tetap,smk_amaliah_2,081234567803,P,Guru Tidak Tetap (GTT),,Bahasa Inggris,,,'Jl. Melati No. 7'\n"
                ."199502022020012010,Maya Sari,staff,tetap,smk_amaliah_1_2,081234567802,P,Staff Administrasi,Arsiparis,,A-102,Pagi 07:00-15:00,'Jl. Kebangsaan No. 4'\n";
            $filename = 'template-import-guru-staff.csv';
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'settings' => Setting::allAsMap(),
            'waContacts' => Setting::waContacts(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:80'],
            'app_short_name' => ['nullable', 'string', 'max:20'],
            'app_icon' => ['nullable', 'image', 'max:2048'],
            'school_name' => ['required', 'string', 'max:150'],
            'school_address' => ['nullable', 'string', 'max:300'],
            'check_in_start' => ['required', 'date_format:H:i'],
            'check_in_end' => ['required', 'date_format:H:i', 'after:check_in_start'],
            'late_after' => ['required', 'date_format:H:i'],
            'check_out_start' => ['required', 'date_format:H:i'],
            'check_out_end' => ['required', 'date_format:H:i', 'after:check_out_start'],
            'gtt_check_in_early_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'gtt_late_after_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'gtt_check_in_late_limit_minutes' => ['nullable', 'integer', 'min:15', 'max:480'],
            'gtt_check_out_early_minutes' => ['nullable', 'integer', 'min:0', 'max:60'],
            'gtt_check_out_late_minutes' => ['nullable', 'integer', 'min:15', 'max:360'],
            'wa_target_number' => ['required_without:wa_contacts', 'nullable', 'string', 'max:30'],
            'wa_contacts' => ['nullable', 'array'],
            'wa_contacts.*.label' => ['required_with:wa_contacts.*.number', 'nullable', 'string', 'max:60'],
            'wa_contacts.*.number' => ['required_with:wa_contacts.*.label', 'nullable', 'string', 'max:30'],
            'wa_contacts.*.note' => ['nullable', 'string', 'max:100'],
            'school_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'school_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'school_radius_meters' => ['nullable', 'integer', 'min:10', 'max:500'],
            'gps_max_accuracy_meters' => ['nullable', 'integer', 'min:5', 'max:150'],
            'gps_strict_margin_meters' => ['nullable', 'integer', 'min:0', 'max:15'],
            'school_wifi_ips' => ['nullable', 'string', 'max:500'],
            'room_reminder_minutes' => ['nullable', 'integer', 'min:5', 'max:180'],
        ]);

        foreach (collect($validated)->except(['app_icon', 'wa_contacts', 'wa_target_number']) as $key => $value) {
            Setting::setValue($key, $value !== null ? (string) $value : null);
        }

        if ($request->has('wa_contacts')) {
            $cleanedContacts = collect($validated['wa_contacts'] ?? [])
                ->map(fn (array $row): array => [
                    'label' => trim((string) ($row['label'] ?? '')),
                    'number' => trim((string) ($row['number'] ?? '')),
                    'note' => trim((string) ($row['note'] ?? '')),
                ])
                ->filter(fn (array $row): bool => $row['label'] !== '' && $row['number'] !== '')
                ->values()
                ->all();

            if ($cleanedContacts === []) {
                return back()->withErrors(['wa_contacts' => 'Minimal harus ada 1 kontak WhatsApp yang valid.'])->withInput();
            }

            Setting::setValue('wa_contacts', json_encode($cleanedContacts, JSON_UNESCAPED_UNICODE));
            Setting::setValue('wa_target_number', Setting::normalizeWaNumber($cleanedContacts[0]['number']));
        } elseif (! empty($validated['wa_target_number'])) {
            $normalizedPrimary = Setting::normalizeWaNumber($validated['wa_target_number']);
            Setting::setValue('wa_target_number', $normalizedPrimary);

            $existingContacts = Setting::waContacts();
            $existingContacts[0]['number'] = $normalizedPrimary;
            Setting::setValue('wa_contacts', json_encode(
                collect($existingContacts)->map(fn (array $c): array => [
                    'label' => $c['label'],
                    'number' => $c['number'],
                    'note' => $c['note'],
                ])->all(),
                JSON_UNESCAPED_UNICODE
            ));
        }

        $oldIconPath = Setting::getValue('app_icon_path');
        if ($request->boolean('reset_app_icon') && $oldIconPath) {
            Storage::disk('public')->delete($oldIconPath);
            Setting::setValue('app_icon_path', null);
        } elseif ($request->hasFile('app_icon')) {
            if ($oldIconPath && Storage::disk('public')->exists($oldIconPath)) {
                Storage::disk('public')->delete($oldIconPath);
            }
            $iconPath = $request->file('app_icon')->store('app-icons', 'public');
            Setting::setValue('app_icon_path', $iconPath);
        }

        if ($request->boolean('regenerate_gate_qr')) {
            Setting::setValue('attendance_qr_token', 'GATE-'.Str::upper(Str::random(16)));
        }

        if ($request->boolean('regenerate_out_permit_qr')) {
            Setting::setValue('out_permit_qr_token', 'OUT-'.Str::upper(Str::random(16)));
        }

        return back()->with('success', 'Pengaturan sistem, nama & ikon aplikasi berhasil disimpan.');
    }

    public function versionLog(): View
    {
        return view('admin.version-log', [
            'currentVersion' => config('version.current', 'v1.5.2'),
            'history' => config('version.history', []),
        ]);
    }

    /**
     * Tampilkan halaman dokumentasi & panduan aplikasi khusus Admin dan Staf Kepegawaian.
     */
    public function documentation(): View
    {
        return view('docs.index', [
            'currentVersion' => config('version.current', 'v1.10.0'),
            'schoolName' => Setting::getValue('school_name', 'SMAN 1 Contoh'),
        ]);
    }
}
