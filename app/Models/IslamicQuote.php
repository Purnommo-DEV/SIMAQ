<?php

namespace App\Models;

use App\Enums\IslamicQuoteCategory;
use App\Enums\IslamicQuoteStatus;
use Database\Factories\IslamicQuoteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class IslamicQuote extends Model
{
    /** @use HasFactory<IslamicQuoteFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'quote_text',
        'reference',
        'category',
        'status',
        'display_order',
        'published_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'category' => IslamicQuoteCategory::class,
            'status' => IslamicQuoteStatus::class,
            'display_order' => 'integer',
            'published_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        $publishedAt = $query->qualifyColumn('published_at');
        $status = $query->qualifyColumn('status');

        return $query
            ->where($status, IslamicQuoteStatus::Active->value)
            ->where(function (Builder $query) use ($publishedAt) {
                $query
                    ->whereNull($publishedAt)
                    ->orWhere($publishedAt, '<=', now());
            });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByRaw('COALESCE('.$query->qualifyColumn('display_order').', 2147483647)')
            ->orderBy($query->qualifyColumn('published_at'))
            ->orderBy($query->qualifyColumn('id'));
    }
}
