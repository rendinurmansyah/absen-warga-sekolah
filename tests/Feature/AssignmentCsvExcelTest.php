<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveType;
use App\Enums\SchoolUnit;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Building;
use App\Models\LeaveReport;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentCsvExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_kurikulum_kepegawaian_and_kepsek_enforce_role_specific_permissions(): void
    {
        $admin = User::factory()->admin()->create();
        $kepsek = User::factory()->kepsek()->create();
        $kurikulum = User::factory()->kurikulum()->create();
        $kepegawaian = User::factory()->petugas()->create();
        $guru = User::factory()->create(['name' => 'Guru Uji']);
        $staff = User::factory()->staff()->create(['name' => 'Staff Uji']);
        $building = Building::factory()->create(['name' => 'Gedung A']);
        $roomKelas = Room::factory()->create(['building_id' => $building->id, 'name' => 'Kelas X-1']);
        $roomTu = Room::factory()->create(['building_id' => $building->id, 'name' => 'Ruang Tata Usaha']);

        // Kurikulum berhak kelola jadwal pelajaran guru, tidak boleh ubah ruang kerja staff atau data pegawai
        $this->actingAs($kurikulum)
            ->post(route('assignments.schedules.store'), [
                'user_id' => $guru->id,
                'room_id' => $roomKelas->id,
                'day_of_week' => 1,
                'start_time' => '07:30',
                'end_time' => '09:00',
                'subject_name' => 'Fisika',
                'class_name' => 'X-1',
            ])
            ->assertRedirect();

        $this->actingAs($kurikulum)
            ->put(route('assignments.staff.update', $staff), [
                'work_room_id' => $roomTu->id,
                'work_shift' => '07:00 - 15:00',
            ])
            ->assertForbidden();

        $this->actingAs($kurikulum)
            ->get(route('admin.users'))
            ->assertForbidden();

        // Staf Kepegawaian berhak atur ruang kerja staff & kelola pegawai non-admin, tidak boleh ubah jadwal guru
        $this->actingAs($kepegawaian)
            ->put(route('assignments.staff.update', $staff), [
                'work_room_id' => $roomTu->id,
                'work_shift' => '07:00 - 15:00',
            ])
            ->assertRedirect();

        $this->actingAs($kepegawaian)
            ->post(route('assignments.schedules.store'), [
                'user_id' => $guru->id,
                'room_id' => $roomKelas->id,
                'day_of_week' => 2,
                'start_time' => '08:00',
                'end_time' => '09:30',
                'subject_name' => 'Kimia',
                'class_name' => 'X-2',
            ])
            ->assertForbidden();

        $this->actingAs($kepegawaian)
            ->get(route('admin.users'))
            ->assertOk();

        // Staf Kepegawaian tidak boleh membuat atau menghapus akun Admin
        $this->actingAs($kepegawaian)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();

        // Kepala Sekolah dapat memantau Map, Laporan, Excel & halaman Jadwal/Ruang Kerja (read-only), tetapi tidak mengedit/hapus
        $this->actingAs($kepsek)->get(route('map.index'))->assertOk();
        $this->actingAs($kepsek)->get(route('reports.index'))->assertOk();
        $this->actingAs($kepsek)->get(route('assignments.index'))->assertOk()->assertSee('Mode pantau');
        $this->actingAs($kepsek)->post(route('assignments.schedules.store'), [])->assertForbidden();
        $this->actingAs($kepsek)->put(route('assignments.staff.update', $staff), [])->assertForbidden();
        $this->actingAs($kepsek)->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs($guru)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('NUPTK:')
            ->assertSee('Fisika')
            ->assertSee('Kelas X-1');

        $staff->refresh();

        $this->actingAs($staff)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Ruang Tata Usaha')
            ->assertSee('07:00 - 15:00');
    }

    public function test_admin_pages_and_qr_center_render_successfully(): void
    {
        $admin = User::factory()->admin()->create();
        $building = Building::factory()->create(['name' => 'Gedung Utama']);
        Room::factory()->create(['building_id' => $building->id, 'name' => 'Kelas X-A']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users'))->assertOk();
        $this->actingAs($admin)->get(route('admin.rooms'))->assertOk();
        $this->actingAs($admin)->get(route('admin.qr-center'))
            ->assertOk()
            ->assertSee('Cetak QR Utama (Ukuran A4)')
            ->assertSee('Cetak QR Ruangan (Ukuran A4)')
            ->assertSee('Cetak Kartu Login (Ukuran ID Card)');
        $this->actingAs($admin)->get(route('admin.imports'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings'))->assertOk();
        $this->actingAs($admin)->get(route('map.index'))->assertOk()->assertSee('Gedung Utama');
        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
    }

    public function test_admin_and_guru_can_edit_profile_data_and_upload_photo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $guru = User::factory()->create(['name' => 'Guru Lama']);

        $adminPhoto = UploadedFile::fake()->image('guru-baru.jpg', 200, 200);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $guru), [
                'nip' => $guru->nip,
                'name' => 'Guru Baru, M.Pd',
                'email' => 'gurubaru@sekolah.sch.id',
                'role' => UserRole::Guru->value,
                'gender' => 'P',
                'phone' => '081299998888',
                'address' => 'Jl. Pendidikan No. 9',
                'position' => 'Guru Fisika',
                'additional_duty' => 'Wali Kelas XII',
                'subjects_text' => 'Fisika, IPA',
                'is_active' => '1',
                'photo' => $adminPhoto,
            ])
            ->assertRedirect();

        $guru->refresh();
        $this->assertSame('Guru Baru, M.Pd', $guru->name);
        $this->assertSame(['Fisika', 'IPA'], $guru->subjects);
        $this->assertNotNull($guru->photo_path);
        Storage::disk('public')->assertExists($guru->photo_path);

        // Guru mengedit profil & mengganti foto sendiri dari halaman /home
        $oldPhoto = $guru->photo_path;
        $selfPhoto = UploadedFile::fake()->image('self-photo.png', 200, 200);

        $this->actingAs($guru)
            ->put(route('profile.update'), [
                'name' => 'Guru Mandiri, M.Pd',
                'email' => 'gurumandiri@sekolah.sch.id',
                'phone' => '081277776666',
                'gender' => 'P',
                'address' => 'Bogor Kota',
                'photo' => $selfPhoto,
            ])
            ->assertRedirect();

        $guru->refresh();
        $this->assertSame('Guru Mandiri, M.Pd', $guru->name);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($guru->photo_path);

        $this->actingAs($guru)
            ->get(route('media.public', ['path' => $guru->photo_path]))
            ->assertOk();
    }

    public function test_guru_cannot_access_admin_or_petugas_routes(): void
    {
        $guru = User::factory()->create();

        $this->actingAs($guru)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($guru)->get(route('assignments.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('map.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('reports.index'))->assertForbidden();
    }

    public function test_admin_can_import_csv_and_export_excel(): void
    {
        $admin = User::factory()->admin()->create();
        $building = Building::factory()->create(['code' => 'GD-X']);

        $roomsCsv = "building_code,floor,code,name,type,iso_x,iso_y,iso_w,iso_h,latitude,longitude,radius_meters\n"
            ."GD-X,1,X-101,Ruang BK Baru,kantor,100,100,140,100,-6.2087,106.8456,35\n";
        $roomFile = UploadedFile::fake()->createWithContent('rooms.csv', $roomsCsv);

        $this->actingAs($admin)
            ->post(route('admin.imports.rooms'), ['csv_file' => $roomFile])
            ->assertRedirect();

        $this->assertDatabaseHas('rooms', ['code' => 'X-101', 'building_id' => $building->id]);

        $usersCsv = "nuptk,name,role,phone,gender,position,additional_duty,subjects,work_room_code,work_shift,address\n"
            ."19990001,Pak Budi CSV,staff,081234567,L,Staff BK,Arsip,,X-101,Pagi,Jakarta\n";
        $userFile = UploadedFile::fake()->createWithContent('users.csv', $usersCsv);

        $this->actingAs($admin)
            ->post(route('admin.imports.users'), ['csv_file' => $userFile])
            ->assertRedirect();

        $importedStaff = User::query()->where('nip', '19990001')->firstOrFail();
        $this->assertNotEmpty($importedStaff->qr_secret);
        $this->assertNotNull($importedStaff->work_room_id);

        $exportResponse = $this->actingAs($admin)->get(route('reports.export'));
        $exportResponse->assertOk();
        $this->assertStringStartsWith('PK', $exportResponse->getContent());
    }

    public function test_guru_can_submit_leave_report_with_whatsapp_link(): void
    {
        $guru = User::factory()->create();

        $this->actingAs($guru)
            ->post(route('leave.store'), [
                'date' => today()->toDateString(),
                'type' => LeaveType::Sakit->value,
                'reason' => 'Demam tinggi perlu istirahat.',
            ])
            ->assertRedirect(route('leave.index'));

        $this->assertDatabaseHas('leave_reports', [
            'user_id' => $guru->id,
            'type' => LeaveType::Sakit->value,
        ]);

        $this->actingAs($guru)
            ->get(route('leave.index'))
            ->assertOk()
            ->assertSee('https://wa.me/', false);
    }

    public function test_admin_can_update_app_name_and_app_icon_in_settings(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $icon = UploadedFile::fake()->image('app-icon.png', 192, 192);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'app_name' => 'SI-Hadir SMAN 1',
                'app_short_name' => 'SIHadir',
                'app_icon' => $icon,
                'school_name' => 'SMAN 1 Nusantara',
                'school_address' => 'Jl. Merdeka No. 1',
                'check_in_start' => '06:00',
                'check_in_end' => '09:00',
                'late_after' => '07:15',
                'check_out_start' => '14:00',
                'check_out_end' => '18:00',
                'wa_target_number' => '6281234567890',
            ])
            ->assertRedirect();

        $iconPath = Setting::getValue('app_icon_path');
        $this->assertNotEmpty($iconPath);
        Storage::disk('public')->assertExists($iconPath);

        $expectedIconUrl = Setting::appIconUrl();

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('SI-Hadir SMAN 1')
            ->assertSee($expectedIconUrl, false);

        auth()->logout();
        $this->flushSession();

        $this->get(route('manifest'))
            ->assertOk()
            ->assertJson([
                'name' => 'SI-Hadir SMAN 1',
                'short_name' => 'SIHadir',
            ])
            ->assertJsonPath('icons.0.src', $expectedIconUrl);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('SI-Hadir SMAN 1')
            ->assertSee($expectedIconUrl, false);

        $this->get(route('install'))
            ->assertOk()
            ->assertSee('SI-Hadir SMAN 1')
            ->assertSee($expectedIconUrl, false);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'app_name' => 'SI-Hadir SMAN 1',
                'app_short_name' => 'SIHadir',
                'reset_app_icon' => '1',
                'school_name' => 'SMAN 1 Nusantara',
                'school_address' => 'Jl. Merdeka No. 1',
                'check_in_start' => '06:00',
                'check_in_end' => '09:00',
                'late_after' => '07:15',
                'check_out_start' => '14:00',
                'check_out_end' => '18:00',
                'wa_target_number' => '6281234567890',
            ])
            ->assertRedirect();

        Storage::disk('public')->assertMissing($iconPath);
        $this->assertSame('/icons/icon-192.png', Setting::appIconUrl());
    }

    public function test_admin_can_manage_multiple_whatsapp_contacts_in_settings_and_leave_page(): void
    {
        $admin = User::factory()->admin()->create();
        $guru = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'app_name' => 'Absensi Warga Sekolah',
                'school_name' => 'SMK Nusantara',
                'check_in_start' => '06:00',
                'check_in_end' => '08:30',
                'late_after' => '07:15',
                'check_out_start' => '13:30',
                'check_out_end' => '17:30',
                'wa_contacts' => [
                    ['label' => 'Piket Kurikulum', 'number' => '08111111111', 'note' => 'Izin guru mengajar'],
                    ['label' => 'Tata Usaha', 'number' => '628222222222', 'note' => 'Izin staff & arsip'],
                ],
            ])
            ->assertRedirect();

        $contacts = Setting::waContacts();
        $this->assertCount(2, $contacts);
        $this->assertSame('Piket Kurikulum', $contacts[0]['label']);
        $this->assertSame('628111111111', $contacts[0]['wa_number']);
        $this->assertSame('Tata Usaha', $contacts[1]['label']);
        $this->assertSame('628222222222', $contacts[1]['wa_number']);
        $this->assertSame('628111111111', Setting::getValue('wa_target_number'));

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Piket Kurikulum')
            ->assertSee('Tata Usaha');

        $this->actingAs($guru)
            ->get(route('leave.index'))
            ->assertOk()
            ->assertSee('Piket Kurikulum')
            ->assertSee('Tata Usaha')
            ->assertSee('https://wa.me/628111111111', false);
    }

    public function test_reports_and_excel_export_can_filter_by_user(): void
    {
        $admin = User::factory()->admin()->create();
        $guruA = User::factory()->create(['name' => 'Guru Alpha']);
        $guruB = User::factory()->create(['name' => 'Guru Beta']);

        $building = Building::factory()->create(['name' => 'Gedung Uji']);
        $roomA = Room::factory()->create(['building_id' => $building->id, 'name' => 'Ruang Alpha 101']);
        $roomB = Room::factory()->create(['building_id' => $building->id, 'name' => 'Ruang Beta 102']);

        Attendance::create([
            'user_id' => $guruA->id,
            'date' => today(),
            'check_in_at' => now()->setTime(7, 0),
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ]);

        Attendance::create([
            'user_id' => $guruB->id,
            'date' => today(),
            'check_in_at' => now()->setTime(7, 5),
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ]);

        RoomActivity::create([
            'user_id' => $guruA->id,
            'room_id' => $roomA->id,
            'entered_at' => now()->subMinutes(20),
            'status' => 'active',
        ]);

        RoomActivity::create([
            'user_id' => $guruB->id,
            'room_id' => $roomB->id,
            'entered_at' => now()->subMinutes(10),
            'status' => 'active',
        ]);

        LeaveReport::create([
            'user_id' => $guruA->id,
            'date' => today(),
            'type' => LeaveType::Izin,
            'reason' => 'Keperluan keluarga Alpha',
            'status' => 'reported',
        ]);

        LeaveReport::create([
            'user_id' => $guruB->id,
            'date' => today(),
            'type' => LeaveType::Sakit,
            'reason' => 'Sakit demam Beta',
            'status' => 'reported',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.index', [
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
            'user_id' => $guruA->id,
        ]));

        $response->assertOk()
            ->assertSee('Menampilkan Laporan Khusus: Guru Alpha')
            ->assertSee('Ruang Alpha 101')
            ->assertSee('Keperluan keluarga Alpha')
            ->assertDontSee('Ruang Beta 102')
            ->assertDontSee('Sakit demam Beta');

        $exportResponse = $this->actingAs($admin)->get(route('reports.export', [
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
            'user_id' => $guruA->id,
        ]));

        $exportResponse->assertOk();
        $this->assertStringStartsWith('PK', $exportResponse->getContent());
        $this->assertStringContainsString('guru-alpha', (string) $exportResponse->headers->get('Content-Disposition'));
    }

    public function test_documentation_page_is_only_accessible_by_admin_and_staf_kepegawaian(): void
    {
        $admin = User::factory()->admin()->create();
        $kepegawaian = User::factory()->petugas()->create();
        $kepsek = User::factory()->kepsek()->create();
        $kurikulum = User::factory()->kurikulum()->create();
        $guru = User::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($admin)
            ->get(route('docs.index'))
            ->assertOk()
            ->assertSee('Dokumentasi Lengkap Aplikasi')
            ->assertSee('docs/screenshots/01-login-qr.png', false)
            ->assertSee('docs/screenshots/10-gedung-ruangan-gps.png', false)
            ->assertSee('docs/screenshots/15-import-csv.png', false)
            ->assertSee('Izin Pulang Lebih Awal');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('docs.index'), false);

        $this->actingAs($kepegawaian)
            ->get(route('docs.index'))
            ->assertOk()
            ->assertSee('Dokumentasi Lengkap Aplikasi');

        $this->actingAs($kepegawaian)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('docs.index'), false);

        foreach ([$kepsek, $kurikulum, $guru, $staff] as $user) {
            $this->actingAs($user)
                ->get(route('docs.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('home'))
                ->assertOk()
                ->assertDontSee(route('docs.index'), false);
        }
    }

    public function test_school_unit_can_be_managed_imported_filtered_and_exported(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. Admin menambah guru dengan unit SMK Amaliah 1
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'nip' => 'UNIT001',
                'name' => 'Guru Unit Satu',
                'role' => UserRole::Guru->value,
                'unit' => SchoolUnit::Amaliah1->value,
            ])
            ->assertRedirect();

        $guru1 = User::query()->where('nip', 'UNIT001')->firstOrFail();
        $this->assertSame(SchoolUnit::Amaliah1, $guru1->unit);

        // 2. Admin memperbarui unit ke SMK Amaliah 1 & 2
        $this->actingAs($admin)
            ->put(route('admin.users.update', $guru1), [
                'nip' => 'UNIT001',
                'name' => 'Guru Unit Satu',
                'role' => UserRole::Guru->value,
                'unit' => SchoolUnit::Amaliah1Dan2->value,
                'is_active' => true,
            ])
            ->assertRedirect();

        $guru1->refresh();
        $this->assertSame(SchoolUnit::Amaliah1Dan2, $guru1->unit);

        // 3. Import CSV dengan berbagai format penulisan unit
        $csv = "nuptk,name,role,employment_type,unit\n"
            ."UNIT002,Guru Amaliah Dua,guru,tetap,SMK Amaliah 2\n"
            ."UNIT003,Staff Amaliah Satu,staff,tetap,Amaliah 1\n";

        $file = UploadedFile::fake()->createWithContent('users-unit.csv', $csv);
        $this->actingAs($admin)
            ->post(route('admin.imports.users'), ['csv_file' => $file])
            ->assertRedirect();

        $guru2 = User::query()->where('nip', 'UNIT002')->firstOrFail();
        $staff1 = User::query()->where('nip', 'UNIT003')->firstOrFail();
        $this->assertSame(SchoolUnit::Amaliah2, $guru2->unit);
        $this->assertSame(SchoolUnit::Amaliah1, $staff1->unit);

        // 4. Filter unit di Data Pegawai
        $this->actingAs($admin)
            ->get(route('admin.users', ['unit' => SchoolUnit::Amaliah2->value]))
            ->assertOk()
            ->assertSee('Guru Amaliah Dua')
            ->assertDontSee('Staff Amaliah Satu');

        // 5. Filter unit di Laporan & Export Excel
        Attendance::create([
            'user_id' => $guru2->id,
            'date' => today(),
            'check_in_at' => now()->setTime(7, 0),
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ]);

        Attendance::create([
            'user_id' => $staff1->id,
            'date' => today(),
            'check_in_at' => now()->setTime(7, 5),
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index', ['unit' => SchoolUnit::Amaliah2->value]))
            ->assertOk()
            ->assertSee('Guru Amaliah Dua')
            ->assertDontSee('Staff Amaliah Satu');

        $exportResponse = $this->actingAs($admin)
            ->get(route('reports.export', ['unit' => SchoolUnit::Amaliah2->value]))
            ->assertOk();
        $this->assertStringContainsString('smk-amaliah-2', (string) $exportResponse->headers->get('content-disposition'));

        // 6. Virtual Map payload memuat unit_label
        $live = $this->actingAs($admin)->getJson(route('map.live'))->assertOk();
        $members = collect($live->json('members'));
        $this->assertSame('SMK Amaliah 2', $members->firstWhere('user_id', $guru2->id)['unit_label']);
    }

    public function test_kurikulum_and_admin_can_import_teacher_schedules_via_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $kurikulum = User::factory()->kurikulum()->create();
        $petugas = User::factory()->petugas()->create();
        $guruA = User::factory()->create(['nip' => 'GR001', 'name' => 'Budi Pengajar']);
        $guruB = User::factory()->guruTidakTetap()->create(['nip' => 'GR002', 'name' => 'Sari Pengajar']);

        $building = Building::factory()->create(['code' => 'GD-1']);
        $room1 = Room::factory()->create(['building_id' => $building->id, 'code' => 'R-101', 'name' => 'Kelas X-1']);
        $room2 = Room::factory()->create(['building_id' => $building->id, 'code' => 'R-102', 'name' => 'Lab Komputer']);

        // Jadwal lama milik guruA untuk menguji mode replace_existing nantinya
        Schedule::create([
            'user_id' => $guruA->id,
            'room_id' => $room1->id,
            'day_of_week' => 4,
            'start_time' => '13:00:00',
            'end_time' => '14:30:00',
            'subject_name' => 'Jadwal Lama',
            'class_name' => 'X-OLD',
        ]);

        // Petugas tidak boleh mengimpor jadwal
        $dummyCsv = UploadedFile::fake()->createWithContent('jadwal.csv', "nuptk,kode_ruangan,hari,jam_mulai,jam_selesai,mapel,kelas\n");
        $this->actingAs($petugas)
            ->post(route('assignments.schedules.import'), ['csv_file' => $dummyCsv])
            ->assertForbidden();

        // Kurikulum download template & upload CSV jadwal (pemisah titik koma, format hari & jam fleksibel)
        $this->actingAs($kurikulum)
            ->get(route('assignments.schedules.template'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csvContent = "nuptk;nama_guru;kode_ruangan;hari;jam_mulai;jam_selesai;mapel;kelas;catatan\n"
            ."GR001;;R-101;Senin;7:30;09.00;Matematika;X-1;Sesi Pagi\n"
            .";Sari Pengajar;Lab Komputer;3;09:30;11:00;Informatika;XI-RPL;\n"
            ."TIDAKADA;;R-101;Senin;08:00;09:00;Biologi;X-2;\n";

        $file = UploadedFile::fake()->createWithContent('jadwal-guru.csv', $csvContent);

        $this->actingAs($kurikulum)
            ->post(route('assignments.schedules.import'), ['csv_file' => $file])
            ->assertRedirect()
            ->assertSessionHas('import_result', function (array $res): bool {
                return $res['imported'] === 2 && $res['updated'] === 0 && $res['skipped'] === 1;
            });

        $this->assertDatabaseHas('schedules', [
            'user_id' => $guruA->id,
            'room_id' => $room1->id,
            'day_of_week' => 1,
            'start_time' => '07:30:00',
            'end_time' => '09:00:00',
            'subject_name' => 'Matematika',
            'class_name' => 'X-1',
        ]);

        $this->assertDatabaseHas('schedules', [
            'user_id' => $guruB->id,
            'room_id' => $room2->id,
            'day_of_week' => 3,
            'start_time' => '09:30:00',
            'end_time' => '11:00:00',
            'subject_name' => 'Informatika',
            'class_name' => 'XI-RPL',
        ]);

        // Re-import lewat menu Admin Imports dengan replace_existing=1 mengganti jadwal lama milik guruA
        $replaceCsv = "nuptk,kode_ruangan,hari,jam_mulai,jam_selesai,mapel,kelas\n"
            ."GR001,R-102,Jumat,08:00,09:30,Matematika Lanjut,XII-1\n";
        $replaceFile = UploadedFile::fake()->createWithContent('replace.csv', $replaceCsv);

        $this->actingAs($admin)
            ->post(route('admin.imports.schedules'), [
                'csv_file' => $replaceFile,
                'replace_existing' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('schedules', [
            'user_id' => $guruA->id,
            'subject_name' => 'Jadwal Lama',
        ]);
        $this->assertDatabaseHas('schedules', [
            'user_id' => $guruA->id,
            'day_of_week' => 5,
            'subject_name' => 'Matematika Lanjut',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.imports.template', 'schedules'))
            ->assertOk();
    }
}
