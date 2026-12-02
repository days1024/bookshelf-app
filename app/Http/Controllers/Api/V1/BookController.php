<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Book;
use App\Http\Requests\Api\V1\BookStoreRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\Api\V1\BookIndexRequest;
use App\Http\Requests\Api\V1\BookUpdateRequest;


class BookController extends Controller
{
    //
    public function index(BookIndexRequest $request)
    {
        $validated = $request->validated();

        $query = Book::with('genres')
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if (!empty($validated['keyword'])) {
            $keyword = $validated['keyword'];

            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            });
        }

        if (!empty($validated['genre_id'])) {
            $genreId = $validated['genre_id'];

            $query->whereHas('genres', function ($q) use ($genreId) {
                $q->where('genres.id', $genreId);
            });
        }

        $perPage = $validated['per_page'] ?? 10;
        $page = $validated['page'] ?? 1;

        $books = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $books->items(),
            'meta' => [
                'current_page' => $books->currentPage(),
                'last_page' => $books->lastPage(),
                'per_page' => $books->perPage(),
                'total' => $books->total(),
            ],
        ]);
    }

    public function show(Book $book)
    {
        $book->load(['genres', 'reviews']);

        return response()->json([
            'data' => $book,
        ]);
    }

    
    public function store(BookStoreRequest $request)
    {
        $validated = $request->validated();

        $genreIds = $validated['genre_ids'] ?? [];

        unset($validated['genre_ids'], $validated['user_id']);

        $validated['user_id'] = $request->user()->id;

        $book = Book::create($validated);

        $book->genres()->sync($genreIds);

        return response()->json([
            'message' => '書籍を登録しました。',
            'data' => $book->load('genres'),
        ], 201);
    }

    
    public function destroy(Book $book)
    {
        if ($book->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'この書籍を削除する権限がありません。',
            ], 403);
        }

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


    
    public function update(BookUpdateRequest $request, Book $book)
    {
        if ($book->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'この書籍を更新する権限がありません。',
            ], 403);
        }

        $validated = $request->validated();

        $genreIds = $validated['genre_ids'] ?? [];

        unset($validated['genre_ids'], $validated['user_id']);

        $book->update($validated);

        $book->genres()->sync($genreIds);

        return response()->json([
            'message' => '書籍を更新しました。',
            'data' => $book->load('genres'),
        ]);
    }

}
