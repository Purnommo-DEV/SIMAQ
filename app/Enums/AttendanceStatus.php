<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Permission = 'permission';
    case Sick = 'sick';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Permission => 'Izin',
            self::Sick => 'Sakit',
            self::Absent => 'Alpha',
        };
    }
}
