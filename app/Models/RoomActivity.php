<?php

namespace App\Models;

use App\Enums\GpsStatus;
use Database\Factories\RoomActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'room_id',
    'entered_at',
    'exited_at',
    'duration_seconds',
    'entry_lat',
    'entry_lng',
    'exit_lat',
    'exit_lng',
    'last_lat',
    'last_lng',
    'last_accuracy',
    'last_distance_meters',
    'last_gps_status',
    'last_gps_at',
    'wifi_verified',
    'last_push_reminded_at',
    'status',
])]
class RoomActivity extends Model
{
    /** @use HasFactory<RoomActivityFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entered_at' => 'datetime',
            'exited_at' => 'datetime',
            'duration_seconds' => 'integer',
            'entry_lat' => 'float',
            'entry_lng' => 'float',
            'exit_lat' => 'float',
            'exit_lng' => 'float',
            'last_lat' => 'float',
            'last_lng' => 'float',
            'last_accuracy' => 'float',
            'last_distance_meters' => 'float',
            'last_gps_status' => GpsStatus::class,
            'last_gps_at' => 'datetime',
            'wifi_verified' => 'boolean',
            'last_push_reminded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function locationLogs(): HasMany
    {
        return $this->hasMany(LocationLog::class);
    }
}
