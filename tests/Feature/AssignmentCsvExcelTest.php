<?php

namespace Tests\Feature;

use App\Enums\LeaveType;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AssignmentCsvExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_assign_guru_schedule_and_staff_workroom(): void
    {
        $petugas = User::factory()->petugas()->create();
        $guru = User::factory()->create(['name' => 'Guru Uji']);
        $staff = User::factory()->staff()->create(['name' => 'Staff Uji']);
        $building = Building::factory()->create(['name' => 'Gedung A']);
        $roomKelas = Room::factory()->create(['building_id' => $building->id, 'name' => 'Kelas X-1']);
        $roomTu = Room::factory()->create(['building_id' => $building->id, 'name' => 'Ruang Tata Usaha']);

        $this->actingAs($petugas)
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

        $this->actingAs($petugas)
            ->put(route('assignments.staff.update', $staff), [
                'work_room_id' => $roomTu->id,
                'work_shift' => '07:00 - 15:00',
            ])
            ->assertRedirect();

        $this->actingAs($guru)
            ->get(route('home'))
            ->assertOk()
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
        $this->actingAs($admin)->get(route('admin.qr-center'))->assertOk();
        $this->actingAs($admin)->get(route('admin.imports'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings'))->assertOk();
        $this->actingAs($admin)->get(route('map.index'))->assertOk()->assertSee('Gedung Utama');
        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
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

        $usersCsv = "nip,name,role,phone,gender,position,additional_duty,subjects,work_room_code,work_shift,address\n"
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
}
