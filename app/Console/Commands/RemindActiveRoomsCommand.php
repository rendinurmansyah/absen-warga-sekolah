<?php

namespace App\Console\Commands;

use App\Models\RoomActivity;
use App\Models\Setting;
use App\Services\WebPushService;
use Illuminate\Console\Command;

class RemindActiveRoomsCommand extends Command
{
    protected $signature = 'rooms:remind-active';

    protected $description = 'Kirim pengingat Web Push kepada guru/staff di ruangan aktif yang sinyal GPS-nya sudah standby lama';

    public function handle(WebPushService $webPushService): int
    {
        $minutes = max(5, (int) Setting::getValue('room_reminder_minutes', '30'));
        $cutoff = now()->subMinutes($minutes);

        $activities = RoomActivity::query()
            ->with(['user.pushSubscriptions', 'room'])
            ->where('status', 'active')
            ->where(function ($q) use ($cutoff): void {
                $q->whereNull('last_gps_at')
                    ->where('entered_at', '<=', $cutoff)
                    ->orWhere('last_gps_at', '<=', $cutoff);
            })
            ->where(function ($q) use ($cutoff): void {
                $q->whereNull('last_push_reminded_at')
                    ->orWhere('last_push_reminded_at', '<=', $cutoff);
            })
            ->get();

        $notified = 0;

        foreach ($activities as $act) {
            if (! $act->user || $act->user->pushSubscriptions->isEmpty()) {
                continue;
            }

            $roomName = $act->room?->name ?? 'Ruangan';
            $sent = $webPushService->sendToUser($act->user, [
                'title' => 'Konfirmasi Lokasi di '.$roomName,
                'body' => "Sesi Anda di {$roomName} masih aktif. Ketuk notifikasi untuk perbarui GPS atau scan keluar.",
                'url' => '/ruangan',
                'tag' => 'room-reminder-'.$act->id,
            ]);

            if ($sent > 0) {
                $act->update(['last_push_reminded_at' => now()]);
                $notified++;
            }
        }

        $this->info("Pengingat Web Push terkirim ke {$notified} pengguna aktif.");

        return self::SUCCESS;
    }
}
