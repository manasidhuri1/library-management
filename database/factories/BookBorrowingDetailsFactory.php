<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
use App\Models\Book;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BookBorrowingDetails>
 */
class BookBorrowingDetailsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $borrowedAt = $this->faker->dateTimeBetween('-30 days', 'now');
        
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'borrowed_at' => $borrowedAt,
            'due_at' => (clone $borrowedAt)->modify('+14 days'),
            'returned_at' => null,
            'status' => 'borrowed',
        ];
        
    }


    public function returned(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'returned',
                'returned_at' => $this->faker->dateTimeBetween($attributes['borrowed_at'], 'now'),
            ];
        });
    }

    public function overdue(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'borrowed_at' => now()->subDays(20),
                'due_at' => now()->subDays(6),
                'status' => 'borrowed',
            ];
        });
    }
}
