<?php

namespace App\Models;

use App\Enums\LearningDay;
use App\Enums\ScheduleType;
use App\Enums\UserStatus;
use Carbon\CarbonInterface;
use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    protected $fillable = [
        'group_id',
        'schedule_type',
        'source_schedule_id',
        'schedule_date',
        'meeting_days',
        'meeting_time',
        'start_time',
        'end_time',
        'location',
        'topic',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'schedule_type' => ScheduleType::class,
            'schedule_date' => 'date',
            'meeting_days' => 'array',
            'start_time' => 'datetime:H:i',
            'end_time' => 'datetime:H:i',
            'status' => UserStatus::class,
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function sourceSchedule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_schedule_id');
    }

    public function generatedOccurrences(): HasMany
    {
        return $this->hasMany(self::class, 'source_schedule_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(
            $query->qualifyColumn('status'),
            UserStatus::Active->value,
        );
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where(
            $query->qualifyColumn('status'),
            UserStatus::Inactive->value,
        );
    }

    public function scopeRecurring(Builder $query): Builder
    {
        return $query->where(
            $query->qualifyColumn('schedule_type'),
            ScheduleType::Recurring->value,
        );
    }

    public function scopeOccurrences(Builder $query): Builder
    {
        return $query->where(
            $query->qualifyColumn('schedule_type'),
            ScheduleType::Occurrence->value,
        );
    }

    public function isRecurring(): bool
    {
        return $this->schedule_type === ScheduleType::Recurring;
    }

    public function occursOn(CarbonInterface $date): bool
    {
        if (! $this->isRecurring()) {
            return $this->schedule_date?->isSameDay($date) ?? false;
        }

        $day = LearningDay::tryFrom(strtolower($date->format('l')));

        return $day !== null && in_array($day->value, $this->meeting_days ?? [], true);
    }

    /**
     * @return list<string>
     */
    public function meetingDayLabels(): array
    {
        return collect($this->meeting_days ?? [])
            ->map(fn (mixed $day) => is_string($day) ? LearningDay::tryFrom($day)?->label() : null)
            ->filter()
            ->values()
            ->all();
    }
}
