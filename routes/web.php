<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;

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
Route::get('/books/create', [BookController::class, 'create'])->name('books.create')
->middleware('auth');
Route::get('/ranking',[BookController::class, 'ranking'])->name('ranking.index');
Route::post('/books', [BookController::class, 'store'])
    ->name('books.store');
Route::get('/books/{id}', [BookController::class, 'show'])
    ->name('books.show');
Route::get('/books/{book}/edit', [BookController::class, 'edit'])
    ->name('books.edit');
Route::put('/books/{book}', [BookController::class, 'update'])
    ->name('books.update');
Route::delete('/books/{book}', [BookController::class, 'destroy'])
    ->name('books.destroy');



Route::post('/books/{book}/favorites', [FavoriteController::class, 'toggle'])
    ->middleware('auth')
    ->name('favorites.toggle');
Route::get('/register', function () {
    return view('auth.register');
})->name('register');
Route::get('/favorites', [FavoriteController::class, 'index'])
    ->name('favorites.index')
    ->middleware('auth');



Route::get('/genres', [GenreController::class, 'index'])
    ->name('genres.index')
    ->middleware('auth');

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
Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])
    ->name('reviews.edit')
    ->middleware('auth');
Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
    ->name('reviews.destroy');
Route::put('/reviews/{review}', [ReviewController::class, 'update'])
    ->name('reviews.update');


Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->name('logout');