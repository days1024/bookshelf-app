<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\ReviewController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
Route::get('/ranking',[BookController::class, 'ranking'])->name('ranking.index');
Route::post('/books', [BookController::class, 'store'])
    ->name('books.store');
Route::get('/books/{id}', [BookController::class, 'show'])
    ->name('books.show');



Route::post('/favorites/{book}/toggle', [FavoriteController::class, 'toggle'])
    ->middleware('auth')
    ->name('favorites.toggle');
Route::get('/register', function () {
    return view('auth.register');
})->name('register');
Route::get('/favorites', [FavoriteController::class, 'index'])
    ->name('favorites.index');



Route::get('/genres', [GenreController::class, 'index'])
    ->name('genres.index');
Route::get('/genres/create', [GenreController::class, 'create'])
    ->name('genres.create');
Route::get('/genres/{id}', [GenreController::class, 'show'])
    ->name('genres.show');
Route::get('/genres/{id}/edit', [GenreController::class, 'edit'])
    ->name('genres.edit');
Route::delete('/genres/{id}', [GenreController::class, 'destroy'])
    ->name('genres.destroy');
Route::put('/genres/{id}', [GenreController::class, 'update'])
    ->name('genres.update');
Route::post('/genres', [GenreController::class, 'store'])
    ->name('genres.store');

Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])
    ->middleware('auth')
    ->name('reviews.store');
Route::post('/reviews/{review}/like', [ReviewController::class, 'like'])
    ->middleware('auth')
    ->name('reviews.like');