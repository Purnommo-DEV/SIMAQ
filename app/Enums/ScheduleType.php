<?php

namespace App\Enums;

enum ScheduleType: string
{
    case Recurring = 'recurring';
    case Occurrence = 'occurrence';

    public function label(): string
    {
        return match ($this) {
            self::Recurring => 'Jadwal Mingguan',
            self::Occurrence => 'Pertemuan',
        };
    }
}
