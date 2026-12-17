<?php

namespace App\Enums;

enum EarlyCheckoutReasonType: string
{
    case Sakit = 'sakit';
    case UrusanKeluarga = 'urusan_keluarga';
    case KeperluanMendesak = 'keperluan_mendesak';
    case Dinas = 'dinas';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Sakit => 'Sakit',
            self::UrusanKeluarga => 'Urusan Keluarga',
            self::KeperluanMendesak => 'Keperluan Mendesak',
            self::Dinas => 'Tugas / Dinas Luar',
            self::Lainnya => 'Lainnya',
        };
    }
}
