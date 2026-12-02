<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewUpdateRequest extends FormRequest
{

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('review'));
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:1000'],
            'book_id' => [
                Rule::unique('reviews', 'book_id')
                    ->where('user_id', auth()->id()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => '評価を入力してください。',
            'rating.integer' => '評価は整数で入力してください。',
            'rating.between' => '評価は1〜5の範囲で入力してください。',
            'comment.required' => 'レビュー内容を入力してください。',
            'comment.string' => 'レビュー内容は文字列で入力してください。',
            'comment.max' => 'レビュー内容は1000文字以内で入力してください。',
        ];
    }
}