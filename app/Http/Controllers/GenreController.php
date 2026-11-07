<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Genre;

class GenreController extends Controller
{

    public function index()
{
    $genres = Genre::withCount('books')->get();

    return view('genres.index', compact('genres'));
}

    public function create()
    {
        $genres = Genre::all();

        return view('genres.create', compact('genres'));
    }

    public function show($id)
{
    $genre = Genre::with('books')->findOrFail($id);

    $books = $genre->books;

    return view('genres.show', compact('genre', 'books'));
}

    public function edit($id)
{
    $genre = Genre::findOrFail($id);

    return view('genres.edit', compact('genre'));
}

    public function destroy($id)
{
    $genre = Genre::findOrFail($id);

    $genre->delete();

    return redirect()->route('genres.index')
        ->with('success', 'ジャンルを削除しました。');
}

    public function update(Request $request, $id)
{
    $request->validate([
        'name' => 'required|string|max:255',
    ]);

    $genre = Genre::findOrFail($id);

    $genre->update([
        'name' => $request->name,
    ]);

    return redirect()->route('genres.index')
        ->with('success', 'ジャンルを更新しました。');
}

public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255|unique:genres,name',
    ]);

    Genre::create([
        'name' => $request->name,
    ]);

    return redirect()->route('genres.index')
        ->with('success', 'ジャンルを登録しました。');
}
}
