<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\QrTokenService;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateAdminQrCommand extends Command
{
    protected $signature = 'qr:admin
                            {--nip=ADM001 : NIP/ID Admin}
                            {--name=Administrator Sekolah : Nama Admin jika akun baru dibuat}
                            {--reset : Putar ulang secret QR sehingga kartu admin lama tidak berlaku}';

    protected $description = 'Generate kartu QR login terenkripsi untuk Admin pertama / pemulihan akses Admin';

    public function handle(QrTokenService $qrTokenService): int
    {
        $nip = (string) $this->option('nip');

        $admin = User::query()
            ->where('role', UserRole::Admin->value)
            ->when($nip !== '', fn ($q) => $q->where('nip', $nip))
            ->first()
            ?? User::query()->where('role', UserRole::Admin->value)->first();

        if (! $admin) {
            $admin = User::create([
                'nip' => $nip ?: 'ADM001',
                'name' => (string) $this->option('name'),
                'role' => UserRole::Admin,
                'position' => 'Administrator Sistem',
                'subjects' => [],
            ]);
            $this->info("Akun Admin baru dibuat: {$admin->name} (NIP: {$admin->nip})");
        }

        if ($this->option('reset')) {
            $admin->update([
                'qr_secret' => Str::random(32),
                'token_version' => ((int) $admin->token_version) + 1,
            ]);
            $this->warn('QR Admin di-reset. Kartu Admin versi sebelumnya tidak lagi berlaku.');
        }

        $payload = $qrTokenService->makeLoginPayload($admin);
        $svg = $qrTokenService->renderSvg($payload, 'w-64 h-64');

        $pngPath = storage_path('app/admin-qr-login.png');
        $pngOptions = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'scale' => 8,
            'quietzoneSize' => 3,
        ]);
        (new QRCode($pngOptions))->render($payload, $pngPath);

        $htmlPath = storage_path('app/admin-qr-card.html');
        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="id">
        <head><meta charset="utf-8"><title>Kartu QR Admin - {$admin->name}</title></head>
        <body style="font-family:sans-serif;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#0f172a;margin:0;">
            <div style="background:#fff;padding:28px;border-radius:20px;text-align:center;max-width:340px;box-shadow:0 20px 50px rgba(0,0,0,.4);">
                <div style="font-size:12px;font-weight:700;color:#1d4ed8;text-transform:uppercase;">Kartu Login Admin</div>
                <h2 style="margin:6px 0 4px;font-size:18px;color:#0f172a;">{$admin->name}</h2>
                <div style="font-size:12px;color:#64748b;margin-bottom:16px;">NIP: {$admin->nip} &bull; Versi QR v{$admin->token_version}</div>
                <div style="display:inline-block;padding:10px;border:2px solid #e2e8f0;border-radius:14px;">{$svg}</div>
                <p style="font-size:11px;color:#64748b;margin-top:14px;">Scan QR ini di halaman /login atau upload file <code>storage/app/admin-qr-login.png</code>.</p>
            </div>
        </body>
        </html>
        HTML;

        file_put_contents($htmlPath, $html);

        $this->newLine();
        $this->line("Admin   : {$admin->name} (NIP: {$admin->nip}, v{$admin->token_version})");
        $this->line("PNG QR  : {$pngPath}");
        $this->line("HTML QR : {$htmlPath}");
        $this->line("Payload : {$payload}");

        return self::SUCCESS;
    }
}
