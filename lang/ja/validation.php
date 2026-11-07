
<?php

return [
    'required' => ':attributeは必須項目です。',
    'email' => ':attributeは有効なメールアドレス形式で入力してください。',
    'min' => [
        'string' => ':attributeは:min文字以上で入力してください。',
        'numeric' => ':attributeは:min以上を指定してください。',
    ],
    'max' => [
        'string' => ':attributeは:max文字以内で入力してください。',
        'numeric' => ':attributeは:max以下を指定してください。',
    ],
    'unique' => 'この:attributeは既に使用されています。',
    'confirmed' => ':attributeが確認用の値と一致しません。',
    'string' => ':attributeは文字列で入力してください。',
    'numeric' => ':attributeは数値で入力してください。',
    'integer' => ':attributeは整数で入力してください。',
    'date' => ':attributeは正しい日付を入力してください。',
    'after' => ':attributeには:dateより後の日付を指定してください。',
    'before' => ':attributeには:dateより前の日付を指定してください。',
    'accepted' => ':attributeを承認してください。',
    'in' => '選択された:attributeは無効です。',
    'exists' => '選択された:attributeは無効です。',
    'attributes' => [
        'name' => '名前',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
        'password_confirmation' => 'パスワード（確認）',
    ],
];

