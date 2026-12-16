<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_から投稿者_user_belongs_to_が取得できること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($book->user->is($user));
    }

    public function test_book_が複数の_genre_と多対多で紐づき_sync_と中間タイムスタンプが機能すること(): void
    {
        $book = Book::factory()->create();
        $genres = Genre::factory()->count(2)->create();

        $book->genres()->sync($genres->pluck('id'));

        $this->assertCount(2, $book->genres);
        $this->assertNotNull($book->genres->first()->pivot->created_at);
        $this->assertNotNull($book->genres->first()->pivot->updated_at);
    }

    public function test_1つの_book_から_紐づく複数の_review_has_many_が取得できること(): void
    {
        $book = Book::factory()->create();
        Review::factory()->count(3)->create(['book_id' => $book->id]);

        $this->assertCount(3, $book->reviews);
    }

    public function test_book_をお気に入り登録した複数の_user_が取得でき_中間タイムスタンプが記録されること(): void
    {
        $book = Book::factory()->create();
        $users = User::factory()->count(2)->create();

        $book->favoritedByUsers()->sync($users->pluck('id'));

        $this->assertCount(2, $book->favoritedByUsers);
        $this->assertNotNull($book->favoritedByUsers->first()->pivot->created_at);
        $this->assertNotNull($book->favoritedByUsers->first()->pivot->updated_at);
    }

    public function test_book_削除時に紐づく_review_や中間テーブルが制約通りに処理されること(): void
    {
        $book = Book::factory()->create();
        $genre = Genre::factory()->create();
        $user = User::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id]);

        $book->genres()->attach($genre->id);
        $book->favoritedByUsers()->attach($user->id);

        $book->delete();

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('favorites', ['book_id' => $book->id]);
    }
}
