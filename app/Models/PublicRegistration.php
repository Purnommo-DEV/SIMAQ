<?php

namespace App\Models;

use App\Enums\MemberGender;
use App\Enums\PublicRegistrationStatus;
use Database\Factories\PublicRegistrationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicRegistration extends Model
{
    /** @use HasFactory<PublicRegistrationFactory> */
    use HasFactory;

    protected $fillable = [
        'full_name',
        'username',
        'gender',
        'phone',
        'address',
        'birth_date',
        'group_id',
        'group_ids',
        'notes',
        'status',
        'reviewed_by',
        'reviewed_at',
        'user_id',
        'decision_notes',
    ];

    protected function casts(): array
    {
        return [
            'gender' => MemberGender::class,
            'birth_date' => 'date',
            'group_ids' => 'array',
            'status' => PublicRegistrationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PublicRegistrationStatus::Pending->value);
    }
}
