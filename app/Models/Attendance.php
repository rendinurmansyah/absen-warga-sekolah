<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'date',
    'check_in_at',
    'check_out_at',
    'check_in_lat',
    'check_in_lng',
    'check_out_lat',
    'check_out_lng',
    'scan_count',
    'status',
    'attendance_mode',
    'scheduled_start_time',
    'scheduled_end_time',
    'is_late',
    'is_valid',
    'notes',
])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_lat' => 'float',
            'check_in_lng' => 'float',
            'check_out_lat' => 'float',
            'check_out_lng' => 'float',
            'scan_count' => 'integer',
            'status' => AttendanceStatus::class,
            'is_late' => 'boolean',
            'is_valid' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function earlyCheckoutRequest(): HasOne
    {
        return $this->hasOne(EarlyCheckoutRequest::class)->latestOfMany('id');
    }
}
