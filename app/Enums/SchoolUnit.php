<?php

namespace App\Enums;

enum SchoolUnit: string
{
    case Amaliah1 = 'smk_amaliah_1';
    case Amaliah2 = 'smk_amaliah_2';
    case Amaliah1Dan2 = 'smk_amaliah_1_2';

    public function label(): string
    {
        return match ($this) {
            self::Amaliah1 => 'SMK Amaliah 1',
            self::Amaliah2 => 'SMK Amaliah 2',
            self::Amaliah1Dan2 => 'SMK Amaliah 1 & 2',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Amaliah1 => 'Amaliah 1',
            self::Amaliah2 => 'Amaliah 2',
            self::Amaliah1Dan2 => 'Amaliah 1 & 2',
        };
    }

    public static function fromFlexible(?string $value): ?self
    {
        $normalized = strtolower(trim((string) $value));
        if ($normalized === '') {
            return null;
        }

        $direct = self::tryFrom($normalized);
        if ($direct) {
            return $direct;
        }

        $compact = preg_replace('/[^a-z0-9]/', '', $normalized) ?? '';

        return match (true) {
            in_array($compact, ['1', 'amaliah1', 'smkamaliah1', 'unit1'], true) => self::Amaliah1,
            in_array($compact, ['2', 'amaliah2', 'smkamaliah2', 'unit2'], true) => self::Amaliah2,
            in_array($compact, ['12', '1dan2', 'amaliah12', 'amaliah1dan2', 'smkamaliah12', 'smkamaliah1dan2', 'keduanya', 'semua'], true) => self::Amaliah1Dan2,
            default => null,
        };
    }
}
