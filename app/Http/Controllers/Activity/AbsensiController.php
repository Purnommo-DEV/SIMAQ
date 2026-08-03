<?php

namespace App\Http\Controllers\Activity;

use App\Enums\AttendanceStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddGuidedMeetingMemberRequest;
use App\Http\Requests\SaveGuidedMeetingRequest;
use App\Http\Requests\StoreAbsensiRequest;
use App\Http\Requests\UpdateAbsensiRequest;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\LearningJournal;
use App\Models\User;
use App\Services\AbsensiService;
use App\Services\GuidedMeetingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function __construct(
        private readonly AbsensiService $absensiService,
        private readonly GuidedMeetingService $guidedMeetingService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AttendanceSession::class);
        $canOpenGuidedMeeting = $request->user()->isTeacher()
            && Gate::allows('create', AttendanceSession::class)
            && Gate::allows('create', LearningJournal::class);

        return view('absensi.index', [
            'groups' => $this->absensiService->groupsForFilter($request->user()),
            'statuses' => AttendanceStatus::cases(),
            'guidedContext' => $canOpenGuidedMeeting
                ? $this->guidedMeetingService->contextForQuery(
                    $request->user(),
                    $request->input('group_id'),
                    $request->input('meeting_date'),
                )
                : null,
            'guidedSaveUrlTemplate' => route('absensi.guided.save', ['group' => '__ID__']),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceSession::class);

        $result = $this->absensiService->datatable($request->all(), $request->user());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (AttendanceSession $attendanceSession, int $index) => $this->datatableRow($attendanceSession, $request, $index))->values(),
        ]);
    }

    public function members(Group $group, Request $request): JsonResponse
    {
        Gate::authorize('create', AttendanceSession::class);

        $members = $this->absensiService->membersForGroup($group, $request->user(), $request->string('meeting_date')->toString());

        return AjaxResponse::success('Anggota halaqoh berhasil dimuat.', [
            'members' => $members->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'full_name' => $member->name,
                'member_profile_id' => $member->memberProfiles->first()?->id,
            ])->values(),
        ]);
    }

    public function saveGuidedMeeting(SaveGuidedMeetingRequest $request, Group $group): JsonResponse
    {
        Gate::authorize('create', AttendanceSession::class);
        Gate::authorize('create', LearningJournal::class);

        $result = $this->guidedMeetingService->saveMember($group, $request->validated(), $request->user());

        return AjaxResponse::success(
            $result['meeting_completed'] ? 'Pertemuan selesai.' : 'Simpan berhasil.',
            ['guided' => $result],
        );
    }

    public function guidedMembers(Group $group, Request $request): JsonResponse
    {
        Gate::authorize('create', AttendanceSession::class);
        Gate::authorize('create', LearningJournal::class);

        return AjaxResponse::success('Peserta untuk halaqoh berhasil dimuat.', [
            'members' => $this->guidedMeetingService
                ->searchMemberCandidates($group, $request->user(), $request->string('search')->toString())
                ->values(),
        ]);
    }

    public function addGuidedMember(AddGuidedMeetingMemberRequest $request, Group $group): JsonResponse
    {
        Gate::authorize('create', AttendanceSession::class);
        Gate::authorize('create', LearningJournal::class);

        $membership = $this->guidedMeetingService->addMember(
            $group,
            (int) $request->validated('user_id'),
            $request->user(),
            (string) $request->validated('meeting_date'),
        );

        return AjaxResponse::success('Peserta berhasil ditambahkan ke halaqoh.', [
            'membership' => $membership,
        ]);
    }

    public function store(StoreAbsensiRequest $request): JsonResponse
    {
        $attendanceSession = $this->absensiService->store($request->validated(), $request->user());

        return AjaxResponse::success('Absensi berhasil disimpan.', [
            'attendance' => $this->attendancePayload($attendanceSession),
        ]);
    }

    public function show(AttendanceSession $attendanceSession): JsonResponse
    {
        Gate::authorize('view', $attendanceSession);

        return AjaxResponse::success('Detail absensi berhasil dimuat.', [
            'attendance' => $this->attendancePayload($attendanceSession->loadMissing('group.teacher', 'group.teacherUser', 'teacher', 'teacherUser', 'details.memberProfile.accountUsers')),
        ]);
    }

    public function update(UpdateAbsensiRequest $request, AttendanceSession $attendanceSession): JsonResponse
    {
        $attendanceSession = $this->absensiService->update($attendanceSession, $request->validated(), $request->user());

        return AjaxResponse::success('Absensi berhasil diperbarui.', [
            'attendance' => $this->attendancePayload($attendanceSession),
        ]);
    }

    public function destroy(AttendanceSession $attendanceSession): JsonResponse
    {
        Gate::authorize('delete', $attendanceSession);

        $this->absensiService->destroy($attendanceSession);

        return AjaxResponse::success('Absensi berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(AttendanceSession $attendanceSession, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'meeting_date' => $attendanceSession->meeting_date?->format('d/m/Y') ?? '-',
            'group' => e($attendanceSession->group?->name ?? '-'),
            'teacher' => e($attendanceSession->teacherLabel()),
            'topic' => e($attendanceSession->topic),
            'details_count' => (int) $attendanceSession->details_count,
            'present_count' => (int) $attendanceSession->present_count,
            'permission_count' => (int) $attendanceSession->permission_count,
            'sick_count' => (int) $attendanceSession->sick_count,
            'absent_count' => (int) $attendanceSession->absent_count,
            'created_at' => $attendanceSession->created_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('absensi.partials.actions', [
                'attendance' => $attendanceSession,
                'canUpdate' => Gate::allows('update', $attendanceSession),
                'canDelete' => Gate::allows('delete', $attendanceSession),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attendancePayload(AttendanceSession $attendanceSession): array
    {
        $attendanceSession->loadMissing('group.teacher', 'group.teacherUser', 'teacher', 'teacherUser', 'details.memberProfile.accountUsers');

        return [
            'id' => $attendanceSession->id,
            'group_id' => $attendanceSession->group_id,
            'group_label' => $attendanceSession->group?->name,
            'teacher_id' => $attendanceSession->teacher_id,
            'teacher_user_id' => $attendanceSession->teacher_user_id,
            'teacher_label' => $attendanceSession->teacherLabel(),
            'meeting_date' => $attendanceSession->meeting_date?->format('Y-m-d'),
            'meeting_date_label' => $attendanceSession->meeting_date?->format('d/m/Y'),
            'topic' => $attendanceSession->topic,
            'notes' => $attendanceSession->notes,
            'details' => $attendanceSession->details
                ->map(function (AttendanceDetail $detail) {
                    $member = $detail->memberProfile?->accountUsers->first();
                    $memberLabel = $member?->name ?? $detail->memberProfile?->full_name;

                    return [
                        'user_id' => $member?->id,
                        'member_profile_id' => $detail->participant_id,
                        'member_label' => $memberLabel,
                        'participant_id' => $detail->participant_id,
                        'participant_label' => $memberLabel,
                        'status' => $detail->status?->value,
                        'status_label' => $detail->status?->label(),
                        'remark' => $detail->remark,
                    ];
                })
                ->sortBy('member_label')
                ->values(),
            'created_at' => $attendanceSession->created_at?->format('d/m/Y H:i'),
            'updated_at' => $attendanceSession->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
