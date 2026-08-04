<?php

namespace App\Models;

use App\Enums\LearningDay;
use App\Enums\MemberGender;
use App\Enums\ScheduleType;
use App\Enums\UserStatus;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'program_id',
        'teacher_id',
        'teacher_user_id',
        'name',
        'audience_gender',
        'location',
        'day',
        'start_time',
        'end_time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'audience_gender' => MemberGender::class,
            'day' => LearningDay::class,
            'start_time' => 'datetime:H:i',
            'end_time' => 'datetime:H:i',
            'status' => UserStatus::class,
            'deleted_at' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function teacherUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function recurringSchedule(): HasOne
    {
        return $this->hasOne(Schedule::class)
            ->ofMany(
                ['id' => 'max'],
                fn (Builder $query) => $query
                    ->where('schedules.schedule_type', ScheduleType::Recurring->value)
                    ->where('schedules.status', UserStatus::Active->value),
            );
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function learningJournals(): HasMany
    {
        return $this->hasMany(LearningJournal::class);
    }

    public function memberProfiles(): BelongsToMany
    {
        return $this->belongsToMany(MemberProfile::class, 'group_members', 'group_id', 'participant_id')
            ->withPivot(['joined_at', 'left_at', 'status'])
            ->withTimestamps();
    }

    public function teacherLabel(): string
    {
        return $this->teacherUser?->name ?? $this->teacher?->full_name ?? '-';
    }

    public function resolvedAudienceGender(): ?MemberGender
    {
        if ($this->audience_gender) {
            return $this->audience_gender;
        }

        $name = Str::lower(Str::ascii($this->name));

        if (Str::contains($name, ['akhwat', 'muslimah', 'perempuan', 'wanita'])) {
            return MemberGender::Female;
        }

        if (Str::contains($name, ['ikhwan', 'muslimin', 'laki', 'pria'])) {
            return MemberGender::Male;
        }

        return null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::Active->value);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::Inactive->value);
    }
}
