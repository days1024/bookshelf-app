<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportsController extends Controller
{
    //
    public function index()
    {
        $user = Auth::user();

        $reviews = $user->reviews()->with('book.genres')->get();

        $summary = [
            'total_reviews' => $reviews->count(),
            'books_read' => $reviews->pluck('book_id')->unique()->count(),
            'average_rating' => $reviews->avg('rating') ?? 0,
        ];

        $ratingDistribution = collect(range(0, 4))->mapWithKeys(function ($index) use ($reviews) {
            $rating = $index + 1;

            return [
                $index => $reviews->where('rating', $rating)->count(),
            ];
        });
        
        $topRatedBooks = $reviews
        ->groupBy('book_id')
        ->map(function ($bookReviews) {
            $book = $bookReviews->first()->book;

            $book->rating = round($bookReviews->avg('rating'));

            return $book;
        })
        ->filter(function ($book) {
            return $book->rating >= 4;
        })
        ->sortByDesc('rating')
        ->take(5)
        ->values();

        $genreRatings = $reviews
            ->flatMap(function ($review) {
                return $review->book->genres->map(function ($genre) use ($review) {
                    return [
                        'id' => $genre->id,
                        'name' => $genre->name,
                        'rating' => $review->rating,
                    ];
                });
            })
        ->groupBy('id')
        ->map(function ($genreReviews) {
            return [
                'id' => $genreReviews->first()['id'],
                'name' => $genreReviews->first()['name'],
                'average_rating' => $genreReviews->avg('rating'),
                'count' => $genreReviews->count(),
            ];
        })
        ->sortByDesc('average_rating')
        ->take(5)
        ->values();
        $stats = [
            'summary' => $summary,
            'rating_distribution' => $ratingDistribution,
            'top_rated_books' => $topRatedBooks,
            'genre_ratings' => $genreRatings,
        ];

        return view('reports.index', compact('stats'));
    }
}
