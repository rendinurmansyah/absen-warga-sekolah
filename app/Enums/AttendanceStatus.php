<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Terlambat = 'terlambat';
    case Sah = 'sah';
    case PulangCepat = 'pulang_cepat';
    case BelumPulang = 'belum_pulang';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Terlambat => 'Terlambat',
            self::Sah => 'Sah (Lengkap)',
            self::PulangCepat => 'Pulang Cepat (Sah)',
            self::BelumPulang => 'Belum Pulang',
        };
    }
}
