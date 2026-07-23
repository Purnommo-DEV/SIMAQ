<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Database\Factories\AttendanceDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceDetail extends Model
{
    /** @use HasFactory<AttendanceDetailFactory> */
    use HasFactory;

    protected $fillable = [
        'attendance_session_id',
        'participant_id',
        'status',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function memberProfile(): BelongsTo
    {
        return $this->belongsTo(MemberProfile::class, 'participant_id');
    }
}
