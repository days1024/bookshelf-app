<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Genre;
use App\Http\Requests\GenreStoreRequest;
use App\Http\Requests\GenreUpdateRequest;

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
        $genre = Genre::findOrFail($id);
        $books = $genre->books()->paginate(10);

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

    public function update(GenreUpdateRequest $request, $id)
    {
        $validated = $request->validated();

        $genre = Genre::findOrFail($id);

        $genre->update($validated);

        return redirect()->route('genres.index')
            ->with('success', 'ジャンルを更新しました。');
    }

    public function store(GenreStoreRequest $request)
    {
        $validated = $request->validated();

        Genre::create($validated);

        return redirect()
            ->route('genres.index')
            ->with('success', 'ジャンルを登録しました。');
    }
}
