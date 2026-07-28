<?php

namespace App\Services;

use App\Enums\IslamicQuoteCategory;
use App\Enums\IslamicQuoteDisplayMode;
use App\Enums\IslamicQuoteStatus;
use App\Models\IslamicQuote;
use App\Models\IslamicQuoteSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class IslamicQuoteService
{
    private const SETTING_ID = 1;

    private const CACHE_VERSION_KEY = 'islamic_quotes.cache_version';

    /**
     * @return Collection<int, string>
     */
    public function categories(): Collection
    {
        return collect(IslamicQuoteCategory::cases())
            ->map(fn (IslamicQuoteCategory $category) => $category->label())
            ->values();
    }

    public function displayMode(): IslamicQuoteDisplayMode
    {
        return IslamicQuoteSetting::query()->find(self::SETTING_ID)?->display_mode
            ?? IslamicQuoteDisplayMode::Random;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{draw:int,recordsTotal:int,recordsFiltered:int,data:Collection<int,IslamicQuote>}
     */
    public function datatable(array $payload): array
    {
        $query = IslamicQuote::query()
            ->with(['creator:id,name', 'updater:id,name'])
            ->select([
                'islamic_quotes.id',
                'islamic_quotes.title',
                'islamic_quotes.quote_text',
                'islamic_quotes.reference',
                'islamic_quotes.category',
                'islamic_quotes.status',
                'islamic_quotes.display_order',
                'islamic_quotes.published_at',
                'islamic_quotes.created_by',
                'islamic_quotes.updated_by',
                'islamic_quotes.created_at',
                'islamic_quotes.updated_at',
            ]);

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
    public function store(array $data, User $user): IslamicQuote
    {
        $data = $this->normalizeData($data);
        $data['display_order'] = $this->normalizedDisplayOrder($data);
        $data['created_by'] = $user->id;
        $data['updated_by'] = $user->id;

        $quote = DB::transaction(fn () => IslamicQuote::query()->create($data));
        $this->invalidateCache();

        Log::info('Tambah kutipan islami.', [
            'quote_id' => $quote->id,
            'user_id' => $user->id,
        ]);

        return $quote->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(IslamicQuote $quote, array $data, User $user): IslamicQuote
    {
        $data = $this->normalizeData($data);
        $data['display_order'] = $this->normalizedDisplayOrder($data, $quote);
        $data['updated_by'] = $user->id;

        DB::transaction(fn () => $quote->update($data));
        $this->invalidateCache();

        Log::info('Ubah kutipan islami.', [
            'quote_id' => $quote->id,
            'user_id' => $user->id,
        ]);

        return $quote->refresh();
    }

    public function destroy(IslamicQuote $quote, User $user): void
    {
        DB::transaction(function () use ($quote, $user): void {
            $quote->update(['updated_by' => $user->id]);
            $quote->delete();
        });
        $this->invalidateCache();

        Log::info('Hapus kutipan islami.', [
            'quote_id' => $quote->id,
            'user_id' => $user->id,
        ]);
    }

    public function toggleStatus(IslamicQuote $quote, User $user): IslamicQuote
    {
        $nextStatus = ($quote->status ?? IslamicQuoteStatus::Inactive)->toggled();

        $quote->update([
            'status' => $nextStatus->value,
            'updated_by' => $user->id,
        ]);
        $this->invalidateCache();

        Log::info('Ubah status kutipan islami.', [
            'quote_id' => $quote->id,
            'status' => $nextStatus->value,
            'user_id' => $user->id,
        ]);

        return $quote->refresh();
    }

    public function updateDisplayMode(IslamicQuoteDisplayMode $mode, User $user): IslamicQuoteSetting
    {
        $setting = IslamicQuoteSetting::query()->updateOrCreate(
            ['id' => self::SETTING_ID],
            [
                'display_mode' => $mode->value,
                'updated_by' => $user->id,
            ],
        );
        $this->invalidateCache();

        Log::info('Ubah mode tampilan kutipan islami.', [
            'display_mode' => $mode->value,
            'user_id' => $user->id,
        ]);

        return $setting->refresh();
    }

    public function currentQuote(?Carbon $date = null): ?IslamicQuote
    {
        $date ??= now();
        $mode = $this->displayMode();
        $cacheKey = $this->cacheKey($date, $mode);

        return Cache::remember($cacheKey, now()->endOfDay(), function () use ($mode): ?IslamicQuote {
            $query = IslamicQuote::query()->active();

            if ($mode === IslamicQuoteDisplayMode::Random) {
                return $query->inRandomOrder()->first();
            }

            return $query->ordered()->first();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyFilter(Builder $query, array $payload): void
    {
        $search = $payload['search']['value'] ?? null;

        if (is_string($search) && trim($search) !== '') {
            $search = trim($search);
            $query->where(function (Builder $query) use ($search): void {
                $query
                    ->where('islamic_quotes.title', 'like', "%{$search}%")
                    ->orWhere('islamic_quotes.quote_text', 'like', "%{$search}%")
                    ->orWhere('islamic_quotes.reference', 'like', "%{$search}%")
                    ->orWhere('islamic_quotes.category', 'like', "%{$search}%");
            });
        }

        $category = $payload['category'] ?? null;

        if (is_string($category) && in_array($category, array_column(IslamicQuoteCategory::cases(), 'value'), true)) {
            $query->where('islamic_quotes.category', $category);
        }

        $status = $payload['status'] ?? null;

        if (is_string($status) && in_array($status, array_column(IslamicQuoteStatus::cases(), 'value'), true)) {
            $query->where('islamic_quotes.status', $status);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyOrder(Builder $query, array $payload): void
    {
        $columns = [
            1 => 'islamic_quotes.title',
            2 => 'islamic_quotes.quote_text',
            3 => 'islamic_quotes.reference',
            4 => 'islamic_quotes.category',
            5 => 'islamic_quotes.display_order',
            6 => 'islamic_quotes.status',
            7 => 'islamic_quotes.published_at',
            9 => 'islamic_quotes.updated_at',
        ];

        $columnIndex = (int) ($payload['order'][0]['column'] ?? 4);
        $direction = ($payload['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $column = $columns[$columnIndex] ?? 'islamic_quotes.category';

        $query->orderBy($column, $direction)->orderBy('islamic_quotes.id');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeData(array $data): array
    {
        foreach (['title', 'quote_text', 'reference'] as $field) {
            if (array_key_exists($field, $data) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]);
            }
        }

        if (($data['title'] ?? null) === '') {
            $data['title'] = null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function normalizedDisplayOrder(array $data, ?IslamicQuote $currentQuote = null): ?int
    {
        if (array_key_exists('display_order', $data) && $data['display_order'] !== null && $data['display_order'] !== '') {
            return (int) $data['display_order'];
        }

        $query = IslamicQuote::query();

        if ($currentQuote) {
            $query->whereKeyNot($currentQuote->id);
        }

        $lastOrder = (int) $query->max('display_order');

        return $lastOrder + 10;
    }

    private function cacheKey(Carbon $date, IslamicQuoteDisplayMode $mode): string
    {
        $version = (string) Cache::get(self::CACHE_VERSION_KEY, '1');

        return 'islamic_quotes.current.'.$version.'.'.$date->toDateString().'.'.$mode->value;
    }

    private function invalidateCache(): void
    {
        Cache::put(self::CACHE_VERSION_KEY, (string) microtime(true), now()->addYear());
    }
}
