<?php

namespace App\Http\Controllers\Activity;

use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJurnalPembinaanRequest;
use App\Http\Requests\UpdateJurnalPembinaanRequest;
use App\Models\Group;
use App\Models\LearningJournal;
use App\Models\User;
use App\Services\JurnalPembinaanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JurnalPembinaanController extends Controller
{
    public function __construct(
        private readonly JurnalPembinaanService $jurnalPembinaanService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LearningJournal::class);

        return view('jurnal-pembinaan.index', [
            'groups' => $this->jurnalPembinaanService->groupsForFilter($request->user()),
            'members' => $this->jurnalPembinaanService->membersForFilter($request->user()),
            'memberCards' => $this->jurnalPembinaanService->memberCardsFor($request->user()),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', LearningJournal::class);

        $result = $this->jurnalPembinaanService->datatable($request->all(), $request->user());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (LearningJournal $journal, int $index) => $this->datatableRow($journal, $request, $index))->values(),
        ]);
    }

    public function members(Group $group, Request $request): JsonResponse
    {
        Gate::authorize('create', LearningJournal::class);

        $members = $this->jurnalPembinaanService->membersForGroup($group, $request->user(), $request->string('journal_date')->toString());
        $payload = $members->map(fn (User $member) => [
            'id' => $member->id,
            'name' => $member->name,
            'full_name' => $member->name,
            'member_profile_id' => $member->memberProfiles->first()?->id,
        ])->values();

        return AjaxResponse::success('Anggota halaqoh berhasil dimuat.', [
            'members' => $payload,
            'participants' => $payload,
        ]);
    }

    public function store(StoreJurnalPembinaanRequest $request): JsonResponse
    {
        $journal = $this->jurnalPembinaanService->store($request->validated(), $request->user());

        return AjaxResponse::success('Catatan belajar berhasil disimpan.', [
            'journal' => $this->journalPayload($journal),
        ]);
    }

    public function show(LearningJournal $learningJournal): JsonResponse
    {
        Gate::authorize('view', $learningJournal);

        return AjaxResponse::success('Detail catatan belajar berhasil dimuat.', [
            'journal' => $this->journalPayload($learningJournal->loadMissing('memberProfile.accountUsers', 'group.teacher', 'group.teacherUser', 'teacher', 'teacherUser')),
        ]);
    }

    public function update(UpdateJurnalPembinaanRequest $request, LearningJournal $learningJournal): JsonResponse
    {
        $learningJournal = $this->jurnalPembinaanService->update($learningJournal, $request->validated(), $request->user());

        return AjaxResponse::success('Catatan belajar berhasil diperbarui.', [
            'journal' => $this->journalPayload($learningJournal),
        ]);
    }

    public function destroy(Request $request, LearningJournal $learningJournal): JsonResponse
    {
        Gate::authorize('delete', $learningJournal);

        $this->jurnalPembinaanService->destroy($learningJournal, $request->user());

        return AjaxResponse::success('Catatan belajar berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(LearningJournal $journal, Request $request, int $index): array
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
            'actions' => view('jurnal-pembinaan.partials.actions', [
                'journal' => $journal,
                'canUpdate' => Gate::allows('update', $journal),
                'canDelete' => Gate::allows('delete', $journal),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function journalPayload(LearningJournal $journal): array
    {
        $journal->loadMissing('memberProfile.accountUsers', 'group.teacher', 'group.teacherUser', 'teacher', 'teacherUser');
        $member = $journal->memberProfile?->accountUsers->first();
        $memberLabel = $member?->name ?? $journal->memberProfile?->full_name;

        return [
            'id' => $journal->id,
            'user_id' => $member?->id,
            'member_profile_id' => $journal->participant_id,
            'member_label' => $memberLabel,
            'participant_id' => $journal->participant_id,
            'participant_label' => $memberLabel,
            'group_id' => $journal->group_id,
            'group_label' => $journal->group?->name,
            'teacher_id' => $journal->teacher_id,
            'teacher_user_id' => $journal->teacher_user_id,
            'teacher_label' => $journal->teacherLabel(),
            'journal_date' => $journal->journal_date?->format('Y-m-d'),
            'journal_date_label' => $journal->journal_date?->format('d/m/Y'),
            'topic' => $journal->topic,
            'note' => $journal->note,
            'next_target' => $journal->next_target,
            'created_at' => $journal->created_at?->format('d/m/Y H:i'),
            'updated_at' => $journal->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
