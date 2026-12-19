<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EarlyCheckoutReasonType;
use App\Enums\EarlyCheckoutStatus;
use App\Enums\GpsStatus;
use App\Models\Attendance;
use App\Models\Building;
use App\Models\EarlyCheckoutRequest;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\Schedule;
use App\Models\Setting;
use App\Models\User;
use App\Services\QrTokenService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EarlyCheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::setValue('attendance_qr_token', 'GATE-EARLY-TOKEN');
        Setting::setValue('check_in_start', '06:00');
        Setting::setValue('check_in_end', '08:30');
        Setting::setValue('late_after', '07:15');
        Setting::setValue('check_out_start', '13:30');
        Setting::setValue('check_out_end', '17:30');
    }

    public function test_guru_requires_approval_then_must_scan_gate_qr_to_complete_early_checkout(): void
    {
        $kurikulum = User::factory()->kurikulum()->create(['name' => 'Bu Kurikulum']);
        $guru = User::factory()->create(['name' => 'Pak Guru GTY']);
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $gateQr = app(QrTokenService::class)->makeGatePayload();

        $now = CarbonImmutable::today();
        CarbonImmutable::setTestNow($now->setTime(7, 0));

        // 1. Belum absen masuk -> pengajuan ditolak
        $this->actingAs($guru)
            ->post(route('early-checkout.store'), [
                'reason_type' => EarlyCheckoutReasonType::Sakit->value,
                'reason' => 'Sakit kepala mendadak.',
            ])
            ->assertSessionHasErrors('early_checkout');

        // 2. Scan absen masuk pukul 07:00
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk();

        // Guru juga sedang aktif di ruangan
        RoomActivity::create([
            'user_id' => $guru->id,
            'room_id' => $room->id,
            'entered_at' => $now->setTime(8, 0),
            'last_gps_status' => GpsStatus::Valid,
            'status' => 'active',
        ]);

        // 3. Halaman /izin (Menu Lapor) menampilkan form izin pulang awal & halaman /absen menampilkan tautan ke Menu Lapor
        $this->actingAs($guru)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Ajukan Izin Pulang Awal di Menu Lapor');

        $this->actingAs($guru)
            ->get(route('leave.index', ['tab' => 'pulang-awal']))
            ->assertOk()
            ->assertSee('Pengajuan Izin Pulang Lebih Awal')
            ->assertSee(route('early-checkout.store'), false);

        // Guru mengajukan izin pulang lebih awal pukul 10:00 lewat Menu Lapor
        CarbonImmutable::setTestNow($now->setTime(10, 0));
        $this->actingAs($guru)
            ->post(route('early-checkout.store'), [
                'reason_type' => EarlyCheckoutReasonType::Sakit->value,
                'reason' => 'Demam tinggi, perlu pulang istirahat.',
            ])
            ->assertRedirect(route('leave.index', ['tab' => 'pulang-awal']));

        $req = EarlyCheckoutRequest::query()->where('user_id', $guru->id)->firstOrFail();
        $this->assertSame(EarlyCheckoutStatus::Pending, $req->status);

        // 4. Scan pulang sebelum disetujui -> ditolak (422)
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // 5. Guru biasa / Kepsek tidak boleh menyetujui
        $kepsek = User::factory()->kepsek()->create();
        $this->actingAs($guru)->post(route('early-checkout.approve', $req))->assertForbidden();
        $this->actingAs($kepsek)->post(route('early-checkout.approve', $req))->assertForbidden();

        // 6. Kurikulum menyetujui pengajuan (absensi tetap belum sah sampai guru scan QR pulang!)
        $this->actingAs($kurikulum)
            ->post(route('early-checkout.approve', $req), [
                'review_note' => 'Lekas sembuh, kelas sudah dititipkan.',
            ])
            ->assertRedirect();

        $req->refresh();
        $this->assertSame(EarlyCheckoutStatus::Approved, $req->status);
        $this->assertNull($req->checked_out_at);

        $attendance = Attendance::query()->where('user_id', $guru->id)->firstOrFail();
        $this->assertFalse($attendance->is_valid);
        $this->assertSame(1, $attendance->scan_count);

        // 7. Guru wajib melakukan scan QR Gerbang Pulang (scan ke-2) dengan GPS aktif pukul 10:15 -> SAH!
        CarbonImmutable::setTestNow($now->setTime(10, 15));
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_out']);

        $attendance->refresh();
        $req->refresh();
        $this->assertTrue($attendance->is_valid);
        $this->assertSame(2, $attendance->scan_count);
        $this->assertSame(AttendanceStatus::PulangCepat, $attendance->status);
        $this->assertNotNull($req->checked_out_at);
        $this->assertStringContainsString('Bu Kurikulum', (string) $attendance->notes);

        // Sesi ruangan aktif otomatis tertutup
        $this->assertDatabaseHas('room_activities', [
            'user_id' => $guru->id,
            'status' => 'completed',
        ]);

        // Scan ke-3 tetap ditolak
        CarbonImmutable::setTestNow($now->setTime(11, 0));
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422);

        CarbonImmutable::setTestNow();
    }

    public function test_staff_and_gtt_can_use_early_checkout_and_kepegawaian_can_approve_or_reject(): void
    {
        $kepegawaian = User::factory()->petugas()->create(['name' => 'Staf Kepegawaian']);
        $staff = User::factory()->staff()->create(['name' => 'Staff TU']);
        $gtt = User::factory()->guruTidakTetap()->create(['name' => 'Guru GTT']);
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $gateQr = app(QrTokenService::class)->makeGatePayload();

        $now = CarbonImmutable::today();

        // GTT punya jadwal 09:00 - 15:00
        Schedule::create([
            'user_id' => $gtt->id,
            'room_id' => $room->id,
            'day_of_week' => $now->dayOfWeekIso,
            'start_time' => '09:00:00',
            'end_time' => '15:00:00',
            'subject_name' => 'Bahasa Indonesia',
            'class_name' => 'XI-1',
        ]);

        // Staff masuk 07:00, ajukan pulang awal lalu dibatalkan sendiri
        CarbonImmutable::setTestNow($now->setTime(7, 0));
        $this->actingAs($staff)->postJson(route('attendance.scan'), [
            'qr_payload' => $gateQr,
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
        ])->assertOk();

        $this->actingAs($staff)->post(route('early-checkout.store'), [
            'reason_type' => EarlyCheckoutReasonType::UrusanKeluarga->value,
            'reason' => 'Mengantar keluarga ke RS.',
        ])->assertRedirect();

        $staffReq = EarlyCheckoutRequest::query()->where('user_id', $staff->id)->firstOrFail();

        // Kepegawaian menolak pengajuan pertama, lalu Staff bisa ajukan ulang & disetujui
        $this->actingAs($kepegawaian)->post(route('early-checkout.reject', $staffReq), [
            'review_note' => 'Mohon selesaikan berkas dulu.',
        ])->assertRedirect();

        $staffReq->refresh();
        $this->assertSame(EarlyCheckoutStatus::Rejected, $staffReq->status);

        $this->actingAs($staff)->post(route('early-checkout.store'), [
            'reason_type' => EarlyCheckoutReasonType::UrusanKeluarga->value,
            'reason' => 'Berkas sudah selesai, izin pulang ke RS.',
        ])->assertRedirect();

        $staffReq2 = EarlyCheckoutRequest::query()->where('user_id', $staff->id)->latest('id')->firstOrFail();
        $this->actingAs($kepegawaian)->post(route('early-checkout.approve', $staffReq2))->assertRedirect();

        CarbonImmutable::setTestNow($now->setTime(11, 0));
        $this->actingAs($staff)->postJson(route('attendance.scan'), [
            'qr_payload' => $gateQr,
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
        ])->assertOk();

        $this->assertDatabaseHas('attendances', [
            'user_id' => $staff->id,
            'status' => AttendanceStatus::PulangCepat->value,
            'is_valid' => true,
        ]);

        // GTT masuk pukul 08:45, ajukan pulang awal, disetujui Staf Kepegawaian, scan pulang pukul 12:00 (sebelum 15:00)
        CarbonImmutable::setTestNow($now->setTime(8, 45));
        $this->actingAs($gtt)->postJson(route('attendance.scan'), [
            'qr_payload' => $gateQr,
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
        ])->assertOk();

        CarbonImmutable::setTestNow($now->setTime(11, 30));
        $this->actingAs($gtt)->post(route('early-checkout.store'), [
            'reason_type' => EarlyCheckoutReasonType::KeperluanMendesak->value,
            'reason' => 'Keperluan keluarga mendadak.',
        ])->assertRedirect();

        $gttReq = EarlyCheckoutRequest::query()->where('user_id', $gtt->id)->firstOrFail();
        $this->actingAs($kepegawaian)->post(route('early-checkout.approve', $gttReq))->assertRedirect();

        CarbonImmutable::setTestNow($now->setTime(12, 0));
        $this->actingAs($gtt)->postJson(route('attendance.scan'), [
            'qr_payload' => $gateQr,
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
        ])->assertOk();

        $this->assertDatabaseHas('attendances', [
            'user_id' => $gtt->id,
            'status' => AttendanceStatus::PulangCepat->value,
            'is_valid' => true,
        ]);

        // Verifikasi halaman laporan & export Excel berjalan normal
        $this->actingAs($kepegawaian)->get(route('reports.index'))->assertOk()->assertSee('Persetujuan Izin Pulang Lebih Awal');
        $this->actingAs($kepegawaian)->get(route('reports.export'))->assertOk();

        CarbonImmutable::setTestNow();
    }
}
