<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexBookRequest extends FormRequest
{
    /**
     * ユーザーがこのリクエストを行う権限があるかを判定する。
     *
     * @return bool 常に許可する場合は true
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーションルールを定義する。
     *
     * @return array<string, ValidationRule|array<mixed>|string> バリデーションルール配列
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:255'],
            'genre_id' => ['nullable', 'integer', 'exists:genres,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * 1ページあたりの取得件数を取得する。
     *
     * @param  int  $default  未指定時に使用するデフォルト件数
     * @return int 1ページあたりの取得件数
     */
    public function perPage(int $default = 20): int
    {
        return (int) ($this->validated('per_page') ?? $default);
    }
}
