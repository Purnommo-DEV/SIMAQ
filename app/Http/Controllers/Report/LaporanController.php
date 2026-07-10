<?php

namespace App\Http\Controllers\Report;

use App\Enums\ParticipantGender;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\Participant;
use App\Models\ParticipantJournal;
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
            'participants' => Participant::query()->active()->orderBy('full_name')->get(['id', 'full_name']),
            'genders' => ParticipantGender::cases(),
            'statuses' => UserStatus::cases(),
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

    public function participants(Request $request): JsonResponse
    {
        Gate::authorize('viewReports');

        $result = $this->laporanService->participantData($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (Participant $participant, int $index) => $this->participantRow($participant, $request, $index))->values(),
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
            'data' => $result['data']->map(fn (ParticipantJournal $journal, int $index) => $this->journalRow($journal, $request, $index))->values(),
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
    private function participantRow(Participant $participant, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'full_name' => e($participant->full_name),
            'gender' => e($participant->gender?->label() ?? '-'),
            'phone' => e($participant->phone ?? '-'),
            'joined_at' => $participant->joined_at?->format('d/m/Y') ?? '-',
            'status' => view('peserta.partials.status-badge', ['status' => $participant->status])->render(),
            'active_memberships_count' => (int) $participant->active_memberships_count,
            'journals_count' => (int) $participant->journals_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function journalRow(ParticipantJournal $journal, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'journal_date' => $journal->journal_date?->format('d/m/Y') ?? '-',
            'participant' => e($journal->participant?->full_name ?? '-'),
            'group' => e($journal->group?->name ?? '-'),
            'teacher' => e($journal->teacherLabel()),
            'topic' => e($journal->topic),
            'next_target' => e($journal->next_target ?? '-'),
            'created_at' => $journal->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }
}
