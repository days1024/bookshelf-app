<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Book;
use App\Models\ReadingPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReadingPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_reading_plans(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($user)
            ->get(route('reading-plans.index'));

        $response->assertStatus(200);
        $response->assertViewIs('reading-plans.index');
    }

    public function test_authenticated_user_can_create_reading_plan(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(
            route('reading-plans.store'),
            [
                'book_id' => $book->id,
                'target_date' => now()->addDays(7)->format('Y-m-d'),
            ]
        );

        $response->assertRedirect(route('reading-plans.index'));

        $this->assertDatabaseHas('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_user_can_view_edit_reading_plan(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $plan = ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($user)
            ->get(route('reading-plans.edit', $plan));

        $response->assertStatus(200);
        $response->assertViewIs('reading-plans.edit');
    }

    public function test_user_can_update_reading_plan(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $plan = ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $newDate = now()->addDays(14)->format('Y-m-d');

        $response = $this->actingAs($user)->put(
            route('reading-plans.update', $plan),
            [
                'target_date' => $newDate,
            ]
        );

        $response->assertRedirect(route('reading-plans.index'));

        $this->assertDatabaseHas('reading_plans', [
            'id' => $plan->id,
            'target_date' => $newDate,
        ]);
    }

    public function test_user_can_complete_reading_plan(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $plan = ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($user)->post(
            route('reading-plans.complete', $plan)
        );

        $response->assertRedirect(route('reading-plans.index'));

        $this->assertDatabaseHas('reading_plans', [
            'id' => $plan->id,
            'status' => \App\Enums\ReadingPlanStatus::Completed->value,
        ]);
    }

    public function test_user_can_delete_reading_plan(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $plan = ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($user)->delete(
            route('reading-plans.destroy', $plan)
        );

        $response->assertRedirect(route('reading-plans.index'));

        $this->assertDatabaseMissing('reading_plans', [
            'id' => $plan->id,
        ]);
    }

    public function test_user_cannot_operate_another_users_reading_plan(): void
    {
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();
        $book = Book::factory()->create();

        $plan = ReadingPlan::factory()->create([
            'user_id' => $owner->id,
            'book_id' => $book->id,
        ]);

        $this->actingAs($anotherUser);

        $this->get(route('reading-plans.edit', $plan))
            ->assertForbidden();

        $this->post(route('reading-plans.complete', $plan))
            ->assertForbidden();

        $this->delete(route('reading-plans.destroy', $plan))
            ->assertForbidden();
    }

    public function test_user_can_filter_reading_plans_by_status(): void
    {
        $user = User::factory()->create();

        $completedBook = Book::factory()->create();
        $inProgressBook = Book::factory()->create();

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $completedBook->id,
            'status' => \App\Enums\ReadingPlanStatus::Completed,
        ]);

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $inProgressBook->id,
            'status' => \App\Enums\ReadingPlanStatus::InProgress,
        ]);

        $response = $this->actingAs($user)->get(
            route('reading-plans.index', [
                'status' => \App\Enums\ReadingPlanStatus::Completed->value,
            ])
        );

        $response->assertStatus(200);

        $response->assertViewHas('readingPlans', function ($readingPlans) {
            return $readingPlans->count() === 1
                && $readingPlans->first()->status === \App\Enums\ReadingPlanStatus::Completed;
        });
    }

    public function test_authenticated_user_can_view_reading_plan_create_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('reading-plans.create'));

        $response->assertStatus(200);
        $response->assertViewIs('reading-plans.create');
    }

    public function test_reading_plan_creation_requires_book_and_target_date(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from(
            route('reading-plans.create')
        )->post(route('reading-plans.store'), []);

        $response->assertRedirect(route('reading-plans.create'));

        $response->assertSessionHasErrors([
            'book_id',
            'target_date',
        ]);
    }

    public function test_reading_plan_creation_rejects_past_target_date(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(
            route('reading-plans.store'),
            [
                'book_id' => $book->id,
                'target_date' => now()->subDay()->format('Y-m-d'),
            ]
        );

        $response->assertSessionHasErrors([
            'target_date',
        ]);

        $this->assertDatabaseMissing('reading_plans', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }


    public function test_user_cannot_register_same_book_twice(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($user)->post(
            route('reading-plans.store'),
            [
                'book_id' => $book->id,
                'target_date' => now()->addDays(7)->format('Y-m-d'),
            ]
        );

        $response->assertSessionHasErrors(['book_id']);
        $this->assertDatabaseCount('reading_plans', 1);
    }

    public function test_reading_plan_creation_rejects_nonexistent_book(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(
            route('reading-plans.store'),
            [
                'book_id' => 999999,
                'target_date' => now()->addDays(7)->format('Y-m-d'),
            ]
        );

        $response->assertSessionHasErrors(['book_id']);
    }

    public function test_reading_plan_creation_rejects_invalid_date(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(
            route('reading-plans.store'),
            [
                'book_id' => $book->id,
                'target_date' => 'invalid-date',
            ]
        );

        $response->assertSessionHasErrors(['target_date']);
    }


    public function test_reading_plan_update_requires_target_date(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $plan = ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($user)->put(
            route('reading-plans.update', $plan),
            []
        );

        $response->assertSessionHasErrors(['target_date']);
    }

    public function test_reading_plan_update_rejects_past_target_date(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $plan = ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($user)->put(
            route('reading-plans.update', $plan),
            [
                'target_date' => now()->subDay()->format('Y-m-d'),
            ]
        );

        $response->assertSessionHasErrors(['target_date']);
    }

    public function test_user_cannot_update_another_users_reading_plan(): void
    {
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();
        $book = Book::factory()->create();

        $plan = ReadingPlan::factory()->create([
            'user_id' => $owner->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($anotherUser)->put(
            route('reading-plans.update', $plan),
            [
                'target_date' => now()->addDays(14)->format('Y-m-d'),
            ]
        );

        $response->assertForbidden();
    }

}