<?php

namespace App\Http\Controllers\Setting;

use App\Enums\FaqStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFaqRequest;
use App\Http\Requests\UpdateFaqRequest;
use App\Models\Faq;
use App\Services\FaqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __construct(
        private readonly FaqService $faqService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Faq::class);

        return view('settings.faq.index', [
            'faqGroups' => $this->faqService->activeGroups(),
            'categories' => $this->faqService->categories(),
            'statuses' => FaqStatus::cases(),
            'canManageFaq' => auth()->user()?->can('faq.create') || auth()->user()?->can('faq.update') || auth()->user()?->can('faq.delete'),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Faq::class);

        $result = $this->faqService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']->map(fn (Faq $faq, int $index) => $this->datatableRow($faq, $request, $index))->values(),
        ]);
    }

    public function store(StoreFaqRequest $request): JsonResponse
    {
        $faq = $this->faqService->store($request->validated(), $request->user());

        return AjaxResponse::success('FAQ berhasil disimpan.', [
            'faq' => $this->faqPayload($faq),
        ]);
    }

    public function show(Faq $faq): JsonResponse
    {
        Gate::authorize('view', $faq);

        return AjaxResponse::success('Detail FAQ berhasil dimuat.', [
            'faq' => $this->faqPayload($faq->load(['creator', 'updater'])),
        ]);
    }

    public function update(UpdateFaqRequest $request, Faq $faq): JsonResponse
    {
        $faq = $this->faqService->update($faq, $request->validated(), $request->user());

        return AjaxResponse::success('FAQ berhasil diperbarui.', [
            'faq' => $this->faqPayload($faq),
        ]);
    }

    public function destroy(Request $request, Faq $faq): JsonResponse
    {
        Gate::authorize('delete', $faq);

        $this->faqService->destroy($faq, $request->user());

        return AjaxResponse::success('FAQ berhasil dihapus.');
    }

    public function toggleStatus(Request $request, Faq $faq): JsonResponse
    {
        Gate::authorize('update', $faq);

        $faq = $this->faqService->toggleStatus($faq, $request->user());

        return AjaxResponse::success('Status FAQ berhasil diperbarui.', [
            'faq' => $this->faqPayload($faq),
        ]);
    }

    public function moveUp(Request $request, Faq $faq): JsonResponse
    {
        Gate::authorize('update', $faq);

        $faq = $this->faqService->move($faq, 'up', $request->user());

        return AjaxResponse::success('Urutan FAQ berhasil diperbarui.', [
            'faq' => $this->faqPayload($faq),
        ]);
    }

    public function moveDown(Request $request, Faq $faq): JsonResponse
    {
        Gate::authorize('update', $faq);

        $faq = $this->faqService->move($faq, 'down', $request->user());

        return AjaxResponse::success('Urutan FAQ berhasil diperbarui.', [
            'faq' => $this->faqPayload($faq),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(Faq $faq, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'question' => e($faq->question),
            'category' => e($faq->category),
            'sort_order' => $faq->sort_order,
            'status' => view('settings.faq.partials.status-badge', ['status' => $faq->status])->render(),
            'answer_excerpt' => e(Str::limit(strip_tags($faq->answer), 96)),
            'updated_by' => e($faq->updater?->name ?? $faq->creator?->name ?? '-'),
            'updated_at' => $faq->updated_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('settings.faq.partials.actions', [
                'faq' => $faq,
                'canUpdate' => Gate::allows('update', $faq),
                'canDelete' => Gate::allows('delete', $faq),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function faqPayload(Faq $faq): array
    {
        return [
            'id' => $faq->id,
            'question' => $faq->question,
            'answer' => $faq->answer,
            'category' => $faq->category,
            'sort_order' => $faq->sort_order,
            'status' => $faq->status?->value,
            'status_label' => $faq->status?->label(),
            'created_by_name' => $faq->creator?->name,
            'updated_by_name' => $faq->updater?->name,
            'created_at' => $faq->created_at?->format('d/m/Y H:i'),
            'updated_at' => $faq->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
