<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Kepsek = 'kepsek';
    case Kurikulum = 'kurikulum';
    case Petugas = 'petugas';
    case Guru = 'guru';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Kepsek => 'Kepala Sekolah',
            self::Kurikulum => 'Kurikulum',
            self::Petugas => 'Staf Kepegawaian',
            self::Guru => 'Guru',
            self::Staff => 'Staff',
        };
    }

    public function isStaffOrGuru(): bool
    {
        return in_array($this, [self::Guru, self::Staff], true);
    }

    public function isManager(): bool
    {
        return in_array($this, [self::Admin, self::Kepsek, self::Kurikulum, self::Petugas], true);
    }

    public function canManageSchedules(): bool
    {
        return in_array($this, [self::Admin, self::Kurikulum], true);
    }

    public function canManageWorkrooms(): bool
    {
        return in_array($this, [self::Admin, self::Petugas], true);
    }

    public function canManageUsers(): bool
    {
        return in_array($this, [self::Admin, self::Petugas], true);
    }

    public function canManageSchedulesAndWorkrooms(): bool
    {
        return $this->isManager();
    }
}
