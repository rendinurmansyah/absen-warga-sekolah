<?php

namespace App\Enums;

enum GpsStatus: string
{
    case Valid = 'valid';
    case WeakSignal = 'weak_signal';
    case OutOfRange = 'out_of_range';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Terverifikasi di Ruangan',
            self::WeakSignal => 'Sinyal GPS Lemah',
            self::OutOfRange => 'Di Luar Radius Ruangan',
            self::Unknown => 'Menunggu GPS',
        };
    }
}
