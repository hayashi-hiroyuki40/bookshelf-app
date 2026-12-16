<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreGenreRequest;
use App\Http\Requests\UpdateGenreRequest;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class GenreRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_ジャンル新規登録のバリデーション(): void
    {
        Genre::factory()->create(['name' => '小説']);
        $request = new StoreGenreRequest;

        $this->assertTrue(Validator::make(['name' => str_repeat('a', 255)], $request->rules())->passes());
        $this->assertTrue(Validator::make(['name' => ''], $request->rules())->fails());
        $this->assertTrue(Validator::make(['name' => str_repeat('a', 256)], $request->rules())->fails());
        $this->assertTrue(Validator::make(['name' => '小説'], $request->rules())->fails());
    }

    public function test_ジャンル更新時のname維持と重複_必須不足_文字数超過の拒否(): void
    {
        $genreA = Genre::factory()->create(['name' => '小説']);
        $genreB = Genre::factory()->create(['name' => '技術書']);

        $request = new UpdateGenreRequest;
        $request->setRouteResolver(fn () => new class($genreA)
        {
            public function __construct(private Genre $genre) {}

            public function parameter($key, $default = null)
            {
                return $this->genre;
            }
        });

        $this->assertTrue(Validator::make(['name' => '小説'], $request->rules())->passes());

        $this->assertTrue(Validator::make(['name' => $genreB->name], $request->rules())->fails());
        $this->assertTrue(Validator::make(['name' => ''], $request->rules())->fails());
        $this->assertTrue(Validator::make(['name' => str_repeat('a', 256)], $request->rules())->fails());
    }
}
