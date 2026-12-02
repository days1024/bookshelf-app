<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Genre;
use App\Http\Requests\BookStoreRequest;
use App\Http\Requests\UpdateBookRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BookController extends Controller
{
  public function index(Request $request)
{
    $keyword = $request->input('keyword');
    $genreId = $request->input('genre');
    $sort = $request->input('sort', 'latest');

    if (!in_array($sort, ['latest', 'oldest', 'title', 'rating'])) {
        $sort = 'latest';
    }

    $books = Book::with('genres')
        ->withAvg('reviews', 'rating')

        ->when($keyword, function ($query) use ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('author', 'like', "%{$keyword}%");
            });
        })

        ->when($request->filled('genre'), function ($query) use ($genreId) {
            $query->whereHas('genres', function ($q) use ($genreId) {
                $q->where('genres.id', $genreId);
            });
        })

        ->when($sort === 'latest', function ($query) {
            $query->orderByDesc('created_at');
        })
        ->when($sort === 'oldest', function ($query) {
            $query->orderBy('created_at');
        })
        ->when($sort === 'title', function ($query) {
            $query->orderBy('title');
        })
        ->when($sort === 'rating', function ($query) {
            $query->orderByRaw('reviews_avg_rating IS NULL ASC')
                ->orderByDesc('reviews_avg_rating');
        })

        ->paginate(10)
        ->withQueryString();

    $genres = Genre::orderBy('name')->get();

    return view('books.index', compact('books', 'genres', 'sort'));
}
    
   public function create()
    {
        $genres = Genre::all();
        return view('books.create', compact('genres'));
    }

    public function ranking()
{
    $rankedBooks = Book::withAvg('reviews', 'rating')
        ->withCount('reviews')
        ->has('reviews')

        ->orderByDesc('reviews_avg_rating')

        ->orderByDesc('reviews_count')

        ->take(10)
        ->get();

    return view('ranking.index', compact('rankedBooks'));
}

    public function edit($id)
{
    $book = Book::findOrFail($id);
    $genres = Genre::all();
    $this->authorize('update', $book);
    return view('books.edit', compact('book', 'genres'));
}
 
    public function show($id)
{
    $book = Book::with(['genres', 'reviews.user'])
        ->findOrFail($id);

    return view('books.show', compact('book'));
}

function store(BookStoreRequest $request)
{
    $validated = $request->validated();

    $book = Book::create([
        'user_id' => auth()->id(),
        'title' => $validated['title'],
        'author' => $validated['author'],
        'isbn' => $validated['isbn'],
        'published_at' => $validated['published_date'] ?? null,
        'description' => $validated['description'] ?? null,
        'image_url' => $validated['image_url'] ?? '',
    ]);

    $book->genres()->sync($validated['genres']);

    return redirect()->route('books.index')
        ->with('success', '書籍を登録しました。');
}


public function destroy(Book $book)
{
    $book->delete();
    $this->authorize('delete', $book);
    return redirect()->route('books.index')
        ->with('success', '書籍を削除しました。');
}

public function update(UpdateBookRequest $request, Book $book)
{
    $this->authorize('update', $book);

    $validated = $request->validated();

    $book->update([
        'title' => $validated['title'],
        'author' => $validated['author'],
        'isbn' => $validated['isbn'],
        'published_at' => $validated['published_date'] ?? null,
        'description' => $validated['description'] ?? null,
        'image_url' => $validated['image_url'] ?? '',
    ]);

    $book->genres()->sync($validated['genres']);

    return redirect()->route('books.show', $book)
        ->with('success', '書籍を更新しました。');
}

    public function searchByIsbn(string $isbn)
    {
        if (!preg_match('/^\d{13}$/', $isbn)) {
            return response()->json([
                'error' => 'ISBNは13桁の数字で入力してください。',
            ], 422);
        }

        try {
            $response = Http::timeout(10)->get(
                'https://www.googleapis.com/books/v1/volumes',
            [
                'q' => 'isbn:' . $isbn,
                'key' => config('services.google_books.api_key'),
            ]
            );

            if (!$response->successful()) {
        Log::error('Google Books API error', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return response()->json([
            'error' => '書籍情報の取得に失敗しました。',
        ], 502);
    }

        $volumeInfo = $response->json('items.0.volumeInfo');

        if (!$volumeInfo) {
            return response()->json([
                'error' => '該当する書籍が見つかりませんでした。',
            ], 404);
        }

        $publishedDate = $volumeInfo['publishedDate'] ?? null;

        if ($publishedDate && preg_match('/^\d{4}$/', $publishedDate)) {
            $publishedDate .= '-01-01';
        } elseif ($publishedDate && preg_match('/^\d{4}-\d{2}$/', $publishedDate)) {
            $publishedDate .= '-01';
        } elseif ($publishedDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedDate)) {
            $publishedDate = null;
        }

        return response()->json([
            'title' => $volumeInfo['title'] ?? '',
            'author' => implode(', ', $volumeInfo['authors'] ?? []),
            'published_date' => $publishedDate,
            'description' => $volumeInfo['description'] ?? '',
            'image_url' => $volumeInfo['imageLinks']['thumbnail'] ?? '',
        ]);

    } catch (\Illuminate\Http\Client\ConnectionException $e) {
        Log::error('Google Books API connection error: ' . $e->getMessage());

        return response()->json([
            'error' => 'Google Books APIとの通信に失敗しました。',
        ], 502);
    }
}
}
