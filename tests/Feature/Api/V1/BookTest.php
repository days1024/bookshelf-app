<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_get_books(): void
    {
        Book::factory()->create();

        $response = $this->getJson('/api/v1/books');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_guest_can_get_book_detail(): void
    {
        $book = Book::factory()->create();

        $response = $this->getJson("/api/v1/books/{$book->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $book->id);
    }

    public function test_guest_get_book_detail_returns_404_when_book_not_found(): void
    {
        $response = $this->getJson('/api/v1/books/99999');

        $response->assertNotFound();
    }

    public function test_guest_can_search_books_by_keyword(): void
    {
        Book::factory()->create([
            'title' => 'Laravel入門',
            'author' => 'テスト著者',
        ]);

        Book::factory()->create([
            'title' => 'PHP入門',
            'author' => '別の著者',
        ]);

        $response = $this->getJson('/api/v1/books?keyword=Laravel');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment([
                'title' => 'Laravel入門',
            ]);
    }

    public function test_guest_can_get_books_with_pagination(): void
    {
        Book::factory()->count(12)->create();

        $response = $this->getJson('/api/v1/books?per_page=5&page=2');

        $response->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonCount(5, 'data');
    }

    public function test_guest_can_search_books_by_genre(): void
    {
        $genre = \App\Models\Genre::create([
            'name' => 'APIテストジャンル',
        ]);

        $matchingBook = Book::factory()->create();
        $otherBook = Book::factory()->create();

        $matchingBook->genres()->attach($genre->id);

        $response = $this->getJson(
            "/api/v1/books?genre_id={$genre->id}"
        );

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment([
                'id' => $matchingBook->id,
            ]);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test-token')->plainTextToken;
    }

    public function test_guest_cannot_create_book(): void
    {
        $response = $this->postJson('/api/v1/books', [
            'title' => 'テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '9784123456789',
        ]);

        $response->assertUnauthorized();
    }

    public function test_guest_cannot_update_book(): void
    {
        $book = Book::factory()->create();

        $response = $this->putJson(
            "/api/v1/books/{$book->id}",
            []
        );

        $response->assertUnauthorized();
    }


    public function test_guest_cannot_delete_book(): void
    {
        $book = Book::factory()->create();

        $response = $this->deleteJson(
            "/api/v1/books/{$book->id}"
        );

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_book(): void
    {
        $user = User::factory()->create();

        $token = $this->tokenFor($user);

        $response = $this->withToken($token)->postJson(
            '/api/v1/books',
            [
                'title' => 'API認証テスト書籍',
                'author' => 'テスト著者',
                'isbn' => '9784123456789',
            ]
        );

        $response->assertCreated();

        $this->assertDatabaseHas('books', [
            'title' => 'API認証テスト書籍',
            'user_id' => $user->id,
        ]);
    }

    public function test_owner_can_update_book(): void
    {
        $user = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $user->id,
        ]);

        $token = $this->tokenFor($user);

        $response = $this->withToken($token)->putJson(
            "/api/v1/books/{$book->id}",
            [
                'title' => '更新後の書籍',
                'author' => $book->author,
                'isbn' => $book->isbn,
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後の書籍',
            'user_id' => $user->id,
        ]);
    }

    public function test_user_cannot_update_another_users_book(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $owner->id,
        ]);

        $token = $this->tokenFor($otherUser);

        $response = $this->withToken($token)->putJson(
            "/api/v1/books/{$book->id}",
            [
                'title' => '不正な更新',
                'author' => $book->author,
                'isbn' => $book->isbn,
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => $book->title,
        ]);
    }

    public function test_user_cannot_delete_another_users_book(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $owner->id,
        ]);

        $token = $this->tokenFor($otherUser);

        $response = $this->withToken($token)->deleteJson(
            "/api/v1/books/{$book->id}"
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
        ]);
    }

    public function test_owner_can_delete_book(): void
    {
        $user = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $user->id,
        ]);

        $token = $this->tokenFor($user);

        $response = $this->withToken($token)->deleteJson(
            "/api/v1/books/{$book->id}"
        );

        $response->assertOk();

        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);
    }
}
