<?php

namespace App\Http\Controllers\Master;

use App\Enums\LearningDay;
use App\Enums\MemberGender;
use App\Enums\UserStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHalaqohRequest;
use App\Http\Requests\UpdateHalaqohRequest;
use App\Models\Group;
use App\Services\GuruAssignmentService;
use App\Services\HalaqohService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HalaqohController extends Controller
{
    public function __construct(
        private readonly HalaqohService $halaqohService,
        private readonly GuruAssignmentService $guruAssignmentService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Group::class);

        return view('halaqoh.index', [
            'days' => LearningDay::cases(),
            'genders' => MemberGender::cases(),
            'statuses' => UserStatus::cases(),
            'teachers' => $this->guruAssignmentService->guruUsers(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Group::class);

        $result = $this->halaqohService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (Group $group, int $index) => $this->datatableRow($group, $request, $index))->values(),
        ]);
    }

    public function store(StoreHalaqohRequest $request): JsonResponse
    {
        $group = $this->halaqohService->store($request->validated());

        return AjaxResponse::success('Data halaqoh berhasil disimpan.', [
            'group' => $this->groupPayload($group),
        ]);
    }

    public function show(Group $group): JsonResponse
    {
        Gate::authorize('view', $group);

        return AjaxResponse::success('Detail halaqoh berhasil dimuat.', [
            'group' => $this->groupPayload($group->loadMissing('teacher', 'program')),
        ]);
    }

    public function update(UpdateHalaqohRequest $request, Group $group): JsonResponse
    {
        $group = $this->halaqohService->update($group, $request->validated());

        return AjaxResponse::success('Data halaqoh berhasil diperbarui.', [
            'group' => $this->groupPayload($group),
        ]);
    }

    public function destroy(Group $group): JsonResponse
    {
        Gate::authorize('delete', $group);

        $this->halaqohService->destroy($group);

        return AjaxResponse::success('Data halaqoh berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(Group $group, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'name' => e($group->name),
            'teacher' => e($group->teacherLabel()),
            'location' => e($group->location ?? '-'),
            'day' => e($group->day?->label() ?? '-'),
            'time' => $this->timeRange($group),
            'status' => view('halaqoh.partials.status-badge', ['status' => $group->status])->render(),
            'created_at' => $group->created_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('halaqoh.partials.actions', [
                'group' => $group,
                'canUpdate' => Gate::allows('update', $group),
                'canDelete' => Gate::allows('delete', $group),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function groupPayload(Group $group): array
    {
        return [
            'id' => $group->id,
            'program_id' => $group->program_id,
            'program_label' => $group->program?->name,
            'teacher_id' => $group->teacher_id,
            'teacher_user_id' => $group->teacher_user_id,
            'teacher_label' => $group->teacherLabel(),
            'name' => $group->name,
            'audience_gender' => $group->audience_gender?->value,
            'audience_gender_label' => $group->resolvedAudienceGender()?->label(),
            'location' => $group->location,
            'day' => $group->day?->value,
            'day_label' => $group->day?->label(),
            'start_time' => $this->formatTime($group->start_time),
            'end_time' => $this->formatTime($group->end_time),
            'time' => $this->timeRange($group),
            'status' => $group->status?->value,
            'status_label' => $group->status?->label(),
            'created_at' => $group->created_at?->format('d/m/Y H:i'),
            'updated_at' => $group->updated_at?->format('d/m/Y H:i'),
        ];
    }

    private function timeRange(Group $group): string
    {
        return $this->formatTime($group->start_time).' - '.$this->formatTime($group->end_time);
    }

    private function formatTime(mixed $time): string
    {
        if ($time instanceof \DateTimeInterface) {
            return $time->format('H:i');
        }

        return substr((string) $time, 0, 5);
    }
}
