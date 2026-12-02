<?php

namespace App\Http\Requests;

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
        'title' => ['required', 'string', 'max:255'],
        'author' => ['required', 'string', 'max:255'],
        'isbn' => [
            'required',
            'string',
            'digits:13',
            Rule::unique('books', 'isbn'),
        ],
        'published_date' => ['nullable', 'date'],
        'description' => ['nullable', 'string'],
        'image_url' => ['nullable', 'url'],
        'genres' => ['required', 'array', 'min:1'],
        'genres.*' => [
            'integer',
            'exists:genres,id',
        ],
    ];
}
    public function messages(): array
    {
        return [
            'title.required' => 'タイトルを入力してください。',
            'title.max' => 'タイトルは255文字以内で入力してください。',
            'author.required' => '著者名を入力してください。',
            'author.max' => '著者名は255文字以内で入力してください。',
            'isbn.required' => 'ISBNを入力してください。',
            'isbn.unique' => 'このISBNはすでに登録されています。',
            'isbn.max' => 'ISBNは20文字以内で入力してください。',
            'isbn.digits' => 'ISBNは13桁で入力してください。',
            'published_date.date' => '出版日は正しい日付で入力してください。',
            'image_url.url' => '画像URLは正しい形式で入力してください。',
            'genres.required' => 'ジャンルを1つ以上選択してください。',
            'genres.min' => 'ジャンルを1つ以上選択してください。',
            'genres.array' => 'ジャンルは配列で指定してください。',
            'genres.*.integer' => 'ジャンルIDは整数で指定してください。',
            'genres.*.exists' => '存在しないジャンルが指定されています。',
            ];
    }
}
