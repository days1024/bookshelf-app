<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ReadingPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class ReadingPlanScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-28 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_overdue_reading_plan_status_is_updated(): void
    {
        $plan = ReadingPlan::factory()->create([
            'target_date' => '2026-11-27',
            'status' => 'in_progress',
        ]);

        $this->artisan('app:process-reading-plans')
            ->assertExitCode(0);

        $this->assertSame(
            'overdue',
            $plan->fresh()->status->value
        );
    }

    public function test_completed_reading_plan_status_is_not_changed(): void
    {
        $plan = ReadingPlan::factory()->create([
            'target_date' => '2026-11-27',
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->artisan('app:process-reading-plans')
            ->assertExitCode(0);

        $this->assertSame(
            'completed',
            $plan->fresh()->status->value
        );
    }


    public function test_reading_plan_reminders_are_created(): void
    {
        $user = User::factory()->create();

        $plans = [
            [
                'target_date' => '2026-12-01',
                'timing' => 'three_days_before',
            ],
            [
                'target_date' => '2026-11-28',
                'timing' => 'on_due_date',
            ],
            [
                'target_date' => '2026-11-25',
                'timing' => 'three_days_after',
            ],
        ];

        foreach ($plans as $planData) {
            ReadingPlan::factory()->create([
                'user_id' => $user->id,
                'target_date' => $planData['target_date'],
                'status' => 'in_progress',
            ]);
        }

        $this->artisan('app:process-reading-plans')
            ->assertExitCode(0);

        $notifications = $user->notifications()->get();

        $timings = $notifications->map(
            fn ($notification) => $notification->data['timing']
        )->all();

        $this->assertCount(3, $notifications);

        $this->assertContains('three_days_before', $timings);
        $this->assertContains('on_due_date', $timings);
        $this->assertContains('three_days_after', $timings);
    }

    public function test_duplicate_reading_plan_reminders_are_not_created(): void
    {
        $user = User::factory()->create();

        ReadingPlan::factory()->create([
            'user_id' => $user->id,
            'target_date' => '2026-11-28',
            'status' => 'in_progress',
        ]);

        $this->artisan('app:process-reading-plans')
            ->assertExitCode(0);

        $this->artisan('app:process-reading-plans')
            ->assertExitCode(0);

        $this->assertCount(
            1,
            $user->notifications()->get()
        );
    }
}
