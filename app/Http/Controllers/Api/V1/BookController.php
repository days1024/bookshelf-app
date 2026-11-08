<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Book;
use App\Http\Requests\Api\V1\BookStoreRequest;
use Illuminate\Support\Facades\DB;


class BookController extends Controller
{
    //
    public function index()
    {
        $books = Book::all();

        return response()->json([
            'data' => $books,
        ]);
    }

    public function show($book)
{
    $book = Book::with(['genres', 'reviews'])->find($id);

    if (!$book) {
        return response()->json([
            'message' => '書籍が見つかりません。',
        ], 404);
    }

    return response()->json([
        'data' => $book,
    ]);
}

    public function store(BookStoreRequest $request)
{
    $validated = $request->validated();

    $genreIds = $validated['genre_ids'] ?? [];

    unset($validated['genre_ids']);

    $book = Book::create($validated);

    $book->genres()->sync($genreIds);

    return response()->json([
        'message' => '書籍を登録しました。',
        'data' => $book->load('genres'),
    ], 201);
}

    public function destroy(Book $book)
{
    DB::transaction(function () use ($book) {


        $reviewIds = $book->reviews()->pluck('id');

        DB::table('review_likes')
            ->whereIn('review_id', $reviewIds)
            ->delete();

        DB::table('favorites')
            ->where('book_id', $book->id)
            ->delete();

        $book->genres()->detach();

        $book->reviews()->delete();

        $book->delete();
    });

    return response()->json([
        'message' => '書籍を削除しました。',
    ], 200);
}
}
