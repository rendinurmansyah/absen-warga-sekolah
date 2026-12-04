<?php

namespace App\Enums;

enum LeaveType: string
{
    case Sakit = 'sakit';
    case Izin = 'izin';
    case DinasLuar = 'dinas_luar';

    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::DinasLuar => 'Dinas Luar',
        };
    }
}
