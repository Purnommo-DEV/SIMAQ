<?php

namespace App\Models;

use Database\Factories\ParticipantJournalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipantJournal extends Model
{
    /** @use HasFactory<ParticipantJournalFactory> */
    use HasFactory;

    protected $fillable = [
        'participant_id',
        'group_id',
        'teacher_id',
        'teacher_user_id',
        'journal_date',
        'topic',
        'note',
        'next_target',
    ];

    protected function casts(): array
    {
        return [
            'journal_date' => 'date',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function teacherUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_user_id');
    }

    public function scopeForTeacher(Builder $query, int $teacherId): Builder
    {
        return $query->where('teacher_id', $teacherId);
    }

    public function scopeForTeacherUser(Builder $query, int $userId): Builder
    {
        return $query->where('teacher_user_id', $userId);
    }

    public function teacherLabel(): string
    {
        return $this->teacherUser?->name ?? $this->teacher?->full_name ?? $this->group?->teacherLabel() ?? '-';
    }
}
