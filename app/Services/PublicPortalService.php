<?php

namespace App\Services;

use App\Enums\ProgramCode;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Faq;
use App\Models\Group;
use App\Models\MemberProfile;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicPortalService
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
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
                'memberships' => $groups->sum('member_count'),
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
                'memberships as member_count' => fn ($query) => $query->active(),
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
                    'member_count' => (int) $group->member_count,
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
            $this->ensureRegistrationIsUnique($data);

            $role = Role::query()
                ->active()
                ->where('code', RoleCode::Member->value)
                ->firstOrFail();
            $identity = $this->registrationIdentity($data['full_name'], $data['phone']);

            $user = $this->userManagementService->store([
                'name' => $data['full_name'],
                'username' => $identity['username'],
                'email' => $identity['email'],
                'password' => Str::password(32),
                'role_id' => $role->id,
                'gender' => $data['gender'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'status' => UserStatus::Active->value,
            ]);

            $this->keanggotaanHalaqohService->store([
                'user_id' => $user->id,
                'group_id' => $group->id,
                'joined_at' => today()->toDateString(),
                'status' => UserStatus::Active->value,
            ]);

            Log::info('Pendaftaran publik HAQU.', [
                'user_id' => $user->id,
                'group_id' => $group->id,
            ]);

            return [
                'user_name' => $user->name,
                'member_name' => $user->name,
                // Compatibility key for clients deployed before the User architecture.
                'participant_name' => $user->name,
                'group_name' => $group->name,
                'teacher_name' => $group->teacherLabel(),
            ];
        });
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureRegistrationIsUnique(array $data): void
    {
        $duplicateExists = MemberProfile::withTrashed()
            ->where('full_name', $data['full_name'])
            ->where('phone', $data['phone'])
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'full_name' => 'User dengan identitas yang sama sudah terdaftar.',
            ]);
        }
    }

    /**
     * @return array{username:string,email:string}
     */
    private function registrationIdentity(string $name, string $phone): array
    {
        $phoneDigits = preg_replace('/\D+/', '', $phone) ?: 'user';
        $base = Str::limit(Str::slug($name, '_'), 60, '');
        $base = trim($base, '_') ?: 'user';
        $suffix = substr($phoneDigits, -8);
        $usernameBase = Str::limit("{$base}_{$suffix}", 90, '');
        $username = $usernameBase;
        $counter = 2;

        while (User::withTrashed()->where('username', $username)->exists()) {
            $username = Str::limit($usernameBase, 95 - strlen((string) $counter), '')."_{$counter}";
            $counter++;
        }

        $emailBase = "registration.{$phoneDigits}";
        $email = "{$emailBase}@haqu.local";
        $counter = 2;

        while (User::withTrashed()->where('email', $email)->exists()) {
            $email = "{$emailBase}.{$counter}@haqu.local";
            $counter++;
        }

        return compact('username', 'email');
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
