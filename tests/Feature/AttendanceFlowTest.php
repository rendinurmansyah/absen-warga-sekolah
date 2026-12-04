<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Setting;
use App\Models\User;
use App\Services\QrTokenService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::setValue('attendance_qr_token', 'GATE-TEST-TOKEN');
        Setting::setValue('check_in_start', '06:00');
        Setting::setValue('check_in_end', '08:30');
        Setting::setValue('late_after', '07:15');
        Setting::setValue('check_out_start', '13:30');
        Setting::setValue('check_out_end', '17:30');
    }

    public function test_scan_outside_allowed_time_window_is_rejected(): void
    {
        $user = User::factory()->create();
        $gateQr = app(QrTokenService::class)->makeGatePayload();

        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(10, 0));

        $this->actingAs($user)
            ->postJson(route('attendance.scan'), ['qr_payload' => $gateQr])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertDatabaseCount('attendances', 0);
        CarbonImmutable::setTestNow();
    }

    public function test_check_in_and_check_out_max_two_scans_enforced(): void
    {
        $user = User::factory()->create();
        $gateQr = app(QrTokenService::class)->makeGatePayload();

        // Scan 1: Masuk tepat waktu (07:00)
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(7, 0));
        $this->actingAs($user)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_in']);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'scan_count' => 1,
            'is_valid' => false,
            'is_late' => false,
            'status' => AttendanceStatus::BelumPulang->value,
        ]);

        // Scan ulang di jam masuk ditolak
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(7, 30));
        $this->actingAs($user)
            ->postJson(route('attendance.scan'), ['qr_payload' => $gateQr])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Scan 2: Pulang di jam pulang (14:15) -> Sah
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(14, 15));
        $this->actingAs($user)
            ->postJson(route('attendance.scan'), ['qr_payload' => $gateQr])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_out']);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'scan_count' => 2,
            'is_valid' => true,
            'status' => AttendanceStatus::Sah->value,
        ]);

        // Scan 3: Ditolak (maksimal 2 kali)
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(15, 0));
        $this->actingAs($user)
            ->postJson(route('attendance.scan'), ['qr_payload' => $gateQr])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        CarbonImmutable::setTestNow();
    }
}
