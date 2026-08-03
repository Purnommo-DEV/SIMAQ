<?php

namespace App\Http\Controllers\Report;

use App\Enums\MemberGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\LearningJournal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Services\LaporanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewReports');

        return view('laporan.index', [
            'groups' => Group::query()->active()->orderBy('name')->get(['id', 'name']),
            'members' => User::query()
                ->active()
                ->whereHas('role', fn (Builder $query) => $query
                    ->where('code', RoleCode::Member->value))
                ->orderBy('name')
                ->get(['id', 'name']),
            'genders' => MemberGender::cases(),
            'statuses' => UserStatus::cases(),
            'monthlySummary' => $this->laporanService->monthlySummary(),
        ]);
    }

    public function monthly(Request $request): JsonResponse
    {
        Gate::authorize('viewReports');

        return response()->json([
            'data' => $this->laporanService->monthlySummary($request->string('month')->toString()),
        ]);
    }

    public function attendance(Request $request): JsonResponse
    {
        Gate::authorize('viewReports');

        $result = $this->laporanService->attendanceRecap($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (AttendanceSession $session, int $index) => $this->attendanceRow($session, $request, $index))->values(),
        ]);
    }

    public function members(Request $request): JsonResponse
    {
        Gate::authorize('viewReports');

        $result = $this->laporanService->memberData($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (User $member, int $index) => $this->memberRow($member, $request, $index))->values(),
        ]);
    }

    public function journals(Request $request): JsonResponse
    {
        Gate::authorize('viewReports');

        $result = $this->laporanService->journalHistory($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (LearningJournal $journal, int $index) => $this->journalRow($journal, $request, $index))->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attendanceRow(AttendanceSession $session, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'meeting_date' => $session->meeting_date?->format('d/m/Y') ?? '-',
            'group' => e($session->group?->name ?? '-'),
            'teacher' => e($session->teacherLabel()),
            'topic' => e($session->topic),
            'details_count' => (int) $session->details_count,
            'present_count' => (int) $session->present_count,
            'permission_count' => (int) $session->permission_count,
            'sick_count' => (int) $session->sick_count,
            'absent_count' => (int) $session->absent_count,
            'created_at' => $session->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function memberRow(User $member, Request $request, int $index): array
    {
        $memberProfile = $member->memberProfiles->first();

        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'name' => e($member->name),
            'full_name' => e($member->name),
            'username' => e($member->username ?? '-'),
            'gender' => e($memberProfile?->gender?->label() ?? '-'),
            'phone' => e($memberProfile?->phone ?? '-'),
            'joined_at' => $memberProfile?->joined_at?->format('d/m/Y') ?? '-',
            'status' => view('admin.users.partials.status-badge', ['status' => $member->status])->render(),
            'active_memberships_count' => (int) ($memberProfile?->active_memberships_count ?? 0),
            'journals_count' => (int) ($memberProfile?->journals_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function journalRow(LearningJournal $journal, Request $request, int $index): array
    {
        $member = $journal->memberProfile?->accountUsers->first();
        $memberLabel = $member?->name ?? $journal->memberProfile?->full_name ?? '-';

        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'journal_date' => $journal->journal_date?->format('d/m/Y') ?? '-',
            'member' => e($memberLabel),
            'participant' => e($memberLabel),
            'group' => e($journal->group?->name ?? '-'),
            'teacher' => e($journal->teacherLabel()),
            'topic' => e($journal->topic),
            'next_target' => e($journal->next_target ?? '-'),
            'created_at' => $journal->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }
}
