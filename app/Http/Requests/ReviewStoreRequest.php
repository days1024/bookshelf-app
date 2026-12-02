<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $book = $this->route('book');

            $exists = \App\Models\Review::where('user_id', auth()->id())
                ->where('book_id', $book->id)
                ->exists();

            if ($exists) {
                $validator->errors()->add(
                    'rating',
                    'この書籍にはすでにレビューを投稿しています。'
                );
            }
        });
    }
}