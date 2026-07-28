<?php

namespace App\Enums;

enum IslamicQuoteDisplayMode: string
{
    case Random = 'random';
    case DisplayOrder = 'display_order';

    public function label(): string
    {
        return match ($this) {
            self::Random => 'Acak setiap hari',
            self::DisplayOrder => 'Sesuai urutan tampil',
        };
    }
}
