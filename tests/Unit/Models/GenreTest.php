<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_中間テーブルを介して複数の_book_が取得でき_削除時に中間レコードが整理されること(): void
    {
        $genre = Genre::factory()->create();
        $books = Book::factory()->count(2)->create();

        $genre->books()->sync($books->pluck('id'));
        $genre->refresh();

        $this->assertCount(2, $genre->books);
        $this->assertInstanceOf(Book::class, $genre->books->first());
        $this->assertDatabaseHas('book_genre', [
            'genre_id' => $genre->id,
            'book_id' => $books->first()->id,
        ]);

        $genre->delete();

        $this->assertDatabaseMissing('genres', ['id' => $genre->id]);
        $this->assertDatabaseMissing('book_genre', ['genre_id' => $genre->id]);
        $this->assertDatabaseHas('books', ['id' => $books->first()->id]);
    }
}
