<?php

namespace Database\Factories;

use App\Enums\FaqStatus;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    protected $model = Faq::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question' => fake()->sentence(),
            'answer' => fake()->paragraph(),
            'category' => fake()->randomElement(['Pendaftaran', 'Pembelajaran', 'Jadwal', 'Kehadiran', 'Halaqoh', 'Tahfidz', 'Lainnya']),
            'sort_order' => fake()->numberBetween(1, 100),
            'status' => FaqStatus::Active->value,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FaqStatus::Inactive->value,
        ]);
    }
}
