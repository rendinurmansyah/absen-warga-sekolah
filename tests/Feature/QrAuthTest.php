<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\QrTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_only_supports_qr_and_has_no_password_field(): void
    {
        User::factory()->create(['name' => 'Pegawai Uji']);

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertDontSee('type="password"', false);
        $response->assertDontSee('Mode Demo Lokal');
        $response->assertDontSee('Simulasi Scan Kartu');
        $response->assertSee('Scanner Kartu Login');
    }

    public function test_fresh_database_seeder_contains_only_clean_admin_and_no_demo_activity(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'nip' => 'ADM001',
            'role' => UserRole::Admin->value,
        ]);
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseCount('room_activities', 0);
        $this->assertDatabaseCount('schedules', 0);
        $this->assertDatabaseCount('leave_reports', 0);
    }

    public function test_users_can_login_with_valid_encrypted_qr_payload(): void
    {
        $qrService = app(QrTokenService::class);

        $guru = User::factory()->create(['role' => UserRole::Guru]);
        $petugas = User::factory()->petugas()->create();
        $kurikulum = User::factory()->kurikulum()->create();
        $kepsek = User::factory()->kepsek()->create();
        $admin = User::factory()->admin()->create();

        $this->assertSame('Staf Kepegawaian', UserRole::Petugas->label());
        $this->assertSame('Kepala Sekolah', UserRole::Kepsek->label());
        $this->assertSame('Kurikulum', UserRole::Kurikulum->label());

        $this->postJson(route('login.qr'), [
            'qr_payload' => $qrService->makeLoginPayload($guru),
        ])->assertOk()->assertJson([
            'success' => true,
            'redirect' => route('home'),
        ]);
        $this->assertAuthenticatedAs($guru);
        auth()->logout();

        $this->postJson(route('login.qr'), [
            'qr_payload' => $qrService->makeLoginPayload($petugas),
        ])->assertOk()->assertJson([
            'success' => true,
            'redirect' => route('petugas.monitoring'),
        ]);
        auth()->logout();

        $this->postJson(route('login.qr'), [
            'qr_payload' => $qrService->makeLoginPayload($kurikulum),
        ])->assertOk()->assertJson([
            'success' => true,
            'redirect' => route('assignments.index'),
        ]);
        auth()->logout();

        $this->postJson(route('login.qr'), [
            'qr_payload' => $qrService->makeLoginPayload($kepsek),
        ])->assertOk()->assertJson([
            'success' => true,
            'redirect' => route('reports.index'),
        ]);
        auth()->logout();

        $this->postJson(route('login.qr'), [
            'qr_payload' => $qrService->makeLoginPayload($admin),
        ])->assertOk()->assertJson([
            'success' => true,
            'redirect' => route('admin.dashboard'),
        ]);
    }

    public function test_invalid_or_revoked_qr_payload_is_rejected(): void
    {
        $qrService = app(QrTokenService::class);
        $user = User::factory()->create();
        $oldPayload = $qrService->makeLoginPayload($user);

        // Tampered payload
        $this->postJson(route('login.qr'), [
            'qr_payload' => 'AWS1:invalid-cipher-text',
        ])->assertStatus(422)->assertJson(['success' => false]);

        // Revoked after token_version bump
        $user->update(['token_version' => 2]);

        $this->postJson(route('login.qr'), [
            'qr_payload' => $oldPayload,
        ])->assertStatus(422)->assertJson(['success' => false]);
        $this->assertGuest();
    }

    public function test_artisan_qr_admin_command_bootstraps_admin_and_files(): void
    {
        $testDir = storage_path('framework/testing/qr-admin-test');

        $this->artisan('qr:admin', [
            '--nip' => 'ADM999',
            '--name' => 'Super Admin',
            '--output-dir' => $testDir,
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'nip' => 'ADM999',
            'role' => UserRole::Admin->value,
        ]);
        $this->assertFileExists($testDir.DIRECTORY_SEPARATOR.'admin-qr-login.png');
        $this->assertFileExists($testDir.DIRECTORY_SEPARATOR.'admin-qr-card.html');
    }
}
