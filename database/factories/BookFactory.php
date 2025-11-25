<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(3),
            'author' => $this->faker->name(),
            'genre' => $this->faker->randomElement(['Fiction', 'Non-Fiction', 'Science Fiction', 'Mystery', 'Romance', 'Thriller']),
            'isbn' => $this->faker->unique()->isbn13(),
            'published_at' => $this->faker->date(),
            'copies_total' => $this->faker->numberBetween(1, 10),
            'copies_available' => function (array $attributes) {
                return $attributes['copies_total'];
            },
            
        ];
    }


    public function withNoCopiesAvailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'copies_available' => 0,
        ]);
    }

    public function withCopies(int $total, int $available): static
    {
        return $this->state(fn (array $attributes) => [
            'copies_total' => $total,
            'copies_available' => $available,
        ]);
    }

    
}
