<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\SchoolUnit;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'nip',
    'name',
    'email',
    'password',
    'role',
    'employment_type',
    'unit',
    'photo_path',
    'phone',
    'gender',
    'address',
    'position',
    'additional_duty',
    'subjects',
    'work_room_id',
    'work_shift',
    'qr_secret',
    'token_version',
    'is_active',
])]
#[Hidden(['password', 'remember_token', 'qr_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->qr_secret)) {
                $user->qr_secret = Str::random(32);
            }
            if (empty($user->token_version)) {
                $user->token_version = 1;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'employment_type' => EmploymentType::class,
            'unit' => SchoolUnit::class,
            'subjects' => 'array',
            'is_active' => 'boolean',
            'token_version' => 'integer',
        ];
    }

    public function workRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'work_room_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class)->orderBy('day_of_week')->orderBy('start_time');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function todayAttendance(): HasOne
    {
        return $this->hasOne(Attendance::class)->whereDate('date', today());
    }

    public function roomActivities(): HasMany
    {
        return $this->hasMany(RoomActivity::class);
    }

    public function activeRoomActivity(): HasOne
    {
        return $this->hasOne(RoomActivity::class)->where('status', 'active')->latestOfMany('entered_at');
    }

    public function locationLogs(): HasMany
    {
        return $this->hasMany(LocationLog::class);
    }

    public function leaveReports(): HasMany
    {
        return $this->hasMany(LeaveReport::class);
    }

    public function outOfSchoolPermits(): HasMany
    {
        return $this->hasMany(OutOfSchoolPermit::class);
    }

    public function activeOutOfSchoolPermit(): HasOne
    {
        return $this->hasOne(OutOfSchoolPermit::class)->where('status', 'active')->latestOfMany('departed_at');
    }

    public function specialAttendanceGrants(): HasMany
    {
        return $this->hasMany(SpecialAttendanceGrant::class);
    }

    public function todaySpecialAttendanceGrant(): HasOne
    {
        return $this->hasOne(SpecialAttendanceGrant::class)->whereDate('date', today());
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function earlyCheckoutRequests(): HasMany
    {
        return $this->hasMany(EarlyCheckoutRequest::class);
    }

    public function todayEarlyCheckoutRequest(): HasOne
    {
        return $this->hasOne(EarlyCheckoutRequest::class)->whereDate('date', today())->latestOfMany('id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isKepsek(): bool
    {
        return $this->role === UserRole::Kepsek;
    }

    public function isKurikulum(): bool
    {
        return $this->role === UserRole::Kurikulum;
    }

    public function isPetugas(): bool
    {
        return $this->role === UserRole::Petugas;
    }

    public function isStafKepegawaian(): bool
    {
        return $this->role === UserRole::Petugas;
    }

    public function isGuru(): bool
    {
        return $this->role === UserRole::Guru;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    public function isGuruTidakTetap(): bool
    {
        return $this->role === UserRole::Guru && $this->employment_type === EmploymentType::TidakTetap;
    }

    public function isManager(): bool
    {
        return $this->role?->isManager() ?? false;
    }

    public function canManageSchedules(): bool
    {
        return $this->role?->canManageSchedules() ?? false;
    }

    public function canManageWorkrooms(): bool
    {
        return $this->role?->canManageWorkrooms() ?? false;
    }

    public function canManageUsers(): bool
    {
        return $this->role?->canManageUsers() ?? false;
    }

    public function canManageAcademicAndWorkrooms(): bool
    {
        return $this->role?->canManageSchedulesAndWorkrooms() ?? false;
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->photo_path && Storage::disk('public')->exists($this->photo_path)) {
            return file_exists(public_path('storage/'.$this->photo_path))
                ? asset('storage/'.$this->photo_path)
                : route('media.public', ['path' => $this->photo_path], false);
        }

        $initials = collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return 'data:image/svg+xml;utf8,'.rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" rx="40" fill="#1e3a8a"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="sans-serif" font-size="28" font-weight="700">'.$initials.'</text></svg>'
        );
    }
}
