<?php

namespace App\Services;

use App\Enums\ProgramCode;
use App\Enums\UserStatus;
use App\Models\Faq;
use App\Models\Group;
use App\Models\Participant;
use App\Models\ParticipantJournal;
use App\Models\Schedule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PublicPortalService
{
    public function __construct(
        private readonly PesertaService $pesertaService,
        private readonly KeanggotaanHalaqohService $keanggotaanHalaqohService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function landingData(): array
    {
        $directory = $this->halaqohDirectory();
        $groups = $directory->flatten(1);

        return [
            'scheduleGroups' => $this->scheduleGroups(6),
            'faqItems' => $this->activeFaqs(5),
            'stats' => [
                'teachers' => $directory->count(),
                'groups' => $groups->count(),
                'memberships' => $groups->sum('participant_count'),
            ],
        ];
    }

    /**
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public function scheduleGroups(?int $limit = null): Collection
    {
        $query = Schedule::query()
            ->active()
            ->whereDate('schedule_date', '>=', today())
            ->whereHas('group', fn ($query) => $query
                ->active()
                ->whereHas('program', fn ($programQuery) => $programQuery->where('code', ProgramCode::Halaqoh->value)))
            ->with([
                'group:id,program_id,teacher_id,teacher_user_id,name,location,day,start_time,end_time,status',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->orderBy('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()
            ->groupBy(fn (Schedule $schedule) => $schedule->group?->teacherLabel() ?? 'Guru belum ditentukan')
            ->map(fn (Collection $schedules) => $schedules
                ->map(fn (Schedule $schedule) => $this->schedulePayload($schedule))
                ->values());
    }

    /**
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public function halaqohDirectory(): Collection
    {
        return Group::query()
            ->active()
            ->whereHas('program', fn ($query) => $query->where('code', ProgramCode::Halaqoh->value))
            ->with(['program:id,code,name', 'teacher:id,full_name', 'teacherUser:id,name'])
            ->withCount([
                'memberships as participant_count' => fn ($query) => $query->active(),
            ])
            ->orderBy('day')
            ->orderBy('start_time')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Group $group) => $group->teacherLabel())
            ->map(fn (Collection $groups) => $groups
                ->map(fn (Group $group) => [
                    'group_name' => $group->name,
                    'teacher_name' => $group->teacherLabel(),
                    'program_name' => $group->program?->name,
                    'schedule' => $this->groupScheduleLabel($group),
                    'location' => $group->location,
                    'participant_count' => (int) $group->participant_count,
                    'status' => $group->status?->label(),
                ])
                ->values());
    }

    /**
     * @return Collection<int, Group>
     */
    public function registrationGroups(): Collection
    {
        return Group::query()
            ->active()
            ->whereHas('program', fn ($query) => $query->where('code', ProgramCode::Halaqoh->value))
            ->with(['teacher:id,full_name', 'teacherUser:id,name'])
            ->orderBy('day')
            ->orderBy('start_time')
            ->orderBy('name')
            ->get();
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
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array
    {
        $group = Group::query()
            ->active()
            ->whereHas('program', fn ($query) => $query->where('code', ProgramCode::Halaqoh->value))
            ->with(['teacher:id,full_name', 'teacherUser:id,name'])
            ->find($data['group_id']);

        if (! $group) {
            throw ValidationException::withMessages([
                'group_id' => 'Halaqah tidak tersedia untuk pendaftaran.',
            ]);
        }

        return DB::transaction(function () use ($data, $group) {
            $participant = $this->pesertaService->store([
                'full_name' => $data['full_name'],
                'gender' => $data['gender'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'joined_at' => today()->toDateString(),
                'status' => UserStatus::Active->value,
            ]);

            $this->keanggotaanHalaqohService->store([
                'participant_id' => $participant->id,
                'group_id' => $group->id,
                'joined_at' => today()->toDateString(),
                'status' => UserStatus::Active->value,
            ]);

            Log::info('Pendaftaran publik HAQU.', [
                'participant_id' => $participant->id,
                'group_id' => $group->id,
            ]);

            return [
                'participant_name' => $participant->full_name,
                'participant_code' => $this->participantCode($participant),
                'group_name' => $group->name,
                'teacher_name' => $group->teacherLabel(),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function lookupLearningHistory(array $data): array
    {
        $participant = $this->participantFromCode($data['participant_code']);

        if (! $participant || ! hash_equals($this->normalizedPhone($participant->phone), $this->normalizedPhone($data['phone']))) {
            throw ValidationException::withMessages([
                'participant_code' => 'Kode peserta atau nomor WhatsApp tidak cocok.',
            ]);
        }

        $memberships = $participant->memberships()
            ->active()
            ->with([
                'group:id,teacher_id,teacher_user_id,name,location,day,start_time,end_time',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
            ])
            ->orderByDesc('joined_at')
            ->get();

        $journals = $participant->journals()
            ->with([
                'group:id,teacher_id,teacher_user_id,name',
                'group.teacher:id,full_name',
                'group.teacherUser:id,name',
                'teacher:id,full_name',
                'teacherUser:id,name',
            ])
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->get();

        return [
            'participant' => [
                'full_name' => $participant->full_name,
                'gender' => $participant->gender?->label(),
                'joined_at' => $participant->joined_at?->locale('id')->translatedFormat('d F Y'),
            ],
            'memberships' => $memberships->map(fn ($membership) => [
                'group_name' => $membership->group?->name,
                'teacher_name' => $membership->group?->teacherLabel(),
                'schedule' => $this->groupScheduleLabel($membership->group),
                'location' => $membership->group?->location,
            ])->values(),
            'journals' => $journals->map(fn (ParticipantJournal $journal) => [
                'date' => $journal->journal_date?->locale('id')->translatedFormat('l, d F Y'),
                'teacher_name' => $journal->teacherLabel(),
                'topic' => $journal->topic,
                'note' => $journal->note,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function schedulePayload(Schedule $schedule): array
    {
        return [
            'date' => $schedule->schedule_date?->locale('id')->translatedFormat('l, d F Y'),
            'group' => $schedule->group?->name,
            'teacher' => $schedule->group?->teacherLabel(),
            'time' => $this->timeRange($schedule->start_time, $schedule->end_time),
            'location' => $schedule->location ?: $schedule->group?->location,
            'status' => $schedule->status?->label(),
        ];
    }

    private function participantCode(Participant $participant): string
    {
        $encodedId = strtoupper(base_convert((string) $participant->id, 10, 36));
        $signature = $this->participantSignature($participant);

        return "HAQ-{$encodedId}-{$signature}";
    }

    private function participantFromCode(string $code): ?Participant
    {
        if (! preg_match('/^HAQ-([0-9A-Z]+)-([A-F0-9]{12})$/', strtoupper($code), $matches)) {
            return null;
        }

        $participantId = (int) base_convert($matches[1], 36, 10);
        $participant = Participant::query()->find($participantId);

        if (! $participant || ! hash_equals($this->participantSignature($participant), $matches[2])) {
            return null;
        }

        return $participant;
    }

    private function participantSignature(Participant $participant): string
    {
        $payload = implode('|', [
            $participant->id,
            $participant->created_at?->getTimestamp() ?? 0,
            $this->normalizedPhone($participant->phone),
        ]);

        return strtoupper(substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 12));
    }

    private function normalizedPhone(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone) ?? '';
    }

    private function groupScheduleLabel(?Group $group): string
    {
        if (! $group) {
            return '-';
        }

        return ($group->day?->label() ?? '-').' · '.$this->timeRange($group->start_time, $group->end_time);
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

        return substr((string) $time, 0, 5);
    }
}
