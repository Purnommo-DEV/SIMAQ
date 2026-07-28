<?php

namespace App\Services;

use App\Enums\FaqStatus;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FaqService
{
    private const DEFAULT_CATEGORIES = [
        'Pendaftaran',
        'Pembelajaran',
        'Jadwal',
        'Kehadiran',
        'Halaqoh',
        'Tahfidz',
        'Lainnya',
    ];

    /**
     * @return Collection<int, string>
     */
    public function categories(): Collection
    {
        return collect(self::DEFAULT_CATEGORIES)
            ->merge(Faq::query()->questionsOnly()->distinct()->orderBy('category')->pluck('category'))
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * @return Collection<string, Collection<int, Faq>>
     */
    public function activeGroups(): Collection
    {
        return Faq::query()
            ->active()
            ->ordered()
            ->get(['id', 'question', 'answer', 'category', 'sort_order'])
            ->groupBy('category');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,Faq>}
     */
    public function datatable(array $payload): array
    {
        $query = Faq::query()
            ->questionsOnly()
            ->with(['creator:id,name', 'updater:id,name'])
            ->select(['id', 'question', 'answer', 'category', 'sort_order', 'status', 'created_by', 'updated_by', 'created_at', 'updated_at']);

        $recordsTotal = (clone $query)->count();

        $this->applyFilter($query, $payload);
        $recordsFiltered = (clone $query)->count();
        $this->applyOrder($query, $payload);

        $length = max(1, min((int) ($payload['length'] ?? 10), 100));
        $start = max(0, (int) ($payload['start'] ?? 0));

        return [
            'draw' => (int) ($payload['draw'] ?? 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $query->skip($start)->take($length)->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, User $user): Faq
    {
        $this->ensureQuestionCategory($data);
        $data['sort_order'] = $this->normalizedSortOrder($data);
        $data['created_by'] = $user->id;
        $data['updated_by'] = $user->id;

        $faq = Faq::query()->create($data);

        Log::info('Tambah FAQ.', [
            'faq_id' => $faq->id,
            'user_id' => $user->id,
        ]);

        return $faq->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Faq $faq, array $data, User $user): Faq
    {
        $this->ensureQuestionCategory($data);
        $data['sort_order'] = $this->normalizedSortOrder($data);
        $data['updated_by'] = $user->id;

        $faq->update($data);

        Log::info('Ubah FAQ.', [
            'faq_id' => $faq->id,
            'user_id' => $user->id,
        ]);

        return $faq->refresh();
    }

    public function destroy(Faq $faq, User $user): void
    {
        $faq->update(['updated_by' => $user->id]);
        $faq->delete();

        Log::info('Hapus FAQ.', [
            'faq_id' => $faq->id,
            'user_id' => $user->id,
        ]);
    }

    public function toggleStatus(Faq $faq, User $user): Faq
    {
        $nextStatus = ($faq->status ?? FaqStatus::Inactive)->toggled();

        $faq->update([
            'status' => $nextStatus->value,
            'updated_by' => $user->id,
        ]);

        Log::info('Ubah status FAQ.', [
            'faq_id' => $faq->id,
            'status' => $nextStatus->value,
            'user_id' => $user->id,
        ]);

        return $faq->refresh();
    }

    public function move(Faq $faq, string $direction, User $user): Faq
    {
        $neighbor = Faq::query()
            ->questionsOnly()
            ->where('category', $faq->category)
            ->where('id', '!=', $faq->id)
            ->when(
                $direction === 'up',
                fn (Builder $query) => $query->where('sort_order', '<', $faq->sort_order)->orderByDesc('sort_order'),
                fn (Builder $query) => $query->where('sort_order', '>', $faq->sort_order)->orderBy('sort_order'),
            )
            ->orderBy('id')
            ->first();

        if (! $neighbor) {
            return $faq;
        }

        $currentOrder = $faq->sort_order;

        $faq->update([
            'sort_order' => $neighbor->sort_order,
            'updated_by' => $user->id,
        ]);

        $neighbor->update([
            'sort_order' => $currentOrder,
            'updated_by' => $user->id,
        ]);

        Log::info('Ubah urutan FAQ.', [
            'faq_id' => $faq->id,
            'direction' => $direction,
            'user_id' => $user->id,
        ]);

        return $faq->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && $search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('question', 'like', "%{$search}%")
                    ->orWhere('answer', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $category = $payload['category'] ?? null;

        if (is_string($category) && $category !== '') {
            $query->where('category', $category);
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(FaqStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'question',
            2 => 'category',
            3 => 'sort_order',
            4 => 'status',
            6 => 'updated_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 2);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'category';

        $query->orderBy($column, $direction)->orderBy('sort_order')->orderBy('question');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function normalizedSortOrder(array $data): int
    {
        if (isset($data['sort_order']) && $data['sort_order'] !== '') {
            return (int) $data['sort_order'];
        }

        return $this->nextSortOrder((string) $data['category']);
    }

    private function nextSortOrder(string $category): int
    {
        $lastOrder = (int) Faq::query()
            ->where('category', $category)
            ->max('sort_order');

        return $lastOrder + 10;
    }

    /**
     * FAQ is intentionally restricted to question-and-answer content.
     * Legacy quote rows are migrated to the dedicated Islamic Quote master.
     *
     * @param  array<string, mixed>  $data
     */
    private function ensureQuestionCategory(array $data): void
    {
        $category = trim((string) ($data['category'] ?? ''));

        if (strcasecmp($category, Faq::LEGACY_QUOTE_CATEGORY) !== 0) {
            return;
        }

        throw ValidationException::withMessages([
            'category' => 'Kategori kutipan harus dikelola melalui Master Kutipan Islami.',
        ]);
    }
}
