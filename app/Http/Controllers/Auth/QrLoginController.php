<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\QrTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class QrLoginController extends Controller
{
    public function __construct(private QrTokenService $qrTokenService) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        $demoUsers = collect();
        if (app()->isLocal()) {
            $demoUsers = User::query()
                ->where('is_active', true)
                ->orderBy('role')
                ->orderBy('name')
                ->get()
                ->map(function (User $user): array {
                    $payload = $this->qrTokenService->makeLoginPayload($user);

                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'role' => $user->role->label(),
                        'nip' => $user->nip,
                        'payload' => $payload,
                        'svg' => $this->qrTokenService->renderSvg($payload, 'w-28 h-28'),
                    ];
                });
        }

        return view('auth.qr-login', [
            'schoolName' => Setting::getValue('school_name', 'Absensi Warga Sekolah'),
            'demoUsers' => $demoUsers,
        ]);
    }

    public function authenticate(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'qr_payload' => ['required', 'string', 'max:2048'],
        ]);

        $user = $this->qrTokenService->resolveLoginUser($validated['qr_payload']);

        if (! $user) {
            $message = 'QR Code tidak valid, sudah kedaluwarsa, atau akun dinonaktifkan.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->withErrors(['qr' => $message]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $redirectTo = match ($user->role->value) {
            'admin' => route('admin.dashboard'),
            'kepsek' => route('reports.index'),
            'kurikulum' => route('assignments.index'),
            'petugas' => route('petugas.monitoring'),
            default => route('home'),
        };

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Login berhasil. Selamat datang, '.$user->name.'!',
                'redirect' => $redirectTo,
            ]);
        }

        return redirect()->intended($redirectTo);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
