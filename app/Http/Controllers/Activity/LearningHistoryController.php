<?php

namespace App\Http\Controllers\Activity;

use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Models\LearningJournal;
use App\Models\MemberProfile;
use App\Models\User;
use App\Services\LearningHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LearningHistoryController extends Controller
{
    public function __construct(
        private readonly LearningHistoryService $learningHistoryService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewLearningHistoryAny', User::class);

        return view('learning-history.index');
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewLearningHistoryAny', User::class);

        $result = $this->learningHistoryService->datatable($request->all(), $request->user());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (User $member, int $index) => $this->datatableRow($member, $request, $index))->values(),
        ]);
    }

    public function show(Request $request, User $member): JsonResponse
    {
        Gate::authorize('viewLearningHistory', $member);

        $memberProfile = $this->learningHistoryService->profileFor($member);
        $journals = $this->learningHistoryService->journalsForMember($member);

        return AjaxResponse::success('Riwayat belajar anggota berhasil dimuat.', [
            'member' => $this->memberPayload($member, $memberProfile),
            'journals' => $journals->map(fn (LearningJournal $journal) => $this->journalPayload($journal, $request->user()))->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(User $member, Request $request, int $index): array
    {
        $memberProfile = $member->memberProfiles->first();
        $groupLabels = $memberProfile?->memberships
            ?->map(fn ($membership) => $membership->group?->name)
            ->filter()
            ->unique()
            ->values()
            ?? collect();
        $participantName = e($member->name);
        $participantInitial = e(mb_strtoupper(mb_substr($member->name, 0, 1)));

        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'name' => e($member->name),
            'full_name' => e($member->name),
            'participant' => '<span class="inline-flex min-w-0 items-center gap-2"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-xs font-black text-emerald-800">'.$participantInitial.'</span><span class="min-w-0 break-words font-black">'.$participantName.'</span></span>',
            'username' => e($member->username ?? '-'),
            'group_label' => e($groupLabels->isNotEmpty() ? $groupLabels->implode(', ') : '-'),
            'gender' => e($memberProfile?->gender?->label() ?? '-'),
            'phone' => e($memberProfile?->phone ?? '-'),
            'joined_at' => $memberProfile?->joined_at?->format('d/m/Y') ?? '-',
            'status' => view('admin.users.partials.status-badge', ['status' => $member->status])->render(),
            'journals_count' => (int) ($memberProfile?->journals_count ?? 0),
            'latest_topic' => e($memberProfile?->latestJournal?->topic ?? '-'),
            'latest_journal' => $memberProfile?->journals_max_journal_date
                ? Carbon::parse($memberProfile->journals_max_journal_date)->format('d/m/Y')
                : '-',
            'actions' => view('learning-history.partials.actions', [
                'member' => $member,
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function memberPayload(User $member, MemberProfile $memberProfile): array
    {
        return [
            'id' => $member->id,
            'name' => $member->name,
            'full_name' => $member->name,
            'username' => $member->username,
            'gender_label' => $memberProfile->gender?->label(),
            'phone' => $memberProfile->phone,
            'joined_at_label' => $memberProfile->joined_at?->format('d/m/Y'),
            'status_label' => $member->status?->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function journalPayload(LearningJournal $journal, User $viewer): array
    {
        $canUpdate = Gate::forUser($viewer)->allows('update', $journal);
        $canDelete = Gate::forUser($viewer)->allows('delete', $journal);

        return [
            'id' => $journal->id,
            'journal_date' => $journal->journal_date?->toDateString(),
            'journal_date_label' => $journal->journal_date?->format('d/m/Y'),
            'group_label' => $journal->group?->name,
            'teacher_label' => $journal->teacherLabel(),
            'timeline_status' => $journal->timeline_status,
            'timeline_status_label' => $journal->timeline_status_label,
            'is_latest_record' => (bool) $journal->is_latest_record,
            'can_update' => $canUpdate,
            'can_delete' => $canDelete,
            'is_read_only' => ! $canUpdate,
            'topic' => $journal->topic,
            'note' => $journal->note,
            'next_target' => $journal->next_target,
        ];
    }
}
