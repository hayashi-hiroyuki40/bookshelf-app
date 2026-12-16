<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class BookRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_書籍新規登録の有効な入力を受け付けること(): void
    {
        $genres = Genre::factory()->count(2)->create();
        $request = new StoreBookRequest;

        $validator = Validator::make([
            'title' => 'テスト書籍',
            'author' => '山田太郎',
            'isbn' => '9781234567890',
            'published_date' => '2025-01-01',
            'url' => 'https://example.com',
            'genres' => $genres->pluck('id')->all(),
        ], $request->rules());

        $this->assertTrue($validator->passes());
    }

    public function test_書籍新規登録の不正な入力を拒否すること(): void
    {
        $existingBook = Book::factory()->create(['isbn' => '9781111111111']);
        $genre = Genre::factory()->create();
        $request = new StoreBookRequest;

        $invalidCases = [
            ['title' => '本', 'isbn' => '123456789012', 'genres' => [$genre->id]],
            ['title' => '本', 'isbn' => '9781111111111', 'genres' => [$genre->id]],
            ['title' => '本', 'isbn' => '9781234567890', 'published_date' => 'not-a-date', 'genres' => [$genre->id]],
            ['title' => '本', 'isbn' => '9781234567890', 'url' => 'not-a-url', 'genres' => [$genre->id]],
            ['title' => '本', 'isbn' => '9781234567890', 'genres' => []],
            ['title' => '本', 'isbn' => '9781234567890', 'genres' => [999999]],
        ];

        foreach ($invalidCases as $data) {
            $validator = Validator::make($data, $request->rules());
            $this->assertTrue($validator->fails());
        }
    }

    public function test_書籍更新時のisbn維持と不正な入力の拒否(): void
    {
        $genre = Genre::factory()->create();
        $bookA = Book::factory()->create(['isbn' => '9781111111111']);
        $bookB = Book::factory()->create(['isbn' => '9782222222222']);

        $request = new UpdateBookRequest;
        $request->setRouteResolver(function () use ($bookA) {
            return new class($bookA)
            {
                public function __construct(private mixed $book) {}

                public function parameter(string $key, mixed $default = null): mixed
                {
                    return $key === 'book' ? $this->book : $default;
                }
            };
        });

        $valid = Validator::make([
            'title' => '更新後タイトル',
            'author' => '更新後著者',
            'isbn' => $bookA->isbn,
            'published_date' => '2025-01-01',
            'genres' => [$genre->id],
        ], $request->rules());
        $this->assertTrue($valid->passes());

        $invalidByOtherIsbn = Validator::make([
            'title' => '更新後タイトル',
            'author' => '更新後著者',
            'isbn' => $bookB->isbn,
            'published_date' => '2025-01-01',
            'genres' => [$genre->id],
        ], $request->rules());
        $this->assertTrue($invalidByOtherIsbn->fails());

        $invalidByGenre = Validator::make([
            'title' => '更新後タイトル',
            'author' => '更新後著者',
            'isbn' => $bookA->isbn,
            'published_date' => '2025-01-01',
            'genres' => [999999],
        ], $request->rules());
        $this->assertTrue($invalidByGenre->fails());
    }
}
