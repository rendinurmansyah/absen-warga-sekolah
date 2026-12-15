<?php

namespace App\Models;

use App\Enums\GpsStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'room_activity_id',
    'latitude',
    'longitude',
    'accuracy',
    'distance_meters',
    'gps_status',
    'event_type',
    'recorded_at',
])]
class LocationLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy' => 'float',
            'distance_meters' => 'float',
            'gps_status' => GpsStatus::class,
            'recorded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roomActivity(): BelongsTo
    {
        return $this->belongsTo(RoomActivity::class);
    }
}
