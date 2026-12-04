<?php

namespace App\Services;

use App\Enums\GpsStatus;
use App\Models\Room;

class GpsService
{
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

    /**
     * @return array{status: GpsStatus, distance: ?float}
     */
    public function evaluateRoomPosition(Room $room, ?float $lat, ?float $lng, ?float $accuracy = null): array
    {
        if ($lat === null || $lng === null) {
            return [
                'status' => GpsStatus::Unknown,
                'distance' => null,
            ];
        }

        $targetLat = $room->latitude ?? $room->building?->latitude;
        $targetLng = $room->longitude ?? $room->building?->longitude;
        $radius = $room->radius_meters ?: ($room->building?->radius_meters ?: 35);

        if ($targetLat === null || $targetLng === null) {
            return [
                'status' => GpsStatus::Valid,
                'distance' => 0.0,
            ];
        }

        $distance = $this->calculateDistanceMeters($lat, $lng, (float) $targetLat, (float) $targetLng);

        if ($distance <= $radius) {
            return [
                'status' => GpsStatus::Valid,
                'distance' => $distance,
            ];
        }

        if ($accuracy !== null && $accuracy > 25 && $distance <= ($radius + min($accuracy, 60))) {
            return [
                'status' => GpsStatus::WeakSignal,
                'distance' => $distance,
            ];
        }

        return [
            'status' => GpsStatus::OutOfRange,
            'distance' => $distance,
        ];
    }
}
