<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Review;

class ReviewLikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
     public function run(): void
    {
        $reviews = Review::with('user')->get();

        foreach ($reviews as $review) {
            // 自分以外のユーザーを取得
            $users = User::where('id', '!=', $review->user_id)
                ->inRandomOrder()
                ->take(rand(0, 3))
                ->pluck('id')
                ->toArray();

            
            $review->likedUsers()->syncWithoutDetaching($users);
        }
    }
}
