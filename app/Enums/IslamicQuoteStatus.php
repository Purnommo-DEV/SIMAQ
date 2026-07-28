<?php

namespace App\Enums;

enum IslamicQuoteStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'neutral',
        };
    }

    public function toggled(): self
    {
        return match ($this) {
            self::Active => self::Inactive,
            self::Inactive => self::Active,
        };
    }
}
