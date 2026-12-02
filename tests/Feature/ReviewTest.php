<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_post_review(): void
    {
        $user = User::factory()->create();

        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(
            route('reviews.store', $book->id),
            [
                'rating' => 5,
                'comment' => 'とても面白い本でした。',
            ]
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => 'とても面白い本でした。',
        ]);
    }

    public function test_guest_cannot_post_review(): void
    {
        $book = Book::factory()->create();

        $response = $this->post(
            route('reviews.store', $book->id),
            [
                'rating' => 5,
                'comment' => 'ゲスト投稿テスト',
            ]
        );

        $response->assertRedirect(route('login'));

        $this->assertDatabaseMissing('reviews', [
            'book_id' => $book->id,
            'comment' => 'ゲスト投稿テスト',
        ]);
    }

    public function test_user_cannot_update_another_users_review(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create();

        $review = Review::create([
            'user_id' => $owner->id,
            'book_id' => $book->id,
            'rating' => 4,
            'comment' => '元のレビュー',
        ]);

        $response = $this->actingAs($otherUser)->put(
            route('reviews.update', $review->id),
            [
                'rating' => 5,
                'comment' => '変更後のレビュー',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 4,
            'comment' => '元のレビュー',
        ]);
    }

    public function test_user_can_update_own_review(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $review = Review::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 3,
            'comment' => '元のレビュー',
        ]);

        $response = $this->actingAs($user)->put(
            route('reviews.update', $review->id),
            [
                'rating' => 5,
                'comment' => '更新後のレビュー',
            ]
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => '更新後のレビュー',
        ]);
    }

    public function test_user_cannot_delete_another_users_review(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create();

        $review = Review::create([
            'user_id' => $owner->id,
            'book_id' => $book->id,
            'rating' => 4,
            'comment' => '削除テスト用レビュー',
        ]);

        $response = $this->actingAs($otherUser)->delete(
            route('reviews.destroy', $review->id)
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'comment' => '削除テスト用レビュー',
        ]);
    }

    public function test_user_can_delete_own_review(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $review = Review::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 4,
            'comment' => '自分のレビュー',
        ]);

        $response = $this->actingAs($user)->delete(
            route('reviews.destroy', $review->id)
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('reviews', [
            'id' => $review->id,
        ]);
    }
}