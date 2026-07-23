<?php

namespace App\Models;

use App\Enums\MemberGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use Database\Factories\MemberProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberProfile extends Model
{
    /** @use HasFactory<MemberProfileFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'participants';

    protected $fillable = [
        'full_name',
        'gender',
        'phone',
        'address',
        'joined_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'gender' => MemberGender::class,
            'joined_at' => 'date',
            'status' => UserStatus::class,
            'deleted_at' => 'datetime',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class, 'participant_id');
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members', 'participant_id', 'group_id')
            ->withPivot(['joined_at', 'left_at', 'status'])
            ->withTimestamps();
    }

    public function attendanceDetails(): HasMany
    {
        return $this->hasMany(AttendanceDetail::class, 'participant_id');
    }

    public function journals(): HasMany
    {
        return $this->hasMany(LearningJournal::class, 'participant_id');
    }

    public function latestJournal(): HasOne
    {
        return $this->hasOne(LearningJournal::class, 'participant_id')->ofMany([
            'journal_date' => 'max',
            'id' => 'max',
        ]);
    }

    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(MemberTeacherAssignment::class, 'participant_id');
    }

    public function teacherUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'participant_teacher_user', 'participant_id', 'user_id')
            ->whereHas('role', fn (Builder $query) => $query->where('code', RoleCode::Teacher->value))
            ->withPivot(['assigned_at', 'ended_at', 'status'])
            ->withTimestamps();
    }

    public function accountUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'participant_teacher_user', 'participant_id', 'user_id')
            ->whereHas('role', fn (Builder $query) => $query->where('code', RoleCode::Member->value))
            ->wherePivot('status', UserStatus::Active->value)
            ->withPivot(['assigned_at', 'ended_at', 'status'])
            ->withTimestamps();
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
