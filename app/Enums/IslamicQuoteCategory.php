<?php

namespace App\Enums;

enum IslamicQuoteCategory: string
{
    case Quran = 'quran';
    case Hadith = 'hadith';
    case Atsar = 'atsar';
    case Ulama = 'ulama';
    case Hikmah = 'hikmah';

    public function label(): string
    {
        return match ($this) {
            self::Quran => "Al-Qur'an",
            self::Hadith => 'Hadith',
            self::Atsar => 'Atsar',
            self::Ulama => 'Ulama',
            self::Hikmah => 'Hikmah',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Quran => 'book-open',
            self::Hadith => 'scroll-text',
            self::Atsar => 'history',
            self::Ulama => 'graduation-cap',
            self::Hikmah => 'sparkles',
        };
    }
}
