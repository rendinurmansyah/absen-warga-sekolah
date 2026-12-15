<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\GpsStatus;
use App\Models\Attendance;
use App\Models\Building;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\Setting;
use App\Models\User;
use App\Services\QrTokenService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomAndGpsFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_scan_in_gps_heartbeat_and_scan_out_flow(): void
    {
        $qrService = app(QrTokenService::class);
        $guru = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $building = Building::factory()->create(['name' => 'Gedung A', 'floors' => 2]);
        $roomA = Room::factory()->create([
            'building_id' => $building->id,
            'code' => 'A-201',
            'name' => 'Kelas X-A',
            'latitude' => -6.2087500,
            'longitude' => 106.8455800,
            'radius_meters' => 40,
        ]);
        $roomB = Room::factory()->create([
            'building_id' => $building->id,
            'code' => 'A-202',
            'name' => 'Kelas X-B',
        ]);

        $qrA = $qrService->makeRoomPayload($roomA);
        $qrB = $qrService->makeRoomPayload($roomB);

        // Guru belum absen masuk -> ditolak (422)
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), ['qr_payload' => $qrA])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Guru melakukan absen masuk hari ini
        $attendance = Attendance::create([
            'user_id' => $guru->id,
            'date' => today(),
            'check_in_at' => now()->setTime(7, 0),
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ]);

        // Scan pertama masuk Room A dengan GPS valid
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $qrA,
                'latitude' => -6.2087510,
                'longitude' => 106.8455810,
                'accuracy' => 10,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'action' => 'entered',
                'activity' => [
                    'room_code' => 'A-201',
                    'gps_status' => GpsStatus::Valid->value,
                ],
            ]);

        // Tidak boleh masuk Room B sebelum scan keluar Room A
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), ['qr_payload' => $qrB])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Heartbeat GPS menjauh -> terdeteksi OutOfRange
        $this->actingAs($guru)
            ->postJson(route('rooms.heartbeat'), [
                'latitude' => -6.2150000,
                'longitude' => 106.8500000,
                'accuracy' => 8,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'active' => true,
                'gps_status' => GpsStatus::OutOfRange->value,
            ]);

        // Live Map API menampilkan avatar guru dengan status OutOfRange
        $this->actingAs($admin)
            ->getJson(route('map.live'))
            ->assertOk()
            ->assertJsonPath('total_active', 1)
            ->assertJsonPath('alert_gps_count', 1)
            ->assertJsonPath('avatars.0.room_code', 'A-201');

        // Scan kedua di Room A -> keluar ruangan
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $qrA,
                'latitude' => -6.2087510,
                'longitude' => 106.8455810,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'action' => 'exited',
            ]);

        // Scan ruangan tanpa GPS untuk guru ditolak (422)
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), ['qr_payload' => $qrB])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Sekarang boleh masuk Room B dengan GPS aktif
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $qrB,
                'latitude' => -6.2087510,
                'longitude' => 106.8455810,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'action' => 'entered',
            ]);

        // Keluar Room B terlebih dahulu, lalu guru scan pulang -> tidak bisa masuk ruangan lagi
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $qrB,
                'latitude' => -6.2087510,
                'longitude' => 106.8455810,
            ])
            ->assertOk()
            ->assertJson(['action' => 'exited']);

        $attendance->update([
            'check_out_at' => now()->setTime(15, 0),
            'scan_count' => 2,
            'status' => AttendanceStatus::Sah,
            'is_valid' => true,
        ]);

        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $qrA,
                'latitude' => -6.2087510,
                'longitude' => 106.8455810,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Admin tetap bebas scan ruangan tanpa absen masuk/pulang maupun GPS untuk testing
        $this->actingAs($admin)
            ->postJson(route('rooms.scan.submit'), ['qr_payload' => $qrA])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'action' => 'entered',
            ]);
    }

    public function test_seeded_denah_creates_all_eight_buildings_and_renders_isometric_map(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('buildings', 8);
        $this->assertDatabaseHas('rooms', ['code' => 'G1.1.2', 'name' => 'Ruang Kepala Sekolah']);
        $this->assertDatabaseHas('rooms', ['code' => 'G2.3.1', 'name' => 'X MP 1', 'floor' => 3]);
        $this->assertDatabaseHas('rooms', ['code' => 'G4.2.2', 'name' => 'Lab. Komp. 1', 'floor' => 2]);
        $this->assertDatabaseHas('rooms', ['code' => 'G8.2.1', 'name' => 'Kelas Jepang', 'floor' => 2]);

        $admin = User::query()->where('nip', 'ADM001')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('map.index'))
            ->assertOk()
            ->assertSee('Overview Sekolah')
            ->assertSee('NPC Siswa')
            ->assertDontSee('Overview Kampus')
            ->assertSee('Gedung 1 (Pimpinan', false)
            ->assertSee('Gedung 8 (BR', false)
            ->assertSee('G1.1.2')
            ->assertSee('G8.2.1');

        $this->actingAs($admin)
            ->getJson(route('map.live'))
            ->assertOk()
            ->assertJsonPath('total_active', 4);
    }

    public function test_admin_can_access_map_studio_and_convert_rooms_with_props(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.map-studio'))
            ->assertOk()
            ->assertSee('Studio Konversi Gambar Denah');

        $this->actingAs($admin)
            ->postJson(route('admin.map-studio.import'), [
                'building_code' => 'GD-9',
                'building_name' => 'Gedung 9 (Hasil Konversi)',
                'building_floors' => 2,
                'rooms' => [
                    [
                        'code' => 'G9.1.1',
                        'name' => 'Lab AI Studio',
                        'floor' => 1,
                        'type' => 'lab',
                        'preset' => 'computer_lab',
                        'iso_x' => 60,
                        'iso_y' => 70,
                        'iso_w' => 140,
                        'iso_h' => 100,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $room = Room::query()->where('code', 'G9.1.1')->firstOrFail();
        $this->assertSame(['preset' => 'computer_lab'], $room->props);

        $this->actingAs($admin)
            ->get(route('map.index'))
            ->assertOk()
            ->assertSee('Virtual Map Sekolah')
            ->assertSee('Layar Penuh')
            ->assertSee('toggleFullscreen()', false)
            ->assertDontSee('Simulasi Map Sekolah Isometrik');
    }

    public function test_strict_room_coordinate_sync_and_accuracy_limits_reject_inaccurate_or_outside_scans(): void
    {
        Setting::setValue('gps_max_accuracy_meters', '35');
        Setting::setValue('gps_strict_margin_meters', '2');

        $admin = User::factory()->admin()->create();
        $guru = User::factory()->create();
        Attendance::create([
            'user_id' => $guru->id,
            'date' => today(),
            'check_in_at' => now()->setTime(7, 0),
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ]);

        $building = Building::factory()->create(['name' => 'Gedung Ketat']);
        $room = Room::factory()->create([
            'building_id' => $building->id,
            'code' => 'KT-01',
            'name' => 'Lab Presisi',
            'latitude' => -6.2087500,
            'longitude' => 106.8455800,
            'radius_meters' => 8,
        ]);
        $qr = app(QrTokenService::class)->makeRoomPayload($room);

        // 1. Akurasi GPS terlalu kasar (80m > 35m) walaupun koordinat dekat -> ditolak (422)
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $qr,
                'latitude' => -6.2087510,
                'longitude' => 106.8455810,
                'accuracy' => 80,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // 2. Posisi ~22m dari koordinat ruangan (lebih dari 8m + 2m = 10m) -> ditolak (422)
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $qr,
                'latitude' => -6.2089500,
                'longitude' => 106.8455800,
                'accuracy' => 8,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // 3. Posisi tepat di ruangan (~0.15m <= 8m) dengan akurasi baik (8m <= 35m) -> diterima (200)
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $qr,
                'latitude' => -6.2087510,
                'longitude' => 106.8455810,
                'accuracy' => 8,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'action' => 'entered']);

        // 4. Admin dapat mengkalibrasi koordinat & radius ketat ruangan (misal 5m)
        $this->actingAs($admin)
            ->put(route('admin.rooms.update', $room), [
                'building_id' => $building->id,
                'floor' => $room->floor,
                'code' => $room->code,
                'name' => $room->name,
                'type' => $room->type,
                'iso_x' => $room->iso_x,
                'iso_y' => $room->iso_y,
                'iso_w' => $room->iso_w,
                'iso_h' => $room->iso_h,
                'latitude' => -6.2088000,
                'longitude' => 106.8456000,
                'radius_meters' => 5,
            ])
            ->assertRedirect();

        $room->refresh();
        $this->assertSame(5, $room->radius_meters);
    }

    public function test_virtual_map_search_payload_includes_live_member_statuses_and_room_locations(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Pencari']);
        $building = Building::factory()->create(['name' => 'Gedung Utara', 'code' => 'GD-U']);
        $room = Room::factory()->create([
            'building_id' => $building->id,
            'code' => 'U-101',
            'name' => 'Ruang Matematika',
            'floor' => 1,
        ]);

        $guruInRoom = User::factory()->create(['name' => 'Budi Santoso']);
        $staffCheckedIn = User::factory()->staff()->create([
            'name' => 'Siti Aminah',
            'work_room_id' => $room->id,
        ]);
        $guruAbsent = User::factory()->guruTidakTetap()->create(['name' => 'Rina Honorer']);

        Attendance::create([
            'user_id' => $staffCheckedIn->id,
            'date' => today(),
            'check_in_at' => now()->setTime(7, 5),
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ]);

        RoomActivity::create([
            'user_id' => $guruInRoom->id,
            'room_id' => $room->id,
            'entered_at' => now()->subMinutes(10),
            'last_gps_status' => GpsStatus::Valid,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('map.index'))
            ->assertOk()
            ->assertSee('Cari nama guru / staff', false)
            ->assertSee('focusMember', false);

        $liveResponse = $this->actingAs($admin)
            ->getJson(route('map.live'))
            ->assertOk();

        $members = collect($liveResponse->json('members'));
        $budi = $members->firstWhere('user_id', $guruInRoom->id);
        $siti = $members->firstWhere('user_id', $staffCheckedIn->id);
        $rina = $members->firstWhere('user_id', $guruAbsent->id);

        $this->assertSame('in_room', $budi['presence_status']);
        $this->assertSame($room->id, $budi['room_id']);
        $this->assertSame('checked_in', $siti['presence_status']);
        $this->assertSame($room->id, $siti['work_room_id']);
        $this->assertSame('not_present', $rina['presence_status']);
        $this->assertSame('GTT', $rina['employment_short']);
    }
}
