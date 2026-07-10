<?php

namespace App\Http\Controllers\Master;

use App\Enums\ParticipantGender;
use App\Enums\UserStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePesertaRequest;
use App\Http\Requests\UpdatePesertaRequest;
use App\Models\Participant;
use App\Services\PesertaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PesertaController extends Controller
{
    public function __construct(
        private readonly PesertaService $pesertaService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Participant::class);

        return view('peserta.index', [
            'genders' => ParticipantGender::cases(),
            'statuses' => UserStatus::cases(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Participant::class);

        $result = $this->pesertaService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (Participant $participant, int $index) => $this->datatableRow($participant, $request, $index))->values(),
        ]);
    }

    public function store(StorePesertaRequest $request): JsonResponse
    {
        $participant = $this->pesertaService->store($request->validated());

        return AjaxResponse::success('Data peserta berhasil disimpan.', [
            'participant' => $this->participantPayload($participant),
        ]);
    }

    public function show(Participant $participant): JsonResponse
    {
        Gate::authorize('view', $participant);

        return AjaxResponse::success('Detail peserta berhasil dimuat.', [
            'participant' => $this->participantPayload($participant),
        ]);
    }

    public function update(UpdatePesertaRequest $request, Participant $participant): JsonResponse
    {
        $participant = $this->pesertaService->update($participant, $request->validated());

        return AjaxResponse::success('Data peserta berhasil diperbarui.', [
            'participant' => $this->participantPayload($participant),
        ]);
    }

    public function destroy(Participant $participant): JsonResponse
    {
        Gate::authorize('delete', $participant);

        $this->pesertaService->destroy($participant);

        return AjaxResponse::success('Data peserta berhasil dihapus.');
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
            'created_at' => $participant->created_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('peserta.partials.actions', [
                'participant' => $participant,
                'canUpdate' => Gate::allows('update', $participant),
                'canDelete' => Gate::allows('delete', $participant),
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
            'gender' => $participant->gender?->value,
            'gender_label' => $participant->gender?->label(),
            'phone' => $participant->phone,
            'address' => $participant->address,
            'joined_at' => $participant->joined_at?->format('Y-m-d'),
            'joined_at_label' => $participant->joined_at?->format('d/m/Y'),
            'status' => $participant->status?->value,
            'status_label' => $participant->status?->label(),
            'created_at' => $participant->created_at?->format('d/m/Y H:i'),
            'updated_at' => $participant->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
