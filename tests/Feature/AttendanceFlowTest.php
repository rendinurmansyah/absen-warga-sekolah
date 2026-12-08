<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\OutOfSchoolPermit;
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

        // Scan tanpa GPS untuk non-admin ditolak (422)
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(7, 0));
        $this->actingAs($user)
            ->postJson(route('attendance.scan'), ['qr_payload' => $gateQr])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Scan 1: Masuk tepat waktu (07:00) dengan GPS aktif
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
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Scan 2 tanpa GPS ditolak (422)
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(14, 15));
        $this->actingAs($user)
            ->postJson(route('attendance.scan'), ['qr_payload' => $gateQr])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Scan 2: Pulang di jam pulang (14:15) dengan GPS aktif -> Sah
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(14, 15));
        $this->actingAs($user)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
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
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        CarbonImmutable::setTestNow();
    }

    public function test_out_of_school_permit_barcode_is_separate_from_checkout_and_records_depart_return(): void
    {
        Setting::setValue('out_permit_qr_token', 'OUT-TEST-TOKEN');
        $admin = User::factory()->admin()->create();
        $guru = User::factory()->create(['name' => 'Guru Lapangan']);

        $qrService = app(QrTokenService::class);
        $gateQr = $qrService->makeGatePayload();
        $outPermitQr = $qrService->makeOutPermitPayload();

        // Admin dapat melihat QR Izin Keluar di Pusat Cetak QR
        $this->actingAs($admin)
            ->get(route('admin.qr-center'))
            ->assertOk()
            ->assertSee('IZIN KELUAR &amp; PEMBELAJARAN LUAR SEKOLAH', false)
            ->assertSee('Bukan Scan Pulang')
            ->assertViewHas('outPermitPayload');

        // Guru belum scan masuk -> ditolak (422)
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(9, 15));
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $outPermitQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
                'permit_type' => OutOfSchoolPermit::TypePembelajaranLuar,
                'permit_note' => 'Kunjungan Industri RPL',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Guru scan absen masuk pada 07:00
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(7, 0));
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_in']);

        // Scan QR Izin Keluar pada 09:30 -> tercatat keluar, BUKAN scan pulang
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(9, 30));
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $outPermitQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
                'permit_type' => OutOfSchoolPermit::TypePembelajaranLuar,
                'permit_note' => 'Kunjungan Industri RPL',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'type' => 'out_permit_depart',
                'out_permit' => [
                    'status' => 'active',
                    'permit_type' => OutOfSchoolPermit::TypePembelajaranLuar,
                    'destination_or_note' => 'Kunjungan Industri RPL',
                ],
            ]);

        // Pastikan absensi harian tetap belum pulang (scan_count = 1, check_out_at = null)
        $this->assertDatabaseHas('attendances', [
            'user_id' => $guru->id,
            'scan_count' => 1,
            'check_out_at' => null,
            'status' => AttendanceStatus::BelumPulang->value,
        ]);

        // Scan QR Izin Keluar kedua pada 11:45 -> kembali ke sekolah
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(11, 45));
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $outPermitQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'type' => 'out_permit_return',
                'out_permit' => [
                    'status' => 'completed',
                ],
            ]);

        // Guru masih bisa scan pulang pada 14:15 sehingga absensi SAH
        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(14, 15));
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_out']);

        // Laporan & Excel menampilkan catatan izin keluar per user
        $this->actingAs($admin)
            ->get(route('reports.index', ['user_id' => $guru->id]))
            ->assertOk()
            ->assertSee('Kunjungan Industri RPL');

        $exportResponse = $this->actingAs($admin)->get(route('reports.export', ['user_id' => $guru->id]));
        $exportResponse->assertOk();
        $this->assertStringStartsWith('PK', $exportResponse->getContent());

        CarbonImmutable::setTestNow();
    }

    public function test_upload_image_barcode_option_is_disabled_on_all_scan_pages(): void
    {
        $user = User::factory()->create();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Upload Gambar QR');

        $this->actingAs($user)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertDontSee('Upload Gambar QR');

        $this->actingAs($user)
            ->get(route('rooms.scan.index'))
            ->assertOk()
            ->assertDontSee('Upload Gambar QR');
    }

    public function test_attendance_scan_rejects_out_of_school_radius_or_poor_gps_accuracy(): void
    {
        Setting::setValue('school_lat', '-6.2087634');
        Setting::setValue('school_lng', '106.8455990');
        Setting::setValue('school_radius_meters', '30');
        Setting::setValue('gps_max_accuracy_meters', '35');

        $guru = User::factory()->create();
        $gateQr = app(QrTokenService::class)->makeGatePayload();

        CarbonImmutable::setTestNow(CarbonImmutable::today()->setTime(7, 0));

        // Di luar radius sekolah (~500m jauhnya) -> ditolak (422)
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2132000,
                'longitude' => 106.8455990,
                'accuracy' => 10,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Akurasi GPS buruk (120m > 35m) -> ditolak (422)
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087634,
                'longitude' => 106.8455990,
                'accuracy' => 120,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Lokasi di dalam radius sekolah & akurasi presisi tinggi (10m) -> diterima (200)
        $this->actingAs($guru)
            ->postJson(route('attendance.scan'), [
                'qr_payload' => $gateQr,
                'latitude' => -6.2087650,
                'longitude' => 106.8455990,
                'accuracy' => 10,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'type' => 'check_in']);

        CarbonImmutable::setTestNow();
    }
}
