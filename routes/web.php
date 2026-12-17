<?php

use App\Http\Controllers\AcademicAssignmentController;
use App\Http\Controllers\Admin\MapStudioController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\QrLoginController;
use App\Http\Controllers\EarlyCheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaveReportController;
use App\Http\Controllers\MapSimulationController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomScanController;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('home')
        : redirect()->route('login');
});

Route::get('/install', function () {
    return view('install', [
        'schoolName' => Setting::getValue('school_name', 'Absensi Warga Sekolah'),
    ]);
})->name('install');

Route::get('/manifest.webmanifest', function () {
    $iconUrl = Setting::appIconUrl();
    $isCustom = $iconUrl !== '/icons/icon-192.png';

    return response()->json([
        'name' => Setting::appName(),
        'short_name' => Setting::appShortName(),
        'description' => 'Aplikasi absensi warga sekolah berbasis QR Code terenkripsi, GPS, dan Virtual Map Sekolah.',
        'start_url' => '/home',
        'scope' => '/',
        'display' => 'standalone',
        'orientation' => 'portrait',
        'background_color' => '#0f172a',
        'theme_color' => '#1d4ed8',
        'icons' => $isCustom ? [
            [
                'src' => $iconUrl,
                'sizes' => '192x192 512x512',
                'purpose' => 'any maskable',
            ],
        ] : [
            [
                'src' => '/icons/icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
            [
                'src' => '/icons/icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
        ],
    ], 200, ['Content-Type' => 'application/manifest+json']);
})->name('manifest');

Route::get('/media/{path}', function (string $path) {
    $normalized = ltrim(str_replace('..', '', $path), '/');
    if (! preg_match('/^(user-photos|building-maps|leave-attachments|early-checkout-attachments|app-icons)\/[^\/]+$/', $normalized)) {
        abort(404);
    }
    if (! Storage::disk('public')->exists($normalized)) {
        abort(404);
    }

    return Storage::disk('public')->response($normalized);
})->where('path', '.*')->name('media.public');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [QrLoginController::class, 'showLogin'])->name('login');
    Route::post('/login/qr', [QrLoginController::class, 'authenticate'])->name('login.qr');
});

Route::middleware(['auth', 'role'])->group(function (): void {
    Route::post('/logout', [QrLoginController::class, 'logout'])->name('logout');

    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::put('/home/profile', [HomeController::class, 'updateProfile'])->name('profile.update');

    Route::get('/absen', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/absen/scan', [AttendanceController::class, 'scan'])->name('attendance.scan');
    Route::post('/absen/izin-pulang-awal', [EarlyCheckoutController::class, 'store'])->name('early-checkout.store');
    Route::delete('/absen/izin-pulang-awal/{earlyCheckoutRequest}', [EarlyCheckoutController::class, 'cancel'])->name('early-checkout.cancel');

    Route::get('/ruangan', [RoomScanController::class, 'index'])->name('rooms.scan.index');
    Route::post('/ruangan/scan', [RoomScanController::class, 'scan'])->name('rooms.scan.submit');
    Route::post('/ruangan/heartbeat', [RoomScanController::class, 'heartbeat'])->name('rooms.heartbeat');

    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/subscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    Route::get('/izin', [LeaveReportController::class, 'index'])->name('leave.index');
    Route::post('/izin', [LeaveReportController::class, 'store'])->name('leave.store');
    Route::post('/izin/{leaveReport}/wa-sent', [LeaveReportController::class, 'markWaSent'])->name('leave.wa-sent');
});

Route::middleware(['auth', 'role:admin,kepsek,kurikulum,petugas'])->group(function (): void {
    Route::get('/petugas/monitoring', [ReportController::class, 'index'])->name('petugas.monitoring');

    Route::get('/map', [MapSimulationController::class, 'index'])->name('map.index');
    Route::get('/api/map/live', [MapSimulationController::class, 'liveData'])->name('map.live');
    Route::post('/api/map/remind/{roomActivity}', [PushSubscriptionController::class, 'remindRoomActivity'])->name('map.remind');

    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export');

    Route::get('/penugasan', [AcademicAssignmentController::class, 'index'])->name('assignments.index');
});

Route::middleware(['auth', 'role:admin,kurikulum,petugas'])->group(function (): void {
    Route::post('/penugasan/absen-khusus/{user}', [AcademicAssignmentController::class, 'toggleSpecialAttendance'])
        ->name('assignments.special-attendance.toggle');
    Route::post('/penugasan/absen-khusus-massal', [AcademicAssignmentController::class, 'bulkSpecialAttendance'])
        ->name('assignments.special-attendance.bulk');
    Route::post('/izin-pulang-awal/{earlyCheckoutRequest}/approve', [EarlyCheckoutController::class, 'approve'])
        ->name('early-checkout.approve');
    Route::post('/izin-pulang-awal/{earlyCheckoutRequest}/reject', [EarlyCheckoutController::class, 'reject'])
        ->name('early-checkout.reject');
});

Route::middleware(['auth', 'role:admin,kurikulum'])->group(function (): void {
    Route::post('/penugasan/jadwal', [AcademicAssignmentController::class, 'storeSchedule'])->name('assignments.schedules.store');
    Route::post('/penugasan/jadwal/import', [AcademicAssignmentController::class, 'importSchedules'])->name('assignments.schedules.import');
    Route::get('/penugasan/jadwal/template', [AcademicAssignmentController::class, 'downloadScheduleCsvTemplate'])->name('assignments.schedules.template');
    Route::delete('/penugasan/jadwal/{schedule}', [AcademicAssignmentController::class, 'destroySchedule'])->name('assignments.schedules.destroy');
});

Route::middleware(['auth', 'role:admin,petugas'])->group(function (): void {
    Route::put('/penugasan/staff/{user}', [AcademicAssignmentController::class, 'updateStaffWorkroom'])->name('assignments.staff.update');

    Route::get('/dokumentasi', [MasterDataController::class, 'documentation'])->name('docs.index');

    Route::get('/admin/users', [MasterDataController::class, 'users'])->name('admin.users');
    Route::post('/admin/users', [MasterDataController::class, 'storeUser'])->name('admin.users.store');
    Route::put('/admin/users/{user}', [MasterDataController::class, 'updateUser'])->name('admin.users.update');
    Route::delete('/admin/users/{user}', [MasterDataController::class, 'destroyUser'])->name('admin.users.destroy');
    Route::post('/admin/users/{user}/regenerate-qr', [MasterDataController::class, 'regenerateUserQr'])->name('admin.users.regenerate-qr');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [MasterDataController::class, 'dashboard'])->name('dashboard');

        Route::get('/rooms', [MasterDataController::class, 'rooms'])->name('rooms');
        Route::get('/map-studio', [MapStudioController::class, 'index'])->name('map-studio');
        Route::post('/map-studio/import', [MapStudioController::class, 'import'])->name('map-studio.import');
        Route::post('/map-studio/upload', [MapStudioController::class, 'uploadFloorplan'])->name('map-studio.upload');
        Route::post('/buildings', [MasterDataController::class, 'storeBuilding'])->name('buildings.store');
        Route::put('/buildings/{building}', [MasterDataController::class, 'updateBuilding'])->name('buildings.update');
        Route::post('/rooms', [MasterDataController::class, 'storeRoom'])->name('rooms.store');
        Route::put('/rooms/{room}', [MasterDataController::class, 'updateRoom'])->name('rooms.update');
        Route::delete('/rooms/{room}', [MasterDataController::class, 'destroyRoom'])->name('rooms.destroy');
        Route::post('/rooms/{room}/regenerate-qr', [MasterDataController::class, 'regenerateRoomQr'])->name('rooms.regenerate-qr');

        Route::get('/qr-center', [MasterDataController::class, 'qrCenter'])->name('qr-center');

        Route::get('/imports', [MasterDataController::class, 'imports'])->name('imports');
        Route::post('/imports/users', [MasterDataController::class, 'importUsersCsv'])->name('imports.users');
        Route::post('/imports/rooms', [MasterDataController::class, 'importRoomsCsv'])->name('imports.rooms');
        Route::post('/imports/schedules', [MasterDataController::class, 'importSchedulesCsv'])->name('imports.schedules');
        Route::get('/imports/template/{type}', [MasterDataController::class, 'downloadCsvTemplate'])->name('imports.template');

        Route::get('/settings', [MasterDataController::class, 'settings'])->name('settings');
        Route::post('/settings', [MasterDataController::class, 'updateSettings'])->name('settings.update');
        Route::get('/version-log', [MasterDataController::class, 'versionLog'])->name('version-log');
    });
