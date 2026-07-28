<?php

namespace Database\Factories;

use App\Enums\IslamicQuoteCategory;
use App\Enums\IslamicQuoteStatus;
use App\Models\IslamicQuote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IslamicQuote>
 */
class IslamicQuoteFactory extends Factory
{
    protected $model = IslamicQuote::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->optional()->sentence(3),
            'quote_text' => fake()->sentence(12),
            'reference' => 'HAQU',
            'category' => IslamicQuoteCategory::Hikmah->value,
            'status' => IslamicQuoteStatus::Active->value,
            'display_order' => fake()->numberBetween(1, 100),
            'published_at' => null,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => IslamicQuoteStatus::Inactive->value,
        ]);
    }
}
