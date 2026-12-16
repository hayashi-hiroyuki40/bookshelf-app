<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_認証ユーザーがレビューを投稿でき_reviewsテーブルにレコードが作成されること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post("/books/{$book->id}/reviews", [
            'rating' => 5,
            'comment' => 'とても読みやすかったです。',
        ]);

        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'rating' => 5,
            'comment' => 'とても読みやすかったです。',
        ]);
    }

    public function test_ゲストがレビュー投稿しようとするとログインにリダイレクトされること(): void
    {
        $book = Book::factory()->create();

        $response = $this->post("/books/{$book->id}/reviews", [
            'rating' => 4,
            'comment' => 'ゲスト投稿テスト',
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_レビュー投稿でratingのバリデーション_1から5の範囲_が動作すること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $lowResponse = $this->actingAs($user)->post("/books/{$book->id}/reviews", [
            'rating' => 0,
            'comment' => '範囲外（下限）',
        ]);
        $lowResponse->assertSessionHasErrors('rating');

        $highResponse = $this->actingAs($user)->post("/books/{$book->id}/reviews", [
            'rating' => 6,
            'comment' => '範囲外（上限）',
        ]);
        $highResponse->assertSessionHasErrors('rating');

        $validResponse = $this->actingAs($user)->post("/books/{$book->id}/reviews", [
            'rating' => 3,
            'comment' => '範囲内',
        ]);
        $validResponse->assertSessionHasNoErrors();
    }

    public function test_レビュー投稿者のみが編集フォームを表示_更新できること(): void
    {
        $author = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $author->id,
            'book_id' => $book->id,
            'rating' => 2,
            'comment' => '編集前のコメント',
        ]);

        $editResponse = $this->actingAs($author)->get("/reviews/{$review->id}/edit");
        $editResponse->assertStatus(200);

        $updateResponse = $this->actingAs($author)->put("/reviews/{$review->id}", [
            'rating' => 5,
            'comment' => '編集後のコメント',
        ]);
        $updateResponse->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => '編集後のコメント',
        ]);
    }

    public function test_レビュー編集で他ユーザーがアクセスした場合は403_forbiddenとなること(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $author->id,
            'book_id' => $book->id,
            'rating' => 3,
            'comment' => '元のコメント',
        ]);

        $editResponse = $this->actingAs($otherUser)->get("/reviews/{$review->id}/edit");
        $editResponse->assertStatus(403);

        $updateResponse = $this->actingAs($otherUser)->put("/reviews/{$review->id}", [
            'rating' => 1,
            'comment' => '不正な更新',
        ]);
        $updateResponse->assertStatus(403);
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 3,
            'comment' => '元のコメント',
        ]);
    }

    public function test_レビュー投稿者のみが削除でき_削除後にレビューが消えること(): void
    {
        $author = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $author->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($author)->delete("/reviews/{$review->id}");

        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_レビュー削除で他ユーザーがアクセスした場合は403_forbiddenとなり削除されないこと(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->create([
            'user_id' => $author->id,
            'book_id' => $book->id,
        ]);

        $response = $this->actingAs($otherUser)->delete("/reviews/{$review->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }
}
