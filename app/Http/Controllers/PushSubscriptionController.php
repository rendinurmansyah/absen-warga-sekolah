<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Models\RoomActivity;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function __construct(private WebPushService $webPushService) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'max:30'],
        ]);

        $endpoint = $validated['endpoint'];
        $subscription = PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]
        );

        return response()->json([
            'success' => true,
            'id' => $subscription->id,
            'message' => 'Pengingat lokasi Web Push aktif di perangkat ini.',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
        ]);

        PushSubscription::query()
            ->where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $validated['endpoint']))
            ->delete();

        return response()->json(['success' => true]);
    }

    public function remindRoomActivity(RoomActivity $roomActivity): JsonResponse
    {
        if ($roomActivity->status !== 'active' || ! $roomActivity->user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi ruangan sudah berakhir.',
            ], 422);
        }

        $roomName = $roomActivity->room?->name ?? 'Ruangan';
        $sent = $this->webPushService->sendToUser($roomActivity->user, [
            'title' => 'Verifikasi Lokasi Ruangan',
            'body' => "Anda masih aktif di {$roomName}. Ketuk untuk memperbarui lokasi GPS atau scan keluar.",
            'url' => route('rooms.scan.index', [], false),
            'tag' => 'room-reminder-'.$roomActivity->id,
        ]);

        $roomActivity->update(['last_push_reminded_at' => now()]);

        return response()->json([
            'success' => true,
            'sent_count' => $sent,
            'message' => $sent > 0
                ? "Pengingat Web Push terkirim ke {$roomActivity->user->name}."
                : "{$roomActivity->user->name} belum mengaktifkan notifikasi Web Push di perangkatnya.",
        ]);
    }
}
