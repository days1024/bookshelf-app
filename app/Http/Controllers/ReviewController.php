<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Review;
use App\Models\Book;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\ReviewUpdateRequest;
use App\Http\Requests\ReviewStoreRequest;

class ReviewController extends Controller
{
    //
    public function store(ReviewStoreRequest $request, Book $book)
    {
        $validated = $request->validated();

        $book->reviews()->create([
            'user_id' => auth()->id(),
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
        ]);

        return redirect()->back()->with('success', 'レビューを投稿しました。');
    }

    public function like(Review $review)
    {
        Auth::user()->likedReviews()->toggle($review->id);

        return back();
    }

    public function edit(Review $review)
    {
        $this->authorize('update', $review);

        return view('reviews.edit', compact('review'));
    }

    public function update(ReviewUpdateRequest $request, Review $review)
    {
        $validated = $request->validated();


        $review->update($validated);

        return redirect()
        ->route('books.show', $review->book_id)
        ->with('success', 'レビューを更新しました。');
    }

    public function destroy(Review $review)
    {
        $this->authorize('delete', $review);

        $review->delete();

        return redirect()->back()
            ->with('success', 'レビューを削除しました。');
    }
}
