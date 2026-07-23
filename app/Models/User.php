<?php

namespace App\Models;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'role_id',
        'teacher_id',
        'name',
        'username',
        'email',
        'password',
        'status',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'last_login_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function taughtGroups(): HasMany
    {
        return $this->hasMany(Group::class, 'teacher_user_id');
    }

    public function assignedParticipants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'participant_teacher_user')
            ->withPivot(['assigned_at', 'ended_at', 'status'])
            ->withTimestamps();
    }

    public function participantProfiles(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'participant_teacher_user')
            ->withPivot(['id', 'assigned_at', 'ended_at', 'status'])
            ->orderByPivot('id', 'desc')
            ->withTimestamps();
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class, 'teacher_user_id');
    }

    public function participantJournals(): HasMany
    {
        return $this->hasMany(ParticipantJournal::class, 'teacher_user_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::Active->value);
    }

    public function hasRoleCode(RoleCode|string $role): bool
    {
        $roleCode = $role instanceof RoleCode ? $role->value : $role;

        if ($this->role?->code === $roleCode) {
            return true;
        }

        return $this->roles()->where('code', $roleCode)->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRoleCode(RoleCode::SuperAdmin);
    }

    public function isAdmin(): bool
    {
        return $this->hasRoleCode(RoleCode::Admin);
    }

    public function isTeacher(): bool
    {
        return $this->hasRoleCode(RoleCode::Teacher);
    }

    public function isParticipant(): bool
    {
        return $this->hasRoleCode(RoleCode::Participant);
    }

    public function managesTeacher(Teacher|int|null $teacher): bool
    {
        $teacherId = $teacher instanceof Teacher ? $teacher->id : $teacher;

        return $this->isTeacher() && $this->teacher_id !== null && $this->teacher_id === $teacherId;
    }

    public function managesTeacherUser(User|int|null $teacherUser): bool
    {
        $teacherUserId = $teacherUser instanceof User ? $teacherUser->id : $teacherUser;

        return $this->isTeacher() && $teacherUserId !== null && $this->id === $teacherUserId;
    }
}
