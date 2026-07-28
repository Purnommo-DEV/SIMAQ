<?php

namespace App\Models;

use App\Enums\FaqStatus;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faq extends Model
{
    public const LEGACY_QUOTE_CATEGORY = 'Kutipan Harian';

    /** @use HasFactory<FaqFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'question',
        'answer',
        'category',
        'sort_order',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'status' => FaqStatus::class,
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

    public function scopeQuestionsOnly(Builder $query): Builder
    {
        return $query->where(
            $query->qualifyColumn('category'),
            '!=',
            self::LEGACY_QUOTE_CATEGORY,
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->questionsOnly()
            ->where($query->qualifyColumn('status'), FaqStatus::Active->value);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('category')->orderBy('sort_order')->orderBy('question');
    }
}
