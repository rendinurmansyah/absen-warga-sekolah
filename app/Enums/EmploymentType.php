<?php

namespace App\Enums;

enum EmploymentType: string
{
    case Tetap = 'tetap';
    case TidakTetap = 'tidak_tetap';

    public function label(): string
    {
        return match ($this) {
            self::Tetap => 'GTY / Karyawan Tetap',
            self::TidakTetap => 'Guru Tidak Tetap (GTT)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Tetap => 'Tetap',
            self::TidakTetap => 'GTT',
        };
    }
}
