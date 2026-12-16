<?php

namespace Tests\Unit\Requests\Api\V1;

use App\Http\Requests\Api\V1\IndexBookRequest;
use App\Http\Requests\Api\V1\StoreBookRequest;
use App\Http\Requests\Api\V1\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class BookApiRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_ap_i検索リクエストのフィルタ検証(): void
    {
        $genre = Genre::factory()->create();
        $request = new IndexBookRequest;

        $valid = Validator::make([
            'keyword' => 'Laravel',
            'genre_id' => $genre->id,
            'page' => 1,
            'per_page' => 100,
        ], $request->rules());
        $this->assertTrue($valid->passes());

        $invalidPerPage = Validator::make(['per_page' => 101], $request->rules());
        $this->assertTrue($invalidPerPage->fails());

        $invalidGenre = Validator::make(['genre_id' => 999999], $request->rules());
        $this->assertTrue($invalidGenre->fails());
    }

    public function test_ap_i作成リクエストの検証(): void
    {
        $genre = Genre::factory()->create();
        $existingBook = Book::factory()->create(['isbn' => '9781111111111']);
        $request = new StoreBookRequest;

        $valid = Validator::make([
            'title' => 'API書籍',
            'author' => '著者名',
            'isbn' => '9781234567890',
            'published_date' => '2025-05-01',
            'url' => 'https://example.com/book',
            'genres' => [$genre->id],
        ], $request->rules());
        $this->assertTrue($valid->passes());

        $invalidDuplicateIsbn = Validator::make([
            'title' => 'API書籍',
            'isbn' => $existingBook->isbn,
            'genres' => [$genre->id],
        ], $request->rules());
        $this->assertTrue($invalidDuplicateIsbn->fails());
    }

    public function test_ap_i更新リクエストのisbn維持と不正値の拒否(): void
    {
        $genre = Genre::factory()->create();
        $bookA = Book::factory()->create(['isbn' => '9781111111111']);
        $bookB = Book::factory()->create(['isbn' => '9782222222222']);

        $request = new UpdateBookRequest;
        $request->setRouteResolver(fn () => new class($bookA)
        {
            public function __construct(private Book $book) {}

            public function parameter($key, $default = null)
            {
                return $this->book;
            }
        });

        $valid = Validator::make([
            'title' => '更新タイトル',
            'author' => '更新著者',
            'isbn' => $bookA->isbn,
            'published_date' => '2025-01-01',
            'genres' => [$genre->id],
        ], $request->rules());
        $this->assertTrue($valid->passes());

        $invalidByOtherIsbn = Validator::make([
            'title' => '更新タイトル',
            'author' => '更新著者',
            'isbn' => $bookB->isbn,
            'published_date' => '2025-01-01',
            'genres' => [$genre->id],
        ], $request->rules());
        $this->assertTrue($invalidByOtherIsbn->fails());

        $invalidByGenre = Validator::make([
            'title' => '更新タイトル',
            'author' => '更新著者',
            'isbn' => $bookA->isbn,
            'published_date' => '2025-01-01',
            'genres' => [999999],
        ], $request->rules());
        $this->assertTrue($invalidByGenre->fails());
    }
}
