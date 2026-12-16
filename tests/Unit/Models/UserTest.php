<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_から投稿者_user_と対象書籍_book_が取得できること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $this->assertInstanceOf(User::class, $review->user);
        $this->assertEquals($user->id, $review->user->id);

        $this->assertInstanceOf(Book::class, $review->book);
        $this->assertEquals($book->id, $review->book->id);
    }

    public function test_liked_by_users_が取得でき_削除時に中間レコードが整理されること(): void
    {
        $review = Review::factory()->create();
        $likedUsers = User::factory()->count(2)->create();

        $review->likedByUsers()->sync($likedUsers->pluck('id'));
        $review->refresh();

        $this->assertCount(2, $review->likedByUsers);
        $this->assertInstanceOf(User::class, $review->likedByUsers->first());
        $this->assertDatabaseHas('review_likes', [
            'review_id' => $review->id,
            'user_id' => $likedUsers->first()->id,
        ]);

        $review->delete();

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseMissing('review_likes', ['review_id' => $review->id]);
    }
}
