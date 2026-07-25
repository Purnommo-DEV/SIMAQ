<?php

namespace App\Http\Controllers\Activity;

use App\Enums\LearningDay;
use App\Enums\UserStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJadwalHalaqohRequest;
use App\Http\Requests\UpdateJadwalHalaqohRequest;
use App\Models\Schedule;
use App\Services\JadwalHalaqohService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JadwalHalaqohController extends Controller
{
    public function __construct(
        private readonly JadwalHalaqohService $jadwalHalaqohService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Schedule::class);

        return view('jadwal-halaqoh.index', [
            'statuses' => UserStatus::cases(),
            'days' => LearningDay::ordered(),
            'groups' => $this->jadwalHalaqohService->groupsForFilter($request->user()),
            'teachers' => $this->jadwalHalaqohService->teacherOptions(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Schedule::class);

        $result = $this->jadwalHalaqohService->datatable($request->all(), $request->user());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (Schedule $schedule, int $index) => $this->datatableRow($schedule, $request, $index))->values(),
        ]);
    }

    public function store(StoreJadwalHalaqohRequest $request): JsonResponse
    {
        $schedule = $this->jadwalHalaqohService->store($request->validated());

        return AjaxResponse::success('Jadwal halaqoh berhasil disimpan.', [
            'schedule' => $this->schedulePayload($schedule),
        ]);
    }

    public function show(Schedule $schedule): JsonResponse
    {
        Gate::authorize('view', $schedule);

        return AjaxResponse::success('Detail jadwal halaqoh berhasil dimuat.', [
            'schedule' => $this->schedulePayload($schedule->loadMissing('group.teacher', 'group.teacherUser')),
        ]);
    }

    public function update(UpdateJadwalHalaqohRequest $request, Schedule $schedule): JsonResponse
    {
        $schedule = $this->jadwalHalaqohService->update($schedule, $request->validated());

        return AjaxResponse::success('Jadwal halaqoh berhasil diperbarui.', [
            'schedule' => $this->schedulePayload($schedule),
        ]);
    }

    public function destroy(Schedule $schedule): JsonResponse
    {
        Gate::authorize('delete', $schedule);

        $this->jadwalHalaqohService->destroy($schedule);

        return AjaxResponse::success('Jadwal halaqoh berhasil dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(Schedule $schedule, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'schedule_date' => $schedule->schedule_date?->format('d/m/Y') ?? '-',
            'meeting_days' => e(implode(' • ', $schedule->meetingDayLabels()) ?: '-'),
            'meeting_time' => e($schedule->meeting_time ?: $this->timeRange($schedule)),
            'group' => e($schedule->group?->name ?? '-'),
            'teacher' => e($schedule->group?->teacherLabel() ?? '-'),
            'time' => $this->timeRange($schedule),
            'location' => e($schedule->location ?: $schedule->group?->location ?: '-'),
            'topic' => e($schedule->topic ?? '-'),
            'status' => view('jadwal-halaqoh.partials.status-badge', ['status' => $schedule->status])->render(),
            'created_at' => $schedule->created_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('jadwal-halaqoh.partials.actions', [
                'schedule' => $schedule,
                'canUpdate' => Gate::allows('update', $schedule),
                'canDelete' => Gate::allows('delete', $schedule),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function schedulePayload(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'schedule_type' => $schedule->schedule_type?->value,
            'group_id' => $schedule->group_id,
            'group_label' => $schedule->group?->name,
            'teacher_user_id' => $schedule->group?->teacher_user_id,
            'teacher_label' => $schedule->group?->teacherLabel(),
            'meeting_days' => $schedule->meeting_days ?? [],
            'meeting_days_label' => implode(' • ', $schedule->meetingDayLabels()) ?: '-',
            'meeting_time' => $schedule->meeting_time,
            'schedule_date' => $schedule->schedule_date?->format('Y-m-d'),
            'schedule_date_label' => $schedule->schedule_date?->format('d/m/Y'),
            'start_time' => $this->formatTime($schedule->start_time),
            'end_time' => $this->formatTime($schedule->end_time),
            'time' => $this->timeRange($schedule),
            'location' => $schedule->location,
            'location_label' => $schedule->location ?: $schedule->group?->location,
            'topic' => $schedule->topic,
            'notes' => $schedule->notes,
            'status' => $schedule->status?->value,
            'status_label' => $schedule->status?->label(),
            'created_at' => $schedule->created_at?->format('d/m/Y H:i'),
            'updated_at' => $schedule->updated_at?->format('d/m/Y H:i'),
        ];
    }

    private function timeRange(Schedule $schedule): string
    {
        return $this->formatTime($schedule->start_time).' - '.$this->formatTime($schedule->end_time);
    }

    private function formatTime(mixed $time): string
    {
        if ($time instanceof \DateTimeInterface) {
            return $time->format('H:i');
        }

        return substr((string) $time, 0, 5);
    }
}
