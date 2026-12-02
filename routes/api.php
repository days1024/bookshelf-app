
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\BookController;


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::get('/v1/books', [BookController::class, 'index'])
    ->name('api.v1.books.index');

Route::get('/v1/books/{book}', [BookController::class, 'show'])
    ->name('api.v1.books.show');

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/v1/books', [BookController::class, 'store'])
        ->name('api.v1.books.store');


    Route::delete('/v1/books/{book}', [BookController::class, 'destroy'])
        ->name('api.v1.books.destroy');

    Route::put('/v1/books/{book}', [BookController::class, 'update'])
        ->name('api.v1.books.update');
});
