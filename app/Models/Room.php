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
    'props',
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
            'props' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resolvedProps(): array
    {
        if (is_array($this->props) && $this->props !== []) {
            return $this->props;
        }

        $lower = mb_strtolower($this->name);

        if (str_contains($lower, 'kepala sekolah')) {
            return ['preset' => 'executive', 'items' => ['executive_desk', 'pc', 'sofa', 'bookshelf', 'plant', 'ac']];
        }
        if (str_contains($lower, 'guru') || str_contains($lower, 'tu') || str_contains($lower, 'struktural') || str_contains($lower, 'bendahara') || str_contains($lower, 'security')) {
            return ['preset' => 'office', 'items' => ['office_desks', 'pcs', 'cabinet', 'plant', 'ac']];
        }
        if (str_contains($lower, 'jahit') || str_contains($lower, 'pola')) {
            return ['preset' => 'sewing_lab', 'items' => ['sewing_tables', 'mannequin', 'cabinet']];
        }
        if (str_contains($lower, 'perpus')) {
            return ['preset' => 'library', 'items' => ['bookshelves', 'reading_table', 'lamp', 'plant']];
        }
        if (str_contains($lower, 'mushola')) {
            return ['preset' => 'mushola', 'items' => ['prayer_rugs', 'mimbar', 'shoe_rack']];
        }
        if (str_contains($lower, 'gym')) {
            return ['preset' => 'gym', 'items' => ['treadmill', 'mats', 'weights']];
        }
        if (str_contains($lower, 'aula')) {
            return ['preset' => 'aula', 'items' => ['stage', 'podium', 'audience_chairs', 'speakers']];
        }
        if (str_contains($lower, 'gudang')) {
            return ['preset' => 'storage', 'items' => ['crates', 'shelves']];
        }
        if ($this->type === 'lab' || str_contains($lower, 'lab') || str_contains($lower, 'mikrobank') || str_contains($lower, 'micro bank')) {
            return ['preset' => 'computer_lab', 'items' => ['lab_benches', 'pcs', 'server_rack', 'whiteboard', 'ac']];
        }

        return ['preset' => 'classroom', 'items' => ['whiteboard', 'teacher_desk', 'student_desks', 'plant', 'ac']];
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
