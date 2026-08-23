<?php

namespace App\Services;

use App\Enums\ProgramCode;
use App\Models\Faq;
use App\Models\Group;
use App\Models\Schedule;
use Illuminate\Support\Collection;

class PublicPortalService
{
    /**
     * @return array<string, mixed>
     */
    public function landingData(): array
    {
        return [
            'halaqohSchedules' => $this->halaqohSchedules(),
            'faqItems' => $this->activeFaqs(5),
        ];
    }

    /**
     * Kept as a compatibility key for views or integrations from the
     * previous grouped-by-teacher public schedule implementation.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function scheduleGroups(?int $limit = null): Collection
    {
        return $this->halaqohSchedules($limit);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function halaqohSchedules(?int $limit = null): Collection
    {
        $groups = $this->activeHalaqohGroups();
        $groupIds = $groups->pluck('id');
        $recurringSchedules = Schedule::query()
            ->recurring()
            ->active()
            ->whereIn('schedules.group_id', $groupIds)
            ->with([
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->orderBy('schedules.group_id')
            ->orderBy('schedules.meeting_time')
            ->orderBy('schedules.id')
            ->get();

        $schedules = $recurringSchedules
            ->map(fn (Schedule $schedule) => $this->recurringSchedulePayload($schedule))
            ->concat(
                $groups
                    ->whereNotIn('id', $recurringSchedules->pluck('group_id'))
                    ->map(fn (Group $group) => $this->groupPayload($group)),
            )
            ->sortBy(fn (array $schedule) => sprintf(
                '%s-%s-%s',
                $schedule['group_name'],
                $schedule['meeting_time'],
                $schedule['id'],
            ))
            ->values();

        return $limit === null ? $schedules : $schedules->take($limit)->values();
    }

    /**
     * Compatibility adapter for internal callers that still expect a
     * teacher-keyed directory.
     *
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public function halaqohDirectory(): Collection
    {
        return $this->halaqohSchedules()
            ->groupBy(fn (array $group) => $group['teacher_name'] ?: 'Guru belum ditentukan')
            ->map(fn (Collection $groups) => $groups->values());
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function registrationGroups(): Collection
    {
        return $this->activeHalaqohGroups()
            ->map(fn (Group $group) => $this->registrationGroupPayload($group))
            ->values();
    }

    /**
     * @return Collection<int, Faq>
     */
    public function activeFaqs(?int $limit = null): Collection
    {
        $query = Faq::query()
            ->active()
            ->ordered()
            ->select(['id', 'question', 'answer', 'category', 'sort_order']);

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function schedulePayload(Schedule $schedule): array
    {
        $schedule->loadMissing([
            'group.teacher:id,full_name',
            'group.teacherUser:id,name',
        ]);

        return [
            'date' => $schedule->schedule_date?->locale('id')->translatedFormat('l, d F Y'),
            'group' => $schedule->group?->name,
            'teacher' => $schedule->group?->teacherLabel(),
            'days' => $schedule->meetingDayLabels(),
            'time' => $schedule->meeting_time ?: $this->timeRange(
                $schedule->start_time,
                $schedule->end_time,
            ),
            'location' => $schedule->location ?: $schedule->group?->location,
            'status' => $schedule->status?->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function groupPayload(Group $group): array
    {
        $schedule = $group->recurringSchedule;

        return [
            'id' => $group->id,
            'group_name' => $group->name,
            'teacher_name' => $group->teacherLabel(),
            'meeting_days' => $schedule?->meetingDayLabels()
                ?: array_values(array_filter([$group->day?->label()])),
            'meeting_time' => $schedule?->meeting_time
                ?: $this->timeRange($group->start_time, $group->end_time),
            'location' => $schedule?->location ?: $group->location,
            'status' => $schedule?->status?->label() ?: $group->status?->label(),
            'audience_gender' => $group->resolvedAudienceGender()?->value,
            'audience_gender_label' => $group->resolvedAudienceGender()?->label(),
        ];
    }

    /**
     * @return Collection<int, Group>
     */
    private function activeHalaqohGroups(): Collection
    {
        return Group::query()
            ->active()
            ->whereHas('program', fn ($programQuery) => $programQuery
                ->where('code', ProgramCode::Halaqoh->value))
            ->with([
                'recurringSchedule',
                'teacher:id,full_name',
                'teacherUser:id,name',
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function recurringSchedulePayload(Schedule $schedule): array
    {
        $group = $schedule->group;

        return [
            'id' => $group?->id,
            'group_name' => $group?->name,
            'teacher_name' => $group?->teacherLabel(),
            'meeting_days' => $schedule->meetingDayLabels(),
            'meeting_time' => $schedule->meeting_time ?: $this->timeRange(
                $schedule->start_time,
                $schedule->end_time,
            ),
            'location' => $schedule->location ?: $group?->location,
            'status' => $schedule->status?->label(),
            'audience_gender' => $group?->resolvedAudienceGender()?->value,
            'audience_gender_label' => $group?->resolvedAudienceGender()?->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationGroupPayload(Group $group): array
    {
        $schedule = $group->recurringSchedule;
        $meetingDays = $schedule?->meetingDayLabels()
            ?: array_values(array_filter([$group->day?->label()]));
        $startTime = $this->formatTime($schedule?->start_time ?: $group->start_time);
        $endTime = $this->formatTime($schedule?->end_time ?: $group->end_time);

        return [
            ...$this->groupPayload($group),
            'registration_label' => sprintf(
                '%s, %s-%s WIB | %s',
                implode(', ', $meetingDays) ?: '-',
                str_replace(':', '.', $startTime),
                str_replace(':', '.', $endTime),
                $group->teacherLabel(),
            ),
        ];
    }

    private function timeRange(mixed $startTime, mixed $endTime): string
    {
        return $this->formatTime($startTime).' - '.$this->formatTime($endTime);
    }

    private function formatTime(mixed $time): string
    {
        if ($time instanceof \DateTimeInterface) {
            return $time->format('H:i');
        }

        return $time ? substr((string) $time, 0, 5) : '-';
    }
}
