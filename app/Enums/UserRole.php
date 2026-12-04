<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Petugas = 'petugas';
    case Guru = 'guru';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Petugas => 'Petugas Piket',
            self::Guru => 'Guru',
            self::Staff => 'Staff',
        };
    }

    public function isStaffOrGuru(): bool
    {
        return in_array($this, [self::Guru, self::Staff], true);
    }

    public function canManageSchedulesAndWorkrooms(): bool
    {
        return in_array($this, [self::Admin, self::Petugas], true);
    }
}
