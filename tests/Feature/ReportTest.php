<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_report(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(
            route('reports.index')
        );

        $response->assertStatus(200);
        $response->assertSee('マイ読書レポート');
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

    public function test_report_displays_books_read_count(): void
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

    public function test_report_displays_average_rating(): void
    {
        $user = User::factory()->create();

        $ratings = [5, 3, 4];

        foreach ($ratings as $rating) {
            $book = \App\Models\Book::factory()->create([
                'user_id' => $user->id,
            ]);

            \App\Models\Review::factory()->create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'rating' => $rating,
            ]);
        }

        $response = $this->actingAs($user)->get(
            route('reports.index')
        );

        $response->assertStatus(200);
        $response->assertSee('4');
    }

    public function test_report_displays_rating_distribution(): void
    {
        $user = User::factory()->create();

        $ratings = [5, 5, 4, 3, 3];

        foreach ($ratings as $rating) {
            $book = \App\Models\Book::factory()->create([
                'user_id' => $user->id,
            ]);

            \App\Models\Review::factory()->create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'rating' => $rating,
            ]);
        }

        $response = $this->actingAs($user)->get(
            route('reports.index')
        );

        $response->assertStatus(200);

        $response->assertViewHas('stats', function ($stats) {
            return $stats['rating_distribution'][4] === 2
                && $stats['rating_distribution'][3] === 1
                && $stats['rating_distribution'][2] === 2;
        });
    }

    public function test_report_displays_top_rated_books(): void
    {
        $user = User::factory()->create();

        $highRatedBook = \App\Models\Book::factory()->create([
            'user_id' => $user->id,
            'title' => '高評価テスト書籍',
        ]);

        $lowRatedBook = \App\Models\Book::factory()->create([
            'user_id' => $user->id,
            'title' => '低評価テスト書籍',
        ]);

        \App\Models\Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $highRatedBook->id,
            'rating' => 5,
        ]);

        \App\Models\Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $lowRatedBook->id,
            'rating' => 2,
        ]);

        $response = $this->actingAs($user)->get(
            route('reports.index')
        );

        $response->assertStatus(200);
        $response->assertSee('高評価テスト書籍');
        $response->assertDontSee('低評価テスト書籍');
    }

    public function test_report_displays_genre_ratings(): void
    {
        $user = User::factory()->create();

        $genre = \App\Models\Genre::create([
            'name' => 'テストジャンル',
        ]);

        $ratings = [5, 3];

        foreach ($ratings as $rating) {
            $book = \App\Models\Book::factory()->create([
                'user_id' => $user->id,
            ]);

            $book->genres()->attach($genre->id);

            \App\Models\Review::factory()->create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'rating' => $rating,
            ]);
        }

        $response = $this->actingAs($user)->get(
            route('reports.index')
        );

        $response->assertStatus(200);

        $response->assertViewHas('stats', function ($stats) {
            return $stats['genre_ratings']->contains(function ($item) {
                return $item['name'] === 'テストジャンル'
                    && $item['average_rating'] == 4
                    && $item['count'] === 2;
            });
        });
    }

    public function test_report_displays_only_authenticated_users_reviews(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $book = \App\Models\Book::factory()->create([
            'user_id' => $user->id,
        ]);

        \App\Models\Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 5,
        ]);

        $otherBook = \App\Models\Book::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        \App\Models\Review::factory()->create([
            'user_id' => $otherUser->id,
            'book_id' => $otherBook->id,
            'rating' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertStatus(200);

        $response->assertViewHas('stats', function ($stats) {
            return $stats['summary']['total_reviews'] === 1
                && $stats['summary']['books_read'] === 1
                && $stats['summary']['average_rating'] === 5;
        });
    }

    public function test_guest_cannot_view_report(): void
    {
        $response = $this->get(route('reports.index'));

        $response->assertRedirect(route('login'));
    }
}