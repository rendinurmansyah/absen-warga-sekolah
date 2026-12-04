<?php

namespace Tests\Feature;

use App\Enums\GpsStatus;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use App\Services\QrTokenService;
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

        // Sekarang boleh masuk Room B
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), ['qr_payload' => $qrB])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'action' => 'entered',
            ]);
    }
}
