<?php

namespace App\Http\Controllers\Activity;

use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJurnalPembinaanRequest;
use App\Http\Requests\UpdateJurnalPembinaanRequest;
use App\Models\Group;
use App\Models\Participant;
use App\Models\ParticipantJournal;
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
        Gate::authorize('viewAny', ParticipantJournal::class);

        return view('jurnal-pembinaan.index', [
            'groups' => $this->jurnalPembinaanService->groupsForFilter($request->user()),
            'participants' => $this->jurnalPembinaanService->participantsForFilter($request->user()),
            'studentCards' => $this->jurnalPembinaanService->studentCardsFor($request->user()),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ParticipantJournal::class);

        $result = $this->jurnalPembinaanService->datatable($request->all(), $request->user());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (ParticipantJournal $journal, int $index) => $this->datatableRow($journal, $request, $index))->values(),
        ]);
    }

    public function participants(Group $group, Request $request): JsonResponse
    {
        Gate::authorize('create', ParticipantJournal::class);

        $participants = $this->jurnalPembinaanService->participantsForGroup($group, $request->user(), $request->string('journal_date')->toString());

        return AjaxResponse::success('Peserta halaqoh berhasil dimuat.', [
            'participants' => $participants->map(fn (Participant $participant) => [
                'id' => $participant->id,
                'full_name' => $participant->full_name,
            ])->values(),
        ]);
    }

    public function store(StoreJurnalPembinaanRequest $request): JsonResponse
    {
        $journal = $this->jurnalPembinaanService->store($request->validated(), $request->user());

        return AjaxResponse::success('Jurnal pembinaan berhasil disimpan.', [
            'journal' => $this->journalPayload($journal),
        ]);
    }

    public function show(ParticipantJournal $participantJournal): JsonResponse
    {
        Gate::authorize('view', $participantJournal);

        return AjaxResponse::success('Detail jurnal pembinaan berhasil dimuat.', [
            'journal' => $this->journalPayload($participantJournal->loadMissing('participant', 'group.teacher', 'group.teacherUser', 'teacher', 'teacherUser')),
        ]);
    }

    public function update(UpdateJurnalPembinaanRequest $request, ParticipantJournal $participantJournal): JsonResponse
    {
        $participantJournal = $this->jurnalPembinaanService->update($participantJournal, $request->validated(), $request->user());

        return AjaxResponse::success('Jurnal pembinaan berhasil diperbarui.', [
            'journal' => $this->journalPayload($participantJournal),
        ]);
    }

    public function destroy(ParticipantJournal $participantJournal): JsonResponse
    {
        Gate::authorize('delete', $participantJournal);

        return AjaxResponse::success('Jurnal pembinaan tidak dihapus karena merupakan riwayat permanen.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(ParticipantJournal $journal, Request $request, int $index): array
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
    private function journalPayload(ParticipantJournal $journal): array
    {
        $journal->loadMissing('participant', 'group.teacher', 'group.teacherUser', 'teacher', 'teacherUser');

        return [
            'id' => $journal->id,
            'participant_id' => $journal->participant_id,
            'participant_label' => $journal->participant?->full_name,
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
