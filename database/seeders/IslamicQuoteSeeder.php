<?php

namespace Database\Seeders;

use App\Enums\IslamicQuoteCategory;
use App\Enums\IslamicQuoteDisplayMode;
use App\Enums\IslamicQuoteStatus;
use App\Models\IslamicQuote;
use App\Models\IslamicQuoteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class IslamicQuoteSeeder extends Seeder
{
    public function run(): void
    {
        $adminUserId = User::query()->orderBy('id')->value('id');

        foreach ($this->items() as $index => $item) {
            IslamicQuote::query()->updateOrCreate(
                [
                    'quote_text' => $item['quote_text'],
                    'reference' => $item['reference'],
                ],
                [
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'status' => IslamicQuoteStatus::Active->value,
                    'display_order' => ($index + 1) * 10,
                    'created_by' => $adminUserId,
                    'updated_by' => $adminUserId,
                ],
            );
        }

        IslamicQuoteSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'display_mode' => IslamicQuoteDisplayMode::Random->value,
                'updated_by' => $adminUserId,
            ],
        );
    }

    /**
     * @return list<array{title:?string,quote_text:string,reference:string,category:string}>
     */
    private function items(): array
    {
        return [
            [
                'title' => null,
                'quote_text' => "Sebaik-baik kalian adalah orang yang belajar Al-Qur'an dan mengajarkannya.",
                'reference' => 'HR. Bukhari',
                'category' => IslamicQuoteCategory::Hadith->value,
            ],
            [
                'title' => null,
                'quote_text' => 'Bacalah Al-Qur\'an, karena ia akan datang pada hari kiamat memberi syafaat bagi pembacanya.',
                'reference' => 'HR. Muslim',
                'category' => IslamicQuoteCategory::Hadith->value,
            ],
            [
                'title' => null,
                'quote_text' => "Orang yang mahir membaca Al-Qur'an bersama para malaikat yang mulia, sedangkan yang terbata-bata mendapat dua pahala.",
                'reference' => 'HR. Bukhari dan Muslim',
                'category' => IslamicQuoteCategory::Hadith->value,
            ],
            [
                'title' => null,
                'quote_text' => 'Setiap langkah belajar yang dicatat dengan jujur menjadi bekal untuk memperbaiki bacaan.',
                'reference' => 'Hikmah pembelajaran HAQU',
                'category' => IslamicQuoteCategory::Hikmah->value,
            ],
        ];
    }
}
