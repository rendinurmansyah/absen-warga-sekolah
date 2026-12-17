<?php

namespace App\Models;

use App\Enums\EarlyCheckoutReasonType;
use App\Enums\EarlyCheckoutStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'attendance_id',
    'date',
    'reason_type',
    'reason',
    'attachment_path',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
    'checked_out_at',
])]
class EarlyCheckoutRequest extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'reason_type' => EarlyCheckoutReasonType::class,
            'status' => EarlyCheckoutStatus::class,
            'reviewed_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return Collection<int, self>
     */
    public static function forApprovalBoard(): Collection
    {
        return self::query()
            ->with(['user', 'reviewer'])
            ->where(function ($q): void {
                $q->where('status', EarlyCheckoutStatus::Pending->value)
                    ->orWhereDate('date', today());
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();
    }
}
