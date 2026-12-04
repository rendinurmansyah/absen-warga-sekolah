<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Terlambat = 'terlambat';
    case Sah = 'sah';
    case BelumPulang = 'belum_pulang';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Terlambat => 'Terlambat',
            self::Sah => 'Sah (Lengkap)',
            self::BelumPulang => 'Belum Pulang',
        };
    }
}
