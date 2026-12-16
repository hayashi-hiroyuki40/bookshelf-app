<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_1つの_user_から_登録した_book_と投稿した_review_has_many_が取得できること(): void
    {
        $user = User::factory()->create();
        $books = Book::factory()->count(2)->create(['user_id' => $user->id]);
        $reviews = Review::factory()->count(3)->create(['user_id' => $user->id]);

        $this->assertCount(2, $user->books);
        $this->assertInstanceOf(Book::class, $user->books->first());

        $this->assertCount(3, $user->reviews);
        $this->assertInstanceOf(Review::class, $user->reviews->first());
    }

    public function test_favorite_books_と_liked_reviews_が_sync_等で管理でき_削除時に外部キー制約通りに処理されること(): void
    {
        $user = User::factory()->create();
        $favoriteBooks = Book::factory()->count(2)->create();
        $likedReviews = Review::factory()->count(2)->create();

        $user->favoriteBooks()->sync($favoriteBooks->pluck('id'));
        $user->likedReviews()->sync($likedReviews->pluck('id'));
        $user->refresh();

        $this->assertCount(2, $user->favoriteBooks);
        $this->assertCount(2, $user->likedReviews);

        $user->delete();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('review_likes', ['user_id' => $user->id]);
    }
}
