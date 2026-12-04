<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'building_id',
    'floor',
    'code',
    'name',
    'type',
    'qr_token',
    'iso_x',
    'iso_y',
    'iso_w',
    'iso_h',
    'color',
    'latitude',
    'longitude',
    'radius_meters',
    'is_active',
])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Room $room): void {
            if (empty($room->qr_token)) {
                $room->qr_token = 'RM-'.Str::upper(Str::random(16));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'iso_x' => 'integer',
            'iso_y' => 'integer',
            'iso_w' => 'integer',
            'iso_h' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function assignedStaff(): HasMany
    {
        return $this->hasMany(User::class, 'work_room_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(RoomActivity::class);
    }

    public function activeActivities(): HasMany
    {
        return $this->hasMany(RoomActivity::class)->where('status', 'active');
    }
}
