<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GenreResource extends JsonResource
{
    /**
     * ジャンルリソースをレスポンス用配列へ変換する。
     *
     * @param  Request  $request  受信したHTTPリクエスト
     * @return array<string, mixed> 整形後のジャンルデータ配列
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
