<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentType;
use App\Models\Building;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\SpecialAttendanceGrant;
use App\Models\User;
use App\Services\QrTokenService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GuruTidakTetapAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::setValue('attendance_qr_token', 'GATE-GTT-TOKEN');
        Setting::setValue('check_in_start', '06:00');
        Setting::setValue('check_in_end', '08:30');
        Setting::setValue('late_after', '07:15');
        Setting::setValue('check_out_start', '13:30');
        Setting::setValue('check_out_end', '17:30');
        Setting::setValue('gtt_check_in_early_minutes', '30');
        Setting::setValue('gtt_late_after_minutes', '15');
        Setting::setValue('gtt_check_in_late_limit_minutes', '120');
        Setting::setValue('gtt_check_out_early_minutes', '0');
        Setting::setValue('gtt_check_out_late_minutes', '120');
    }

    public function test_gtt_checks_in_once_before_first_schedule_and_checks_out_once_after_last_schedule(): void
    {
        $gtt = User::factory()->guruTidakTetap()->create();
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $gateQr = app(QrTokenService::class)->makeGatePayload();

        $now = CarbonImmutable::today();

        Schedule::create([
            'user_id' => $gtt->id,
            'room_id' => $room->id,
            'day_of_week' => $now->dayOfWeekIso,
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'subject_name' => 'Bahasa Inggris',
            'class_name' => 'X-1',
        ]);

        Schedule::create([
            'user_id' => $gtt->id,
            'room_id' => $room->id,
            'day_of_week' => $now->dayOfWeekIso,
            'start_time' => '13:00:00',
            'end_time' => '14:30:00',
            'subject_name' => 'Bahasa Inggris',
            'class_name' => 'XI-2',
        ]);

        // Terlalu pagi (09:10, batas awal 09:30) -> ditolak
        CarbonImmutable::setTestNow($now->setTime(9, 10));
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Masuk 09:40 (dalam toleransi 30 menit sebelum 10:00, meski di luar jam reguler 06:00-08:30) -> diterima tepat waktu
        CarbonImmutable::setTestNow($now->setTime(9, 40));
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_in']);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $gtt->id,
            'scan_count' => 1,
            'is_late' => false,
            'attendance_mode' => 'gtt_schedule',
            'scheduled_start_time' => '10:00',
            'scheduled_end_time' => '14:30',
        ]);

        // Coba scan pulang setelah sesi pertama selesai (11:35) sebelum sesi terakhir (14:30) -> ditolak
        CarbonImmutable::setTestNow($now->setTime(11, 35));
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Scan pulang setelah sesi terakhir selesai (14:35) -> diterima & Sah
        CarbonImmutable::setTestNow($now->setTime(14, 35));
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_out']);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $gtt->id,
            'scan_count' => 2,
            'is_valid' => true,
            'status' => AttendanceStatus::Sah->value,
        ]);

        // Scan ke-3 tetap ditolak (maksimal 2 kali per hari)
        CarbonImmutable::setTestNow($now->setTime(15, 0));
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422);

        CarbonImmutable::setTestNow();
    }

    public function test_gtt_late_tolerance_is_calculated_from_first_schedule_start(): void
    {
        Setting::setValue('gtt_late_after_minutes', '10');

        $gtt = User::factory()->guruTidakTetap()->create();
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $gateQr = app(QrTokenService::class)->makeGatePayload();
        $now = CarbonImmutable::today();

        Schedule::create([
            'user_id' => $gtt->id,
            'room_id' => $room->id,
            'day_of_week' => $now->dayOfWeekIso,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'subject_name' => 'Seni Budaya',
            'class_name' => 'X-3',
        ]);

        CarbonImmutable::setTestNow($now->setTime(10, 15));
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_in']);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $gtt->id,
            'is_late' => true,
            'status' => AttendanceStatus::Terlambat->value,
        ]);

        CarbonImmutable::setTestNow();
    }

    public function test_gtt_without_schedule_is_rejected_until_special_button_is_activated(): void
    {
        $kurikulum = User::factory()->kurikulum()->create();
        $regularGuru = User::factory()->create();
        $gtt = User::factory()->guruTidakTetap()->create();
        $gateQr = app(QrTokenService::class)->makeGatePayload();
        $now = CarbonImmutable::today();

        // Tanpa jadwal & tanpa tombol khusus -> scan ditolak
        CarbonImmutable::setTestNow($now->setTime(9, 0));
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Guru biasa tidak boleh menekan tombol khusus
        $this->actingAs($regularGuru)
            ->post(route('assignments.special-attendance.toggle', $gtt))
            ->assertForbidden();

        // Kurikulum mengaktifkan tombol khusus
        $this->actingAs($kurikulum)
            ->post(route('assignments.special-attendance.toggle', $gtt), [
                'reason' => 'Rapat Dewan Guru',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('special_attendance_grants', [
            'user_id' => $gtt->id,
            'reason' => 'Rapat Dewan Guru',
        ]);
        $this->assertTrue(
            SpecialAttendanceGrant::query()
                ->where('user_id', $gtt->id)
                ->whereDate('date', $now->toDateString())
                ->exists()
        );

        // Sekarang GTT bisa scan masuk & pulang sekali
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_in']);

        CarbonImmutable::setTestNow($now->setTime(11, 30));
        $this->actingAs($gtt)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_out']);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $gtt->id,
            'attendance_mode' => 'gtt_special',
            'is_late' => false,
            'is_valid' => true,
            'status' => AttendanceStatus::Sah->value,
        ]);

        // Toggle ulang menonaktifkan izin khusus
        $this->actingAs($kurikulum)
            ->post(route('assignments.special-attendance.toggle', $gtt))
            ->assertRedirect();

        $this->assertDatabaseMissing('special_attendance_grants', [
            'user_id' => $gtt->id,
        ]);

        CarbonImmutable::setTestNow();
    }

    public function test_gty_and_staff_strictly_follow_regular_window_even_with_schedules(): void
    {
        $gty = User::factory()->create(['employment_type' => EmploymentType::Tetap]);
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $gateQr = app(QrTokenService::class)->makeGatePayload();
        $now = CarbonImmutable::today();

        Schedule::create([
            'user_id' => $gty->id,
            'room_id' => $room->id,
            'day_of_week' => $now->dayOfWeekIso,
            'start_time' => '10:00:00',
            'end_time' => '14:30:00',
            'subject_name' => 'Matematika',
            'class_name' => 'XII-1',
        ]);

        // GTY mencoba scan jam 09:45 (mengikuti jadwal, di luar jam reguler 06:00-08:30) -> ditolak!
        CarbonImmutable::setTestNow($now->setTime(9, 45));
        $this->actingAs($gty)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422);

        // GTY scan di jam reguler (07:00) -> diterima sebagai mode regular
        CarbonImmutable::setTestNow($now->setTime(7, 0));
        $this->actingAs($gty)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_in']);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $gty->id,
            'attendance_mode' => 'regular',
            'scheduled_start_time' => null,
            'scheduled_end_time' => null,
        ]);

        CarbonImmutable::setTestNow();
    }

    public function test_admin_can_update_gtt_tolerances_in_settings_and_import_csv(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'app_name' => 'Absensi Sekolah',
                'school_name' => 'SMA Uji',
                'check_in_start' => '06:00',
                'check_in_end' => '08:30',
                'late_after' => '07:15',
                'check_out_start' => '13:30',
                'check_out_end' => '17:30',
                'wa_target_number' => '6281234567890',
                'gtt_check_in_early_minutes' => 45,
                'gtt_late_after_minutes' => 20,
                'gtt_check_in_late_limit_minutes' => 90,
                'gtt_check_out_early_minutes' => 10,
                'gtt_check_out_late_minutes' => 150,
            ])
            ->assertRedirect();

        $this->assertSame('45', Setting::getValue('gtt_check_in_early_minutes'));
        $this->assertSame('20', Setting::getValue('gtt_late_after_minutes'));
        $this->assertSame('90', Setting::getValue('gtt_check_in_late_limit_minutes'));
        $this->assertSame('10', Setting::getValue('gtt_check_out_early_minutes'));
        $this->assertSame('150', Setting::getValue('gtt_check_out_late_minutes'));

        $csv = "nuptk,name,role,employment_type,phone,gender,position\n"
            ."880101,Guru GTT CSV,guru,tidak_tetap,08123,L,Guru Honorer\n"
            ."880102,Staff Tetap CSV,staff,tetap,08124,P,Staff TU\n";

        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $this->actingAs($admin)
            ->post(route('admin.imports.users'), ['csv_file' => $file])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'nip' => '880101',
            'employment_type' => EmploymentType::TidakTetap->value,
        ]);

        $this->assertDatabaseHas('users', [
            'nip' => '880102',
            'employment_type' => EmploymentType::Tetap->value,
        ]);
    }

    public function test_report_absent_count_excludes_gtt_without_schedule_today(): void
    {
        $admin = User::factory()->admin()->create();
        $gty = User::factory()->create(['employment_type' => EmploymentType::Tetap]);
        $gttScheduled = User::factory()->guruTidakTetap()->create();
        $gttOffToday = User::factory()->guruTidakTetap()->create();

        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $todayDow = today()->dayOfWeekIso;
        $otherDow = $todayDow === 1 ? 2 : 1;

        Schedule::create([
            'user_id' => $gttScheduled->id,
            'room_id' => $room->id,
            'day_of_week' => $todayDow,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'subject_name' => 'Fisika',
            'class_name' => 'XI-1',
        ]);

        Schedule::create([
            'user_id' => $gttOffToday->id,
            'room_id' => $room->id,
            'day_of_week' => $otherDow,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'subject_name' => 'Kimia',
            'class_name' => 'XI-2',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.index'));
        $response->assertOk();
        $stats = $response->viewData('stats');

        // Total guru/staff = 3 (gty + gttScheduled + gttOffToday), namun wajib hadir hari ini hanya 2
        $this->assertSame(3, $stats['total_guru_staff']);
        $this->assertSame(2, $stats['today_required']);
        $this->assertSame(2, $stats['today_absent']);
    }

    public function test_bulk_special_attendance_and_compact_assignment_filter(): void
    {
        $kurikulum = User::factory()->kurikulum()->create();
        $regularGuru = User::factory()->create(['employment_type' => EmploymentType::Tetap]);
        $gtt1 = User::factory()->guruTidakTetap()->create(['name' => 'GTT Satu']);
        $gtt2 = User::factory()->guruTidakTetap()->create(['name' => 'GTT Dua']);

        // Guru biasa dilarang memproses absen khusus massal
        $this->actingAs($regularGuru)
            ->post(route('assignments.special-attendance.bulk'), [
                'action' => 'activate',
                'user_ids' => [$gtt1->id, $gtt2->id],
                'reason' => 'Rapat Massal',
            ])
            ->assertForbidden();

        // Halaman /penugasan menampilkan kontrol filter & massal ringkas
        $this->actingAs($kurikulum)
            ->get(route('assignments.index'))
            ->assertOk()
            ->assertSee('Filter nama atau NUPTK GTT...')
            ->assertSee(route('assignments.special-attendance.bulk'), false);

        // Aktifkan massal hanya untuk GTT (mengabaikan ID GTY bila tercampur)
        $this->actingAs($kurikulum)
            ->post(route('assignments.special-attendance.bulk'), [
                'action' => 'activate',
                'user_ids' => [$gtt1->id, $gtt2->id, $regularGuru->id],
                'reason' => 'Rapat Awal Semester',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('special_attendance_grants', [
            'user_id' => $gtt1->id,
            'reason' => 'Rapat Awal Semester',
        ]);
        $this->assertDatabaseHas('special_attendance_grants', [
            'user_id' => $gtt2->id,
            'reason' => 'Rapat Awal Semester',
        ]);
        $this->assertDatabaseMissing('special_attendance_grants', [
            'user_id' => $regularGuru->id,
        ]);

        // Batalkan secara massal
        $this->actingAs($kurikulum)
            ->post(route('assignments.special-attendance.bulk'), [
                'action' => 'deactivate',
                'user_ids' => [$gtt1->id, $gtt2->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('special_attendance_grants', ['user_id' => $gtt1->id]);
        $this->assertDatabaseMissing('special_attendance_grants', ['user_id' => $gtt2->id]);
    }
}
