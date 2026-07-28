<?php

namespace App\Http\Controllers\Master;

use App\Enums\IslamicQuoteCategory;
use App\Enums\IslamicQuoteDisplayMode;
use App\Enums\IslamicQuoteStatus;
use App\Helpers\AjaxResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIslamicQuoteRequest;
use App\Http\Requests\UpdateIslamicQuoteDisplayModeRequest;
use App\Http\Requests\UpdateIslamicQuoteRequest;
use App\Models\IslamicQuote;
use App\Services\IslamicQuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IslamicQuoteController extends Controller
{
    public function __construct(
        private readonly IslamicQuoteService $islamicQuoteService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', IslamicQuote::class);

        return view('master.islamic-quotes.index', [
            'categories' => IslamicQuoteCategory::cases(),
            'statuses' => IslamicQuoteStatus::cases(),
            'displayModes' => IslamicQuoteDisplayMode::cases(),
            'displayMode' => $this->islamicQuoteService->displayMode(),
            'canUpdateDisplayMode' => auth()->user()?->can('updateDisplayMode', IslamicQuote::class) ?? false,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', IslamicQuote::class);

        $result = $this->islamicQuoteService->datatable($request->all());

        return response()->json([
            'draw' => $result['draw'],
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $result['data']
                ->map(fn (IslamicQuote $quote, int $index) => $this->datatableRow($quote, $request, $index))
                ->values(),
        ]);
    }

    public function store(StoreIslamicQuoteRequest $request): JsonResponse
    {
        $quote = $this->islamicQuoteService->store($request->validated(), $request->user());

        return AjaxResponse::success('Kutipan Islami berhasil disimpan.', [
            'quote' => $this->quotePayload($quote),
        ]);
    }

    public function show(IslamicQuote $islamicQuote): JsonResponse
    {
        Gate::authorize('view', $islamicQuote);

        return AjaxResponse::success('Detail kutipan berhasil dimuat.', [
            'quote' => $this->quotePayload($islamicQuote->load(['creator', 'updater'])),
        ]);
    }

    public function update(UpdateIslamicQuoteRequest $request, IslamicQuote $islamicQuote): JsonResponse
    {
        $quote = $this->islamicQuoteService->update($islamicQuote, $request->validated(), $request->user());

        return AjaxResponse::success('Kutipan Islami berhasil diperbarui.', [
            'quote' => $this->quotePayload($quote),
        ]);
    }

    public function destroy(Request $request, IslamicQuote $islamicQuote): JsonResponse
    {
        Gate::authorize('delete', $islamicQuote);

        $this->islamicQuoteService->destroy($islamicQuote, $request->user());

        return AjaxResponse::success('Kutipan Islami berhasil dihapus.');
    }

    public function toggleStatus(Request $request, IslamicQuote $islamicQuote): JsonResponse
    {
        Gate::authorize('update', $islamicQuote);

        $quote = $this->islamicQuoteService->toggleStatus($islamicQuote, $request->user());

        return AjaxResponse::success('Status kutipan berhasil diperbarui.', [
            'quote' => $this->quotePayload($quote),
        ]);
    }

    public function updateDisplayMode(UpdateIslamicQuoteDisplayModeRequest $request): JsonResponse
    {
        $mode = IslamicQuoteDisplayMode::from($request->validated('display_mode'));
        $setting = $this->islamicQuoteService->updateDisplayMode($mode, $request->user());

        return AjaxResponse::success('Mode tampilan kutipan berhasil diperbarui.', [
            'display_mode' => $setting->display_mode?->value,
            'display_mode_label' => $setting->display_mode?->label(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datatableRow(IslamicQuote $quote, Request $request, int $index): array
    {
        return [
            'row_number' => (int) $request->input('start', 0) + $index + 1,
            'title' => e($quote->title ?: '-'),
            'quote_text' => e(Str::limit($quote->quote_text, 100)),
            'reference' => e($quote->reference),
            'category' => view('master.islamic-quotes.partials.category-badge', ['category' => $quote->category])->render(),
            'display_order' => $quote->display_order ?? '-',
            'status' => view('master.islamic-quotes.partials.status-badge', ['status' => $quote->status])->render(),
            'published_at' => $quote->published_at?->format('d/m/Y H:i') ?? '-',
            'updated_by' => e($quote->updater?->name ?? $quote->creator?->name ?? '-'),
            'updated_at' => $quote->updated_at?->format('d/m/Y H:i') ?? '-',
            'actions' => view('master.islamic-quotes.partials.actions', [
                'quote' => $quote,
                'canUpdate' => Gate::allows('update', $quote),
                'canDelete' => Gate::allows('delete', $quote),
            ])->render(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function quotePayload(IslamicQuote $quote): array
    {
        return [
            'id' => $quote->id,
            'title' => $quote->title,
            'quote_text' => $quote->quote_text,
            'reference' => $quote->reference,
            'category' => $quote->category?->value,
            'category_label' => $quote->category?->label(),
            'status' => $quote->status?->value,
            'status_label' => $quote->status?->label(),
            'display_order' => $quote->display_order,
            'published_at' => $quote->published_at?->format('Y-m-d\TH:i'),
            'published_at_label' => $quote->published_at?->format('d/m/Y H:i'),
            'created_by_name' => $quote->creator?->name,
            'updated_by_name' => $quote->updater?->name,
            'created_at' => $quote->created_at?->format('d/m/Y H:i'),
            'updated_at' => $quote->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
