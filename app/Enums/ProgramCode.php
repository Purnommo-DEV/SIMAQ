<?php

namespace App\Enums;

enum ProgramCode: string
{
    case Halaqoh = 'HALAQOH';

    public function label(): string
    {
        return match ($this) {
            self::Halaqoh => 'Halaqoh',
        };
    }
}
