<?php

namespace App\Models;

use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory, SoftDeletes;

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
            'gender' => ParticipantGender::class,
            'joined_at' => 'date',
            'status' => UserStatus::class,
            'deleted_at' => 'datetime',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->withPivot(['joined_at', 'left_at', 'status'])
            ->withTimestamps();
    }

    public function attendanceDetails(): HasMany
    {
        return $this->hasMany(AttendanceDetail::class);
    }

    public function journals(): HasMany
    {
        return $this->hasMany(ParticipantJournal::class);
    }

    public function latestJournal(): HasOne
    {
        return $this->hasOne(ParticipantJournal::class)->ofMany([
            'journal_date' => 'max',
            'id' => 'max',
        ]);
    }

    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(ParticipantTeacherAssignment::class);
    }

    public function teacherUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'participant_teacher_user')
            ->whereHas('role', fn (Builder $query) => $query->where('code', RoleCode::Teacher->value))
            ->withPivot(['assigned_at', 'ended_at', 'status'])
            ->withTimestamps();
    }

    public function accountUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'participant_teacher_user')
            ->whereHas('role', fn (Builder $query) => $query->where('code', RoleCode::Participant->value))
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
