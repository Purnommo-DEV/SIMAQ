<?php

namespace App\Http\Controllers\Activity;

use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\ParticipantJournal;
use App\Services\TimelinePesertaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TimelinePesertaController extends Controller
{
    public function __construct(
        private readonly TimelinePesertaService $timelinePesertaService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewTimelineAny', Participant::class);

        return view('timeline-peserta.index');
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewTimelineAny', Participant::class);

        $result = $this->timelinePesertaService->datatable($request->all(), $request->user());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (Participant $participant, int $index) => $this->datatableRow($participant, $request, $index))->values(),
        ]);
    }

    public function show(Participant $participant): JsonResponse
    {
        Gate::authorize('view', $participant);

        $journals = $this->timelinePesertaService->journalsForParticipant($participant);

        return AjaxResponse::success('Timeline peserta berhasil dimuat.', [
            'participant' => $this->participantPayload($participant),
            'journals' => $journals->map(fn (ParticipantJournal $journal) => $this->journalPayload($journal))->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(Participant $participant, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'full_name' => e($participant->full_name),
            'gender' => e($participant->gender?->label() ?? '-'),
            'phone' => e($participant->phone ?? '-'),
            'joined_at' => $participant->joined_at?->format('d/m/Y') ?? '-',
            'status' => view('peserta.partials.status-badge', ['status' => $participant->status])->render(),
            'journals_count' => (int) $participant->journals_count,
            'latest_journal' => $participant->journals_max_journal_date ? Carbon::parse($participant->journals_max_journal_date)->format('d/m/Y') : '-',
            'actions' => view('timeline-peserta.partials.actions', [
                'participant' => $participant,
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function participantPayload(Participant $participant): array
    {
        return [
            'id' => $participant->id,
            'full_name' => $participant->full_name,
            'gender_label' => $participant->gender?->label(),
            'phone' => $participant->phone,
            'joined_at_label' => $participant->joined_at?->format('d/m/Y'),
            'status_label' => $participant->status?->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function journalPayload(ParticipantJournal $journal): array
    {
        return [
            'id' => $journal->id,
            'journal_date_label' => $journal->journal_date?->format('d/m/Y'),
            'group_label' => $journal->group?->name,
            'teacher_label' => $journal->teacherLabel(),
            'topic' => $journal->topic,
            'note' => $journal->note,
            'next_target' => $journal->next_target,
        ];
    }
}
