<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_add_favorite(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(
            route('favorites.toggle', $book->id)
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_authenticated_user_can_remove_favorite(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $user->favoriteBooks()->attach($book->id);

        $response = $this->actingAs($user)->post(
            route('favorites.toggle', $book->id)
        );

        $response->assertRedirect();

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_guest_cannot_add_favorite(): void
    {
        $book = Book::factory()->create();

        $response = $this->post(
            route('favorites.toggle', $book->id)
        );

        $response->assertRedirect(route('login'));

        $this->assertDatabaseMissing('favorites', [
            'book_id' => $book->id,
        ]);
    }

    public function test_favorite_is_not_duplicated(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user);

        $this->post(route('favorites.toggle', $book->id));

        $this->post(route('favorites.toggle', $book->id));

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_authenticated_user_can_view_favorite_list(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $user->favoriteBooks()->attach($book->id);

        $response = $this->actingAs($user)->get(
            route('favorites.index')
        );

        $response->assertStatus(200);
        $response->assertSee($book->title);
    }

    public function test_favorite_is_only_visible_to_its_owner(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $book = Book::factory()->create();

        $user1->favoriteBooks()->attach($book->id);

        $response = $this->actingAs($user2)->get(
            route('favorites.index')
        );

        $response->assertStatus(200);
        $response->assertDontSee($book->title);
    }

    public function test_guest_cannot_view_favorite_list(): void
    {
        $response = $this->get(route('favorites.index'));

        $response->assertRedirect(route('login'));
    }
}