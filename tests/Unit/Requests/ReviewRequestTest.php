<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\ReviewRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ReviewRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_有効なレビュー入力を受け付けること(): void
    {
        $request = new ReviewRequest;
        $validator = Validator::make([
            'rating' => 5,
            'comment' => str_repeat('あ', 1000),
        ], $request->rules());

        $this->assertTrue($validator->passes());
    }

    public function test_範囲外や必須不足_型不正を拒否すること(): void
    {
        $request = new ReviewRequest;

        $invalidCases = [
            ['rating' => 0, 'comment' => '良い本です'],
            ['rating' => 6, 'comment' => '良い本です'],
            ['rating' => 'abc', 'comment' => '良い本です'],
            ['comment' => '良い本です'],
            ['rating' => 3, 'comment' => str_repeat('あ', 1001)],
            ['rating' => 3, 'comment' => ['配列']],
        ];

        foreach ($invalidCases as $data) {
            $validator = Validator::make($data, $request->rules());
            $this->assertTrue($validator->fails());
        }
    }
}
