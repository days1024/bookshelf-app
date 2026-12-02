<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_books_index_displays_books(): void
    {
        Book::factory()->create([
            'title' => 'テスト用書籍',
        ]);

        $response = $this->get(route('books.index'));

        $response->assertStatus(200);
        $response->assertSee('テスト用書籍');
    }

    public function test_books_show_displays_book(): void
    {
        $book = Book::factory()->create([
            'title' => '詳細テスト用書籍',
        ]);

        $response = $this->get(route('books.show', $book->id));

        $response->assertStatus(200);
        $response->assertSee('詳細テスト用書籍');
    }

    public function test_authenticated_user_can_create_book(): void
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => 'テストジャンル']);

        $response = $this->actingAs($user)->post(route('books.store'), [
            'title' => '新規登録テスト書籍',
            'author' => 'テスト著者',
            'isbn' => '9784123456789',
            'description' => 'テスト用の説明',
            'published_date' => '2026-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('books', [
            'title' => '新規登録テスト書籍',
            'user_id' => $user->id,
        ]);
    }

    public function test_authenticated_user_can_update_book(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create([
            'user_id' => $user->id,
        ]);

        $genre = Genre::create(['name' => '編集テストジャンル']);

        $response = $this->actingAs($user)->put(
            route('books.update', $book->id),
            [
                'title' => '編集後の書籍タイトル',
                'author' => $book->author,
                'isbn' => $book->isbn,
                'description' => $book->description,
                'published_date' => $book->published_date,
                'genres' => [$genre->id],
            ]
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '編集後の書籍タイトル',
        ]);
    }

    public function test_authenticated_user_can_delete_book(): void
    {
        $user = User::factory()->create();

        $book = Book::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(
            route('books.destroy', $book->id)
        );

        $response->assertRedirect(route('books.index'));

        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
        ]);
    }

    public function test_guest_cannot_create_book(): void
    {
        $response = $this->post(route('books.store'), [
            'title' => '未ログイン登録テスト',
            'author' => 'テスト著者',
            'isbn' => '9784123456796',
        ]);

        $response->assertRedirect(route('login'));

        $this->assertDatabaseMissing('books', [
            'title' => '未ログイン登録テスト',
        ]);
    }

    public function test_book_creation_requires_title_author_isbn_and_genres(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(
            route('books.store'),
            []
        );

        $response->assertSessionHasErrors([
            'title',
            'author',
            'isbn',
            'genres',
        ]);
    }

    public function test_book_creation_rejects_invalid_isbn_length(): void
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => 'ISBNテスト']);

        $data = $this->validBookData($genre);
        $data['isbn'] = '123456789012';

        $response = $this->actingAs($user)->post(
            route('books.store'),
            $data
        );

        $response->assertSessionHasErrors(['isbn']);
    }

    public function test_book_creation_rejects_duplicate_isbn(): void
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => '重複テスト']);

        Book::factory()->create([
            'isbn' => '9784123456789',
        ]);

        $data = $this->validBookData($genre);

        $response = $this->actingAs($user)->post(
            route('books.store'),
            $data
        );

        $response->assertSessionHasErrors(['isbn']);
    }

    public function test_book_creation_requires_at_least_one_genre(): void
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => 'ジャンルテスト']);

        $data = $this->validBookData($genre);
        $data['genres'] = [];

        $response = $this->actingAs($user)->post(
            route('books.store'),
            $data
        );

        $response->assertSessionHasErrors(['genres']);
    }

    public function test_book_creation_rejects_invalid_genre_id(): void
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => 'ジャンルIDテスト']);

        $data = $this->validBookData($genre);
        $data['genres'] = [99999];

        $response = $this->actingAs($user)->post(
            route('books.store'),
            $data
        );

        $response->assertSessionHasErrors(['genres.0']);
    }

    public function test_book_creation_rejects_invalid_published_date(): void
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => '出版日テスト']);

        $data = $this->validBookData($genre);
        $data['published_date'] = 'invalid-date';

        $response = $this->actingAs($user)->post(
            route('books.store'),
            $data
        );

        $response->assertSessionHasErrors(['published_date']);
    }

    public function test_book_creation_rejects_invalid_image_url(): void
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => '画像URLテスト']);

        $data = $this->validBookData($genre);
        $data['image_url'] = 'invalid-url';

        $response = $this->actingAs($user)->post(
            route('books.store'),
            $data
        );

        $response->assertSessionHasErrors(['image_url']);
    }

    public function test_book_update_rejects_duplicate_isbn(): void
    {
        $user = User::factory()->create();
        $genre = Genre::create(['name' => '編集ISBNテスト']);

        $book = Book::factory()->create([
            'user_id' => $user->id,
            'isbn' => '9784123456789',
        ]);

        Book::factory()->create([
            'isbn' => '9784123456796',
        ]);

        $data = [
            'title' => '編集テスト書籍',
            'author' => $book->author,
            'isbn' => '9784123456796',
            'genres' => [$genre->id],
        ];

        $response = $this->actingAs($user)->put(
            route('books.update', $book->id),
            $data
        );

        $response->assertSessionHasErrors(['isbn']);
    }

    private function validBookData(Genre $genre): array
    {
        return [
            'title' => 'バリデーションテスト書籍',
            'author' => 'テスト著者',
            'isbn' => '9784123456789',
            'description' => 'テスト用説明',
            'published_date' => '2026-01-01',
            'image_url' => 'https://example.com/image.jpg',
            'genres' => [$genre->id],
        ];
    }


    public function test_books_can_be_searched_by_title_keyword(): void
    {
        Book::factory()->create([
            'title' => 'Laravel入門',
        ]);

        Book::factory()->create([
            'title' => 'PHP入門',
        ]);

        $response = $this->get(route('books.index', [
            'keyword' => 'Laravel',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Laravel入門');
        $response->assertDontSee('PHP入門');
    }

    public function test_books_can_be_searched_by_author_keyword(): void
    {
        Book::factory()->create([
            'title' => '書籍A',
            'author' => '山田太郎',
        ]);

        Book::factory()->create([
            'title' => '書籍B',
            'author' => '佐藤花子',
        ]);

        $response = $this->get(route('books.index', [
            'keyword' => '山田',
        ]));

        $response->assertStatus(200);
        $response->assertSee('書籍A');
        $response->assertDontSee('書籍B');
    }

    public function test_books_search_returns_no_matching_books(): void
    {
        Book::factory()->create([
            'title' => 'Laravel入門',
        ]);

        $response = $this->get(route('books.index', [
            'keyword' => '存在しないキーワード',
        ]));

        $response->assertStatus(200);
        $response->assertDontSee('Laravel入門');
    }

    public function test_books_can_be_searched_by_genre(): void
    {
        $genreA = Genre::create([
            'name' => '小説',
        ]);

        $genreB = Genre::create([
            'name' => 'ビジネス',
        ]);

        $bookA = Book::factory()->create([
            'title' => '小説のテスト書籍',
        ]);

        $bookB = Book::factory()->create([
            'title' => 'ビジネスのテスト書籍',
        ]);

        $bookA->genres()->attach($genreA->id);
        $bookB->genres()->attach($genreB->id);

        $response = $this->get(route('books.index', [
            'genre' => $genreA->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('小説のテスト書籍');
        $response->assertDontSee('ビジネスのテスト書籍');
    }

    public function test_books_search_returns_no_books_for_unmatched_genre(): void
    {
        $genre = Genre::create([
            'name' => '旅行',
        ]);

        Book::factory()->create([
            'title' => 'ジャンルなしのテスト書籍',
        ]);

        $response = $this->get(route('books.index', [
            'genre' => $genre->id,
        ]));

        $response->assertStatus(200);
        $response->assertDontSee('ジャンルなしのテスト書籍');
    }  

    public function test_books_can_be_sorted_by_latest(): void
    {
        $oldBook = Book::factory()->create([
            'title' => '古い書籍',
            'created_at' => now()->subDays(2),
        ]);

        $newBook = Book::factory()->create([
            'title' => '新しい書籍',
            'created_at' => now(),
        ]);

        $response = $this->get(route('books.index', [
            'sort' => 'latest',
        ]));

        $response->assertStatus(200);

        $books = $response->viewData('books');

        $this->assertEquals(
            $newBook->id,
            $books->first()->id
        );
    }

    public function test_books_can_be_sorted_by_oldest(): void
    {
        $oldBook = Book::factory()->create([
            'title' => '古い書籍',
            'created_at' => now()->subDays(2),
        ]);

        $newBook = Book::factory()->create([
            'title' => '新しい書籍',
            'created_at' => now(),
        ]);

        $response = $this->get(route('books.index', [
            'sort' => 'oldest',
        ]));

        $response->assertStatus(200);

        $books = $response->viewData('books');

        $this->assertEquals(
            $oldBook->id,
            $books->first()->id
        );
    }

    public function test_books_can_be_sorted_by_title(): void
    {
        Book::factory()->create([
            'title' => 'Zebra',
        ]);

        Book::factory()->create([
            'title' => 'Apple',
        ]);

        $response = $this->get(route('books.index', [
            'sort' => 'title',
        ]));

        $response->assertStatus(200);

        $books = $response->viewData('books');

        $this->assertSame(
            'Apple',
            $books->first()->title
        );
    }

    public function test_books_can_be_sorted_by_rating(): void
    {
        $lowBook = Book::factory()->create([
            'title' => '低評価の書籍',
        ]);

        $highBook = Book::factory()->create([
            'title' => '高評価の書籍',
        ]);

        $lowUser = \App\Models\User::factory()->create();
        $highUser = \App\Models\User::factory()->create();

        $lowBook->reviews()->create([
            'user_id' => $lowUser->id,
            'rating' => 2,
            'comment' => 'テストレビュー',
        ]);

        $highBook->reviews()->create([
            'user_id' => $highUser->id,
            'rating' => 5,
            'comment' => 'テストレビュー',
        ]);

        $response = $this->get(route('books.index', [
            'sort' => 'rating',
        ]));

        $response->assertStatus(200);

        $books = $response->viewData('books');

        $this->assertEquals(
            $highBook->id,
            $books->first()->id
        );
    }


    public function test_books_index_displays_pagination_links(): void
    {
        Book::factory()->count(11)->create();

        $response = $this->get(route('books.index'));

        $response->assertStatus(200);
        $response->assertSee('page=2');
    }


    public function test_books_pagination_preserves_search_conditions(): void
    {
        $genre = Genre::create([
            'name' => 'ページネーションテスト',
        ]);

        $books = Book::factory()->count(11)->create([
            'title' => 'Laravelテスト書籍',
        ]);

        foreach ($books as $book) {
            $book->genres()->attach($genre->id);
        }

        $response = $this->get(route('books.index', [
            'keyword' => 'Laravel',
            'genre' => $genre->id,
            'page' => 2,
        ]));

        $response->assertStatus(200);

        $response->assertViewHas('books', function ($books) {
            return $books->currentPage() === 2;
        });

        $response->assertSee('keyword=Laravel', false);
        $response->assertSee('genre=' . $genre->id, false);
    }


    public function test_books_can_be_searched_by_isbn(): void
    {
        Http::fake([
            'www.googleapis.com/*' => Http::response([
                'items' => [
                    [
                        'volumeInfo' => [
                            'title' => 'Laravel入門',
                            'authors' => ['山田太郎'],
                            'publishedDate' => '2024',
                            'description' => 'Laravelの入門書',
                            'imageLinks' => [
                                'thumbnail' => 'https://example.com/image.jpg',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson(
            route('books.searchByIsbn', '9784123456789')
        );

        $response->assertStatus(200)
            ->assertJson([
                'title' => 'Laravel入門',
                'author' => '山田太郎',
                'published_date' => '2024-01-01',
                'description' => 'Laravelの入門書',
                'image_url' => 'https://example.com/image.jpg',
            ]);
    }

    public function test_isbn_search_rejects_invalid_isbn(): void
    {
        $response = $this->getJson(
            route('books.searchByIsbn', '123456')
        );

        $response->assertStatus(422)
            ->assertJson([
                'error' => 'ISBNは13桁の数字で入力してください。',
            ]);
    }

    public function test_isbn_search_returns_404_when_book_not_found(): void
    {
        Http::fake([
            'www.googleapis.com/*' => Http::response([
                'items' => [],
            ], 200),
        ]);

        $response = $this->getJson(
            route('books.searchByIsbn', '9784123456789')
        );

        $response->assertStatus(404)
            ->assertJson([
                'error' => '該当する書籍が見つかりませんでした。',
            ]);
    }

    public function test_isbn_search_returns_502_when_api_fails(): void
    {
        Http::fake([
            'www.googleapis.com/*' => Http::response([], 500),
        ]);

        $response = $this->getJson(
            route('books.searchByIsbn', '9784123456789')
        );

        $response->assertStatus(502)
            ->assertJson([
                'error' => '書籍情報の取得に失敗しました。',
            ]);
    }

    public function test_isbn_search_returns_502_when_connection_fails(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection failed.');
        });

        $response = $this->getJson(
            route('books.searchByIsbn', '9784123456789')
        );

        $response->assertStatus(502)
            ->assertJson([
                'error' => 'Google Books APIとの通信に失敗しました。',
            ]);
    }

}
