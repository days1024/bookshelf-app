<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->sentence(),
        ];
    }

    public function test_report_displays_total_reviews(): void
    {
        $user = User::factory()->create();

        $books = \App\Models\Book::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        foreach ($books as $book) {
            \App\Models\Review::factory()->create([
                'user_id' => $user->id,
                'book_id' => $book->id,
            ]);
        }

        $response = $this->actingAs($user)->get(
            route('reports.index')
        );

        $response->assertStatus(200);
        $response->assertSee('3');
    }
}