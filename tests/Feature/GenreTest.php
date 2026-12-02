<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_genre_list(): void
    {
        $user = User::factory()->create();

        Genre::create([
            'name' => 'テストジャンル',
        ]);

        $response = $this->actingAs($user)->get(
            route('genres.index')
        );

        $response->assertStatus(200);
        $response->assertSee('テストジャンル');
    }

    public function test_user_can_view_genre_detail(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '詳細テストジャンル',
        ]);

        $response = $this->actingAs($user)->get(
            route('genres.show', $genre->id)
        );

        $response->assertStatus(200);
        $response->assertSee('詳細テストジャンル');
    }

    public function test_authenticated_user_can_create_genre(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(
            route('genres.store'),
            [
                'name' => '新規登録テストジャンル',
            ]
        );

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('genres', [
            'name' => '新規登録テストジャンル',
        ]);
    }

    public function test_authenticated_user_can_update_genre(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '変更前ジャンル',
        ]);

        $response = $this->actingAs($user)->put(
            route('genres.update', $genre->id),
            [
                'name' => '変更後ジャンル',
            ]
        );

        $response->assertRedirect(route('genres.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => '変更後ジャンル',
        ]);
    }

    public function test_authenticated_user_can_delete_genre(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '削除テストジャンル',
        ]);

        $response = $this->actingAs($user)->delete(
            route('genres.destroy', $genre->id)
        );

        $response->assertRedirect(route('genres.index'));

        $this->assertDatabaseMissing('genres', [
            'id' => $genre->id,
        ]);
    }

    public function test_guest_cannot_view_genre_list(): void
    {
        $response = $this->get(route('genres.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_genre_name_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(
            route('genres.store'),
            [
                'name' => '',
            ]
        );

        $response->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('genres', [
            'name' => '',
        ]);
    }

    public function test_genre_name_must_be_unique(): void
    {
        $user = User::factory()->create();

        Genre::create([
            'name' => '小説',
        ]);

        $response = $this->actingAs($user)->post(
            route('genres.store'),
            [
                'name' => '小説',
            ]
        );

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('genres', 1);
    }

    public function test_genre_name_is_required_when_updating(): void
    {
        $user = User::factory()->create();

        $genre = Genre::create([
            'name' => '更新前ジャンル',
        ]);

        $response = $this->actingAs($user)->put(
            route('genres.update', $genre->id),
            [
                'name' => '',
            ]
        );

        $response->assertSessionHasErrors('name');

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => '更新前ジャンル',
        ]);
    }

    public function test_genre_name_must_be_unique_when_updating(): void
    {
        $user = User::factory()->create();

        Genre::create([
            'name' => '小説',
        ]);

        $genre = Genre::create([
            'name' => 'ビジネス',
        ]);

        $response = $this->actingAs($user)->put(
            route('genres.update', $genre->id),
            [
                'name' => '小説',
            ]
        );

        $response->assertSessionHasErrors('name');

        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => 'ビジネス',
        ]);
    }

    public function test_genre_detail_displays_related_books(): void
{
    $user = User::factory()->create();

    $genre = Genre::create([
        'name' => '小説',
    ]);

    $book = \App\Models\Book::factory()->create([
        'user_id' => $user->id,
    ]);

    $genre->books()->attach($book->id);

    $response = $this->actingAs($user)->get(
        route('genres.show', $genre->id)
    );

    $response->assertStatus(200);
    $response->assertSee($book->title);
}
}