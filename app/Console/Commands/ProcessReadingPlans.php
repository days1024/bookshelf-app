<?php

namespace App\Console\Commands;

use App\Models\ReadingPlan;
use App\Enums\ReadingPlanStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ProcessReadingPlans extends Command
{
    protected $signature = 'app:process-reading-plans';

    protected $description = '読書計画の期限管理とリマインダー通知';

    public function handle(): int
    {
        $today = Carbon::today();


        $overdueCount = ReadingPlan::where('status', 'in_progress')
            ->whereDate('target_date', '<', $today)
            ->update([
                'status' => ReadingPlanStatus::Overdue->value,
            ]);

        $reminders = [
            'three_days_before' => $today->copy()->addDays(3),
            'on_due_date' => $today,
            'three_days_after' => $today->copy()->subDays(3),
        ];

        foreach ($reminders as $timing => $date) {
            $plans = ReadingPlan::with('user', 'book')
                ->whereIn('status', [
                    'in_progress',
                    'overdue',
                ])
                ->whereDate('target_date', $date)
                ->get();

            foreach ($plans as $plan) {

                if ($plan->status === ReadingPlanStatus::Completed) {
                    continue;
                }

                $alreadyNotified = $plan->user
                    ->notifications()
                    ->where('type', 'App\Notifications\ReadingPlanReminder')
                    ->where('data->reading_plan_id', $plan->id)
                    ->where('data->timing', $timing)
                    ->exists();

                if ($alreadyNotified) {
                    continue;
                }

                $titles = [
                    'three_days_before' => '読書計画の期日が近づいています',
                    'on_due_date' => '読書計画の期日です',
                    'three_days_after' => '読書計画の期日を過ぎています',
                ];

                $plan->user->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'App\Notifications\ReadingPlanReminder',
                    'data' => [
                        'title' => $titles[$timing],
                        'body' => $plan->book->title . ' の読書計画を確認してください。',
                        'timing' => $timing,
                        'reading_plan_id' => $plan->id,
                    ],
                ]);
            }
        }

        $this->info("期限超過に変更した計画：{$overdueCount}件");
        $this->info('リマインダー処理が完了しました。');

        return self::SUCCESS;
    }
}
