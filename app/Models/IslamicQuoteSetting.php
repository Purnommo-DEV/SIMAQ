<?php

namespace App\Models;

use App\Enums\IslamicQuoteDisplayMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IslamicQuoteSetting extends Model
{
    use HasFactory;

    protected $table = 'islamic_quote_settings';

    protected $fillable = [
        'id',
        'display_mode',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'display_mode' => IslamicQuoteDisplayMode::class,
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
