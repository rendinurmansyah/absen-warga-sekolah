<?php

namespace App\Services;

use App\Enums\GpsStatus;
use App\Models\Room;
use App\Models\Setting;
use Symfony\Component\HttpFoundation\IpUtils;

class GpsService
{
    public const DEFAULT_ROOM_RADIUS_METERS = 10;

    public const DEFAULT_SCHOOL_RADIUS_METERS = 50;

    public const DEFAULT_MAX_ACCURACY_METERS = 35;

    public const DEFAULT_STRICT_MARGIN_METERS = 2;

    public function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }

    public function maxAllowedAccuracyMeters(): int
    {
        return max(5, (int) Setting::getValue('gps_max_accuracy_meters', (string) self::DEFAULT_MAX_ACCURACY_METERS));
    }

    public function strictMarginMeters(): int
    {
        return max(0, (int) Setting::getValue('gps_strict_margin_meters', (string) self::DEFAULT_STRICT_MARGIN_METERS));
    }

    public function schoolRadiusMeters(): int
    {
        return max(10, (int) Setting::getValue('school_radius_meters', (string) self::DEFAULT_SCHOOL_RADIUS_METERS));
    }

    /**
     * Check whether the client IP matches any configured school Wi-Fi gateway IP or CIDR.
     */
    public function isSchoolWifiIp(?string $clientIp): bool
    {
        if (! $clientIp) {
            return false;
        }

        $raw = (string) Setting::getValue('school_wifi_ips', '');
        $patterns = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw) ?: [])));
        if ($patterns === []) {
            return false;
        }

        foreach ($patterns as $pattern) {
            if (str_ends_with($pattern, '.') && str_starts_with($clientIp, $pattern)) {
                return true;
            }
            if (IpUtils::checkIp($clientIp, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{status: GpsStatus, distance: ?float, radius: int, accuracy_exceeded: bool, max_accuracy: int}
     */
    public function evaluateRoomPosition(Room $room, ?float $lat, ?float $lng, ?float $accuracy = null): array
    {
        $maxAccuracy = $this->maxAllowedAccuracyMeters();
        $radius = max(2, (int) ($room->radius_meters ?: ($room->building?->radius_meters ?: self::DEFAULT_ROOM_RADIUS_METERS)));

        $targetLat = $room->latitude ?? $room->building?->latitude ?? Setting::getValue('school_lat');
        $targetLng = $room->longitude ?? $room->building?->longitude ?? Setting::getValue('school_lng');

        if ($targetLat === null || $targetLng === null || $targetLat === '' || $targetLng === '') {
            if ($lat !== null && $lng !== null && $accuracy !== null && $accuracy > $maxAccuracy) {
                return [
                    'status' => GpsStatus::WeakSignal,
                    'distance' => null,
                    'radius' => $radius,
                    'accuracy_exceeded' => true,
                    'max_accuracy' => $maxAccuracy,
                ];
            }

            return [
                'status' => $lat !== null && $lng !== null ? GpsStatus::Valid : GpsStatus::Unknown,
                'distance' => $lat !== null && $lng !== null ? 0.0 : null,
                'radius' => $radius,
                'accuracy_exceeded' => false,
                'max_accuracy' => $maxAccuracy,
            ];
        }

        return $this->evaluateTargetCoordinates(
            (float) $targetLat,
            (float) $targetLng,
            $radius,
            $this->strictMarginMeters(),
            $lat,
            $lng,
            $accuracy
        );
    }

    /**
     * @return array{status: GpsStatus, distance: ?float, radius: int, accuracy_exceeded: bool, max_accuracy: int}
     */
    public function evaluateSchoolPosition(?float $lat, ?float $lng, ?float $accuracy = null): array
    {
        $maxAccuracy = $this->maxAllowedAccuracyMeters();
        $radius = $this->schoolRadiusMeters();
        $schoolLat = Setting::getValue('school_lat');
        $schoolLng = Setting::getValue('school_lng');

        if ($schoolLat === null || $schoolLng === null || $schoolLat === '' || $schoolLng === '') {
            if ($lat !== null && $lng !== null && $accuracy !== null && $accuracy > $maxAccuracy) {
                return [
                    'status' => GpsStatus::WeakSignal,
                    'distance' => null,
                    'radius' => $radius,
                    'accuracy_exceeded' => true,
                    'max_accuracy' => $maxAccuracy,
                ];
            }

            return [
                'status' => $lat !== null && $lng !== null ? GpsStatus::Valid : GpsStatus::Unknown,
                'distance' => $lat !== null && $lng !== null ? 0.0 : null,
                'radius' => $radius,
                'accuracy_exceeded' => false,
                'max_accuracy' => $maxAccuracy,
            ];
        }

        return $this->evaluateTargetCoordinates(
            (float) $schoolLat,
            (float) $schoolLng,
            $radius,
            0,
            $lat,
            $lng,
            $accuracy
        );
    }

    /**
     * @return array{status: GpsStatus, distance: ?float, radius: int, accuracy_exceeded: bool, max_accuracy: int}
     */
    private function evaluateTargetCoordinates(
        float $targetLat,
        float $targetLng,
        int $radius,
        int $strictMargin,
        ?float $lat,
        ?float $lng,
        ?float $accuracy = null,
    ): array {
        $maxAccuracy = $this->maxAllowedAccuracyMeters();

        if ($lat === null || $lng === null) {
            return [
                'status' => GpsStatus::Unknown,
                'distance' => null,
                'radius' => $radius,
                'accuracy_exceeded' => false,
                'max_accuracy' => $maxAccuracy,
            ];
        }

        $distance = $this->calculateDistanceMeters($lat, $lng, $targetLat, $targetLng);

        if ($accuracy !== null && $accuracy > $maxAccuracy) {
            return [
                'status' => GpsStatus::WeakSignal,
                'distance' => $distance,
                'radius' => $radius,
                'accuracy_exceeded' => true,
                'max_accuracy' => $maxAccuracy,
            ];
        }

        if ($distance <= $radius) {
            return [
                'status' => GpsStatus::Valid,
                'distance' => $distance,
                'radius' => $radius,
                'accuracy_exceeded' => false,
                'max_accuracy' => $maxAccuracy,
            ];
        }

        if ($strictMargin > 0 && $distance <= ($radius + $strictMargin)) {
            return [
                'status' => GpsStatus::WeakSignal,
                'distance' => $distance,
                'radius' => $radius,
                'accuracy_exceeded' => false,
                'max_accuracy' => $maxAccuracy,
            ];
        }

        return [
            'status' => GpsStatus::OutOfRange,
            'distance' => $distance,
            'radius' => $radius,
            'accuracy_exceeded' => false,
            'max_accuracy' => $maxAccuracy,
        ];
    }
}
