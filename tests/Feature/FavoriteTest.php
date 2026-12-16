<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_認証ユーザーがお気に入りを追加でき_favoritesテーブルにレコードが作成されること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $response = $this->actingAs($user)->post(route('favorites.toggle', $book));

        $response->assertRedirect();
        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_認証ユーザーがお気に入りを解除でき_favoritesテーブルからレコードが削除されること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $user->favoriteBooks()->attach($book->id);

        $response = $this->actingAs($user)->post(route('favorites.toggle', $book));

        $response->assertRedirect();
        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_お気に入りのトグル_追加から解除から追加_が正しく動作すること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)->post(route('favorites.toggle', $book))->assertRedirect();
        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $this->actingAs($user)->post(route('favorites.toggle', $book))->assertRedirect();
        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $this->actingAs($user)->post(route('favorites.toggle', $book))->assertRedirect();
        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_お気に入り一覧ページが正常に表示されること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['title' => 'お気に入り書籍タイトル']);
        $user->favoriteBooks()->attach($book->id);

        $response = $this->actingAs($user)->get('/favorites');

        $response->assertStatus(200);
        $response->assertSee('お気に入り書籍タイトル');
    }

    public function test_ゲストがお気に入り操作を行うとログインにリダイレクトされること(): void
    {
        $book = Book::factory()->create();

        $addResponse = $this->post(route('favorites.toggle', $book));
        $addResponse->assertRedirect('/login');

        $removeResponse = $this->post(route('favorites.toggle', $book));
        $removeResponse->assertRedirect('/login');

        $listResponse = $this->get('/favorites');
        $listResponse->assertRedirect('/login');
    }
}
