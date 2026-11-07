<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Book;
use App\Models\Review;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
         $reviews = [
            // 1. 吾輩は猫である（3件）
            ['yamada@example.com', '9784101010014', 5, '猫の視点から人間社会を見るという発想が面白かったです。'],
            ['suzuki@example.com', '9784101010014', 4, '夏目漱石らしい表現が魅力的で、楽しく読めました。'],
            ['tanaka@example.com', '9784101010014', 4, '独特な語り口が印象に残る作品でした。'],

            // 2. 人を動かす（3件）
            ['suzuki@example.com', '9784422100524', 5, '人間関係を良くするためのヒントがたくさんありました。'],
            ['tanaka@example.com', '9784422100524', 5, '仕事だけでなく日常生活にも役立つ内容でした。'],
            ['sato@example.com', '9784422100524', 4, '相手の立場で考える大切さを学べました。'],

            // 3. リーダブルコード（3件）
            ['yamada@example.com', '9784873115658', 5, '読みやすいコードを書くための考え方が身につきました。'],
            ['sato@example.com', '9784873115658', 4, 'プログラミング初心者にも参考になる内容でした。'],
            ['takahashi@example.com', '9784873115658', 5, '実際の開発でも活用できる知識が多かったです。'],

            // 4. 7つの習慣（3件）
            ['yamada@example.com', '9784863940246', 5, '自分の行動や考え方を見直すきっかけになりました。'],
            ['suzuki@example.com', '9784863940246', 4, '長期的な目標を持つことの大切さを学べました。'],
            ['takahashi@example.com', '9784863940246', 5, '人生の指針になるような素晴らしい内容でした。'],

            // 5. 坊っちゃん（3件）
            ['suzuki@example.com', '9784101010021', 4, '主人公のまっすぐな性格に好感が持てました。'],
            ['tanaka@example.com', '9784101010021', 5, 'テンポが良く、最後まで楽しく読めました。'],
            ['sato@example.com', '9784101010021', 4, '昔の作品ですが、今読んでも面白かったです。'],

            // 6. サピエンス全史（3件）
            ['yamada@example.com', '9784309226712', 5, '人類の歴史を大きな視点で考えられる本でした。'],
            ['tanaka@example.com', '9784309226712', 4, '世界の見方が変わるような興味深い内容でした。'],
            ['takahashi@example.com', '9784309226712', 5, '歴史と科学のつながりを学べて面白かったです。'],

            // 7. Clean Code（3件）
            ['yamada@example.com', '9784048930598', 5, '保守しやすいコードを書くための知識が学べました。'],
            ['sato@example.com', '9784048930598', 4, 'コードの品質について深く考えるきっかけになりました。'],
            ['takahashi@example.com', '9784048930598', 5, '実務で意識したい内容が多く、とても参考になりました。'],

            // 8. 嫌われる勇気（3件）
            ['suzuki@example.com', '9784478025819', 5, '自分らしく生きることについて考えさせられました。'],
            ['tanaka@example.com', '9784478025819', 4, '人間関係の悩みを整理するヒントになりました。'],
            ['takahashi@example.com', '9784478025819', 5, '考え方を変えるきっかけを与えてくれる本でした。'],

            // 9. 火花（3件）
            ['yamada@example.com', '9784163902302', 4, '登場人物の葛藤や人間関係がリアルに描かれていました。'],
            ['suzuki@example.com', '9784163902302', 5, '文章に引き込まれ、一気に読み進めてしまいました。'],
            ['sato@example.com', '9784163902302', 4, '芸人の世界を通じた人間ドラマが印象的でした。'],

            // 10. FACTFULNESS（3件）
            ['tanaka@example.com', '9784822289607', 5, 'データをもとに物事を考える大切さが分かりました。'],
            ['sato@example.com', '9784822289607', 4, '思い込みを見直す良いきっかけになりました。'],
            ['takahashi@example.com', '9784822289607', 5, '世界を正しく理解するために読んで良かったです。'],

            // 11. コンテナ物語（2件）
            ['yamada@example.com', '9784822251468', 5, 'コンテナが世界経済を変えた歴史が興味深かったです。'],
            ['takahashi@example.com', '9784822251468', 4, '物流の仕組みや歴史について詳しく学べました。'],
        ];

        foreach ($reviews as $data) {
            $user = User::where('email', $data[0])->firstOrFail();
            $book = Book::where('isbn', $data[1])->firstOrFail();

            Review::updateOrCreate(
            [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ],
        [
            'rating' => $data[2],
            'comment' => $data[3],
        ]
    );
    }
    }
}
