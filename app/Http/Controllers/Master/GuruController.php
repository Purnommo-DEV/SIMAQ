<?php

namespace App\Http\Controllers\Master;

use App\Enums\UserStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGuruRequest;
use App\Http\Requests\UpdateGuruRequest;
use App\Models\Teacher;
use App\Services\GuruService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GuruController extends Controller
{
    public function __construct(
        private readonly GuruService $guruService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Teacher::class);

        return view('guru.index', [
            'statuses' => UserStatus::cases(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Teacher::class);

        $result = $this->guruService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (Teacher $teacher, int $index) => $this->datatableRow($teacher, $request, $index))->values(),
        ]);
    }

    public function store(StoreGuruRequest $request): JsonResponse
    {
        $teacher = $this->guruService->store($request->validated());

        return AjaxResponse::success('Data guru berhasil disimpan.', [
            'teacher' => $this->teacherPayload($teacher),
        ]);
    }

    public function show(Teacher $teacher): JsonResponse
    {
        Gate::authorize('view', $teacher);

        return AjaxResponse::success('Detail guru berhasil dimuat.', [
            'teacher' => $this->teacherPayload($teacher),
        ]);
    }

    public function update(UpdateGuruRequest $request, Teacher $teacher): JsonResponse
    {
        $teacher = $this->guruService->update($teacher, $request->validated());

        return AjaxResponse::success('Data guru berhasil diperbarui.', [
            'teacher' => $this->teacherPayload($teacher),
        ]);
    }

    public function destroy(Teacher $teacher): JsonResponse
    {
        Gate::authorize('delete', $teacher);

        $this->guruService->destroy($teacher);

        return AjaxResponse::success('Data guru berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(Teacher $teacher, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'full_name' => e($teacher->full_name),
            'phone' => e($teacher->phone ?? '-'),
            'email' => e($teacher->email ?? '-'),
            'status' => view('guru.partials.status-badge', ['status' => $teacher->status])->render(),
            'created_at' => $teacher->created_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('guru.partials.actions', [
                'teacher' => $teacher,
                'canUpdate' => Gate::allows('update', $teacher),
                'canDelete' => Gate::allows('delete', $teacher),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function teacherPayload(Teacher $teacher): array
    {
        return [
            'id' => $teacher->id,
            'full_name' => $teacher->full_name,
            'phone' => $teacher->phone,
            'email' => $teacher->email,
            'status' => $teacher->status?->value,
            'status_label' => $teacher->status?->label(),
            'created_at' => $teacher->created_at?->format('d/m/Y H:i'),
            'updated_at' => $teacher->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
