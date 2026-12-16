<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewLikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_認証ユーザーがレビューにいいねを追加でき_review_likesテーブルにレコードが作成されること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id]);

        $response = $this->actingAs($user)->post("/reviews/{$review->id}/like");

        $response->assertRedirect();
        $this->assertDatabaseHas('review_likes', [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ]);
    }

    public function test_認証ユーザーがレビューのいいねを解除でき_review_likesテーブルからレコードが削除されること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id]);
        $review->likedByUsers()->attach($user->id);

        $response = $this->actingAs($user)->post(route('reviews.like', $review));

        $response->assertRedirect();
        $this->assertDatabaseMissing('review_likes', [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ]);
    }

    public function test_いいねのトグル_追加から解除から追加_が正しく動作すること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id]);

        $this->actingAs($user)->post("/reviews/{$review->id}/like")->assertRedirect();
        $this->assertDatabaseHas('review_likes', [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ]);

        $this->actingAs($user)->post("/reviews/{$review->id}/like")->assertRedirect();
        $this->assertDatabaseMissing('review_likes', [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ]);

        $this->actingAs($user)->post("/reviews/{$review->id}/like")->assertRedirect();
        $this->assertDatabaseHas('review_likes', [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ]);
    }

    public function test_ゲストがいいね操作を行うとログインにリダイレクトされること(): void
    {
        $book = Book::factory()->create();
        $review = Review::factory()->create(['book_id' => $book->id]);

        $addResponse = $this->post("/reviews/{$review->id}/like");
        $addResponse->assertRedirect('/login');

        $removeResponse = $this->post(route('reviews.like', $review));
        $removeResponse->assertRedirect('/login');
    }
}
