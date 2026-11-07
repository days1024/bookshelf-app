<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Book;

class FavoriteController extends Controller
{
    //
    public function index()
{
    $books = Auth::user()->favorites()
        ->with('book')
        ->get();

    return view('favorites.index', compact('books'));
}

    public function toggle(Book $book)
{
    Auth::user()->favoriteBooks()->toggle($book->id);

    return back();
}
}
