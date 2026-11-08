<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'isbn' => [
                'required',
                'string',
                'max:20',
                Rule::unique('books', 'isbn'),
            ],
            'published_at' => 'nullable|date',
            'description' => 'nullable|string',
            'image_url' => 'nullable|url',
            'genre_ids' => 'nullable|array',
            'genre_ids.*' => 'integer|exists:genres,id',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'タイトルを入力してください。',
            'author.required' => '著者名を入力してください。',
            'isbn.required' => 'ISBNを入力してください。',
            'isbn.unique' => 'このISBNはすでに登録されています。',
            'published_at.date' => '出版日は正しい日付で入力してください。',
            'image_url.url' => '画像URLは正しい形式で入力してください。',
            'genre_ids.*.exists' => '存在しないジャンルが指定されています。',
        ];
    }
}
