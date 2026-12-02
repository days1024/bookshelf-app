<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Book;

class FavoriteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $favorites = [
            'yamada@example.com' => [
                '9784101010014',
                '9784422100524',
                '9784873115658',
            ],
            'suzuki@example.com' => [
                '9784863940246',
                '9784101010021',
                '9784309226712',
                '9784478025819',
            ],
            'tanaka@example.com' => [
                '9784048930598',
                '9784163902302',
                '9784822289607',
            ],
            'sato@example.com' => [
                '9784101010014',
                '9784822251468',
                '9784873115658',
                '9784478025819',
                '9784309226712',
            ],
            'takahashi@example.com' => [
                '9784422100524',
                '9784101010021',
                '9784163902302',
            ],
        ];

        foreach ($favorites as $email => $isbns) {
            $user = User::where('email', $email)->firstOrFail();

            $bookIds = Book::whereIn('isbn', $isbns)
                ->pluck('id')
                ->toArray();

            $user->favoriteBooks()->syncWithoutDetaching($bookIds);
        }
        
    }
}
