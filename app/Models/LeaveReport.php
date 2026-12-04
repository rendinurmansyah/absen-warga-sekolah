<?php

namespace App\Models;

use App\Enums\LeaveType;
use Database\Factories\LeaveReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'date',
    'type',
    'reason',
    'attachment_path',
    'wa_sent_at',
    'status',
])]
class LeaveReport extends Model
{
    /** @use HasFactory<LeaveReportFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'type' => LeaveType::class,
            'wa_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
