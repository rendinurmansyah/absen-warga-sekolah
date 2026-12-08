<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'date',
    'permit_type',
    'destination_or_note',
    'departed_at',
    'returned_at',
    'duration_seconds',
    'depart_lat',
    'depart_lng',
    'return_lat',
    'return_lng',
    'status',
])]
class OutOfSchoolPermit extends Model
{
    public const TypeIzinKeluar = 'izin_keluar';

    public const TypePembelajaranLuar = 'pembelajaran_luar';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'departed_at' => 'datetime',
            'returned_at' => 'datetime',
            'duration_seconds' => 'integer',
            'depart_lat' => 'float',
            'depart_lng' => 'float',
            'return_lat' => 'float',
            'return_lng' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->permit_type) {
            self::TypeIzinKeluar => 'Izin Keluar Sekolah',
            default => 'Pembelajaran di Luar Sekolah',
        };
    }
}
