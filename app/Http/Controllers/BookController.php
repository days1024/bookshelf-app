<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Genre;
use App\Http\Requests\BookStoreRequest;
use App\Http\Requests\UpdateBookRequest;

class BookController extends Controller
{
   public function index()
    {
        $books = Book::with('genres')
            ->paginate(10);

        return view('books.index', compact('books'));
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

public function store(BookStoreRequest $request)
{
    $validated = $request->validated();

    $book = Book::create([
        'title' => $validated['title'],
        'author' => $validated['author'],
        'isbn' => $validated['isbn'],
        'published_at' => $validated['published_date'],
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
        'published_at' => $validated['published_date'],
        'description' => $validated['description'] ?? null,
        'image_url' => $validated['image_url'] ?? '',
    ]);

    $book->genres()->sync($validated['genres']);

    return redirect()->route('books.show', $book)
        ->with('success', '書籍を更新しました。');
}
}
