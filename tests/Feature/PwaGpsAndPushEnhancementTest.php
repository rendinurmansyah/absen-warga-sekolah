<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\GpsStatus;
use App\Models\Attendance;
use App\Models\Building;
use App\Models\LocationLog;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\Setting;
use App\Models\User;
use App\Services\QrTokenService;
use App\Services\WebPushService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PwaGpsAndPushEnhancementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::setValue('attendance_qr_token', 'GATE-PWA-TOKEN');
        Setting::setValue('check_in_start', '06:00');
        Setting::setValue('check_in_end', '08:30');
        Setting::setValue('late_after', '07:15');
        Setting::setValue('check_out_start', '13:30');
        Setting::setValue('check_out_end', '17:30');
    }

    public function test_room_exit_and_checkout_auto_close_record_exit_gps_and_event_types(): void
    {
        $qrService = app(QrTokenService::class);
        $guru = User::factory()->create();
        $building = Building::factory()->create();
        $room = Room::factory()->create([
            'building_id' => $building->id,
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'radius_meters' => 30,
        ]);

        $now = CarbonImmutable::today();
        CarbonImmutable::setTestNow($now->setTime(7, 0));

        Attendance::create([
            'user_id' => $guru->id,
            'date' => $now->toDateString(),
            'check_in_at' => $now->setTime(7, 0),
            'scan_count' => 1,
            'status' => AttendanceStatus::BelumPulang,
            'is_late' => false,
            'is_valid' => false,
        ]);

        $roomQr = $qrService->makeRoomPayload($room);

        // 1. Masuk ruangan
        CarbonImmutable::setTestNow($now->setTime(8, 0));
        $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $roomQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
                'accuracy' => 8,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'action' => 'entered']);

        // 2. Heartbeat
        CarbonImmutable::setTestNow($now->setTime(8, 15));
        $this->actingAs($guru)
            ->postJson(route('rooms.heartbeat'), [
                'latitude' => -6.2087640,
                'longitude' => 106.8455995,
                'accuracy' => 9,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'active' => true]);

        // 3. Scan keluar ruangan -> mencatat GPS keluar di room_activities & location_logs
        CarbonImmutable::setTestNow($now->setTime(9, 0));
        $exitResponse = $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $roomQr,
                'latitude' => -6.2087680,
                'longitude' => 106.8456020,
                'accuracy' => 7,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'action' => 'exited']);

        $activityId = $exitResponse->json('activity.id');
        $activity = RoomActivity::query()->findOrFail($activityId);
        $this->assertEqualsWithDelta(-6.2087680, (float) $activity->exit_lat, 0.000001);
        $this->assertEqualsWithDelta(106.8456020, (float) $activity->exit_lng, 0.000001);

        $this->assertDatabaseHas('location_logs', [
            'room_activity_id' => $activityId,
            'event_type' => 'entered',
        ]);
        $this->assertDatabaseHas('location_logs', [
            'room_activity_id' => $activityId,
            'event_type' => 'heartbeat',
        ]);
        $this->assertDatabaseHas('location_logs', [
            'room_activity_id' => $activityId,
            'event_type' => 'exited',
        ]);

        // 4. Masuk lagi lalu langsung scan Absen Pulang -> auto-close mencatat GPS keluar
        CarbonImmutable::setTestNow($now->setTime(13, 0));
        $reenter = $this->actingAs($guru)
            ->postJson(route('rooms.scan.submit'), [
                'qr_payload' => $roomQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
                'accuracy' => 8,
            ])
            ->assertOk();
        $secondActivityId = $reenter->json('activity.id');

        CarbonImmutable::setTestNow($now->setTime(14, 15));
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $qrService->makeGatePayload(),
                'latitude' => -6.2087700,
                'longitude' => 106.8456100,
                'accuracy' => 10,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_out']);

        $secondActivity = RoomActivity::query()->findOrFail($secondActivityId);
        $this->assertSame('completed', $secondActivity->status);
        $this->assertEqualsWithDelta(-6.2087700, (float) $secondActivity->exit_lat, 0.000001);
        $this->assertSame(1, LocationLog::query()->where('room_activity_id', $secondActivityId)->where('event_type', 'auto_closed_checkout')->count());

        CarbonImmutable::setTestNow();
    }

    public function test_school_wifi_ip_and_signal_freshness_appear_in_virtual_map_live_payload(): void
    {
        Setting::setValue('school_wifi_ips', '192.168.10.0/24');

        $admin = User::factory()->admin()->create();
        $guruLive = User::factory()->create(['name' => 'Guru Live']);
        $guruStandby = User::factory()->create(['name' => 'Guru Standby']);
        $guruStale = User::factory()->create(['name' => 'Guru Stale']);

        $building = Building::factory()->create();
        $room = Room::factory()->create([
            'building_id' => $building->id,
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
            'radius_meters' => 30,
        ]);

        $actLive = RoomActivity::create([
            'user_id' => $guruLive->id,
            'room_id' => $room->id,
            'entered_at' => now()->subMinutes(10),
            'last_gps_status' => GpsStatus::Valid,
            'last_gps_at' => now()->subSeconds(10),
            'status' => 'active',
        ]);

        $this->actingAs($guruLive)
            ->withServerVariables(['REMOTE_ADDR' => '192.168.10.55'])
            ->postJson(route('rooms.heartbeat'), [
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
                'accuracy' => 6,
            ])
            ->assertOk()
            ->assertJson(['wifi_verified' => true]);

        $actStandby = RoomActivity::create([
            'user_id' => $guruStandby->id,
            'room_id' => $room->id,
            'entered_at' => now()->subMinutes(10),
            'last_gps_status' => GpsStatus::Valid,
            'last_gps_at' => now()->subMinutes(5),
            'status' => 'active',
        ]);

        $actStale = RoomActivity::create([
            'user_id' => $guruStale->id,
            'room_id' => $room->id,
            'entered_at' => now()->subMinutes(40),
            'last_gps_status' => GpsStatus::Valid,
            'last_gps_at' => now()->subMinutes(35),
            'status' => 'active',
        ]);

        $res = $this->actingAs($admin)->getJson(route('map.live'))->assertOk();
        $avatars = collect($res->json('avatars'));

        $liveItem = $avatars->firstWhere('activity_id', $actLive->id);
        $standbyItem = $avatars->firstWhere('activity_id', $actStandby->id);
        $staleItem = $avatars->firstWhere('activity_id', $actStale->id);

        $this->assertSame('live', $liveItem['signal_freshness']);
        $this->assertTrue($liveItem['wifi_verified']);
        $this->assertSame('standby', $standbyItem['signal_freshness']);
        $this->assertSame('stale', $staleItem['signal_freshness']);
    }

    public function test_user_can_subscribe_to_web_push_and_reminder_command_sends_encrypted_push(): void
    {
        $webPush = app(WebPushService::class);
        $samplePeerKey = $webPush->publicKey();
        $sampleAuth = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');

        $admin = User::factory()->admin()->create();
        $guru = User::factory()->create(['name' => 'Guru Push']);
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id, 'name' => 'Ruang IPA']);

        $this->actingAs($guru)
            ->postJson(route('push.subscribe'), [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint-123',
                'keys' => [
                    'p256dh' => $samplePeerKey,
                    'auth' => $sampleAuth,
                ],
                'content_encoding' => 'aes128gcm',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $guru->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-endpoint-123',
        ]);

        Setting::setValue('room_reminder_minutes', '30');

        $activity = RoomActivity::create([
            'user_id' => $guru->id,
            'room_id' => $room->id,
            'entered_at' => now()->subMinutes(45),
            'last_gps_status' => GpsStatus::Valid,
            'last_gps_at' => now()->subMinutes(40),
            'status' => 'active',
        ]);

        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response('', 201),
        ]);

        $this->artisan('rooms:remind-active')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(function ($request): bool {
            return str_starts_with($request->header('Authorization')[0] ?? '', 'vapid t=')
                && ($request->header('Content-Encoding')[0] ?? '') === 'aes128gcm'
                && strlen($request->body()) > 80;
        });

        $activity->refresh();
        $this->assertNotNull($activity->last_push_reminded_at);

        // Pemanggilan kedua langsung setelahnya tidak boleh mengirim ulang (cooldown aktif)
        $this->artisan('rooms:remind-active')->assertSuccessful();
        Http::assertSentCount(1);

        // Guru biasa dilarang memicu endpoint pengingat admin
        $this->actingAs($guru)
            ->postJson(route('map.remind', $activity))
            ->assertForbidden();

        // Admin dapat mengirim pengingat manual ke guru aktif
        $this->actingAs($admin)
            ->postJson(route('map.remind', $activity))
            ->assertOk()
            ->assertJson(['success' => true, 'sent_count' => 1]);

        Http::assertSentCount(2);
    }
}
