<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class QrTokenService
{
    private const PREFIX = 'AWS1:';

    public function makeLoginPayload(User $user): string
    {
        $data = [
            't' => 'login',
            'u' => $user->id,
            's' => substr(hash('sha256', (string) $user->qr_secret), 0, 12),
            'v' => (int) $user->token_version,
        ];

        return self::PREFIX.Crypt::encryptString((string) json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function makeGatePayload(?string $gateToken = null): string
    {
        $token = $gateToken ?? Setting::getValue('attendance_qr_token', 'GATE-ABSEN-SEKOLAH-2026');

        $data = [
            't' => 'gate',
            'k' => $token,
        ];

        return self::PREFIX.Crypt::encryptString((string) json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function makeOutPermitPayload(?string $permitToken = null): string
    {
        $token = $permitToken ?? Setting::getValue('out_permit_qr_token', 'OUT-IZIN-SEKOLAH-2026');

        $data = [
            't' => 'out_permit',
            'k' => $token,
        ];

        return self::PREFIX.Crypt::encryptString((string) json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function makeRoomPayload(Room $room): string
    {
        $data = [
            't' => 'room',
            'r' => $room->id,
            'k' => $room->qr_token,
        ];

        return self::PREFIX.Crypt::encryptString((string) json_encode($data, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function parsePayload(string $raw): ?array
    {
        $trimmed = trim($raw);
        if (! str_starts_with($trimmed, self::PREFIX)) {
            return null;
        }

        $cipher = substr($trimmed, strlen(self::PREFIX));

        try {
            $decrypted = Crypt::decryptString($cipher);
            $decoded = json_decode($decrypted, true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : null;
        } catch (DecryptException|\JsonException) {
            return null;
        }
    }

    public function resolveLoginUser(string $raw): ?User
    {
        $payload = $this->parsePayload($raw);
        if (! $payload || ($payload['t'] ?? null) !== 'login') {
            return null;
        }

        $userId = (int) ($payload['u'] ?? 0);
        $secretDigest = (string) ($payload['s'] ?? '');
        $version = (int) ($payload['v'] ?? 0);

        $user = User::query()->find($userId);
        if (! $user || ! $user->is_active) {
            return null;
        }

        $expectedDigest = substr(hash('sha256', (string) $user->qr_secret), 0, 12);
        if (! hash_equals($expectedDigest, $secretDigest) || (int) $user->token_version !== $version) {
            return null;
        }

        return $user;
    }

    public function isValidGateQr(string $raw): bool
    {
        return $this->isValidStaticTokenQr($raw, 'gate', 'attendance_qr_token', 'GATE-ABSEN-SEKOLAH-2026');
    }

    public function isValidOutPermitQr(string $raw): bool
    {
        return $this->isValidStaticTokenQr($raw, 'out_permit', 'out_permit_qr_token', 'OUT-IZIN-SEKOLAH-2026');
    }

    private function isValidStaticTokenQr(string $raw, string $type, string $settingKey, string $defaultToken): bool
    {
        $payload = $this->parsePayload($raw);
        if (! $payload || ($payload['t'] ?? null) !== $type) {
            return false;
        }

        $expectedToken = (string) Setting::getValue($settingKey, $defaultToken);
        $providedToken = (string) ($payload['k'] ?? '');

        return $expectedToken !== '' && hash_equals($expectedToken, $providedToken);
    }

    public function resolveRoom(string $raw): ?Room
    {
        $payload = $this->parsePayload($raw);
        if (! $payload || ($payload['t'] ?? null) !== 'room') {
            return null;
        }

        $roomId = (int) ($payload['r'] ?? 0);
        $token = (string) ($payload['k'] ?? '');

        $room = Room::query()->with('building')->find($roomId);
        if (! $room || ! $room->is_active) {
            return null;
        }

        return hash_equals($room->qr_token, $token) ? $room : null;
    }

    public function renderSvg(string $payload, string $cssClass = 'w-full h-full'): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => EccLevel::M,
            'quietzoneSize' => 2,
            'cssClass' => $cssClass,
        ]);

        return (string) (new QRCode($options))->render($payload);
    }
}
