<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_書籍詳細ページ_books_book_が正常に表示され_書籍タイトルが画面に含まれること(): void
    {
        $book = Book::factory()->create(['title' => 'テスト書籍タイトル']);

        $response = $this->get("/books/{$book->id}");

        $response->assertStatus(200);
        $response->assertSee('テスト書籍タイトル');
    }

    public function test_認証ユーザーが書籍を登録でき_ジャンルがbook_genreテーブルに紐付けられること(): void
    {
        $user = User::factory()->create();
        $genres = Genre::factory()->count(2)->create();

        $response = $this->actingAs($user)->post('/books', [
            'title' => '新規登録書籍',
            'author' => '著者名',
            'isbn' => '9781234567890',
            'published_date' => '2025-01-01',
            'url' => 'https://example.com',
            'genres' => $genres->pluck('id')->all(),
        ]);

        $this->assertDatabaseHas('books', [
            'title' => '新規登録書籍',
            'user_id' => $user->id,
        ]);

        $book = Book::where('title', '新規登録書籍')->first();
        $response->assertRedirect("/books/{$book->id}");

        foreach ($genres as $genre) {
            $this->assertDatabaseHas('book_genre', [
                'book_id' => $book->id,
                'genre_id' => $genre->id,
            ]);
        }
    }

    public function test_書籍登録のバリデーションエラー時は適切にエラーが返されること(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/books', [
            'title' => '',
            'isbn' => '123',
            'genres' => [],
        ]);

        $response->assertSessionHasErrors(['title', 'isbn', 'genres']);
    }

    public function test_書籍所有者のみが編集でき_ジャンルの同期_sync_が正しく動作すること(): void
    {
        $owner = User::factory()->create();
        $oldGenre = Genre::factory()->create();
        $newGenres = Genre::factory()->count(2)->create();

        $book = Book::factory()->create([
            'user_id' => $owner->id,
            'title' => '編集前タイトル',
            'isbn' => '9781111111111',
        ]);
        $book->genres()->attach($oldGenre->id);

        $response = $this->actingAs($owner)->put("/books/{$book->id}", [
            'title' => '編集後タイトル',
            'author' => '更新後著者名',
            'isbn' => '9781111111111',
            'published_date' => '2025-01-02',
            'url' => 'https://example.com/updated',
            'genres' => $newGenres->pluck('id')->all(),
        ]);

        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '編集後タイトル',
        ]);
        $this->assertDatabaseMissing('book_genre', [
            'book_id' => $book->id,
            'genre_id' => $oldGenre->id,
        ]);
        foreach ($newGenres as $genre) {
            $this->assertDatabaseHas('book_genre', [
                'book_id' => $book->id,
                'genre_id' => $genre->id,
            ]);
        }
    }

    public function test_書籍編集で他ユーザーがアクセスした場合は403_forbiddenとなること(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);

        $editPageResponse = $this->actingAs($otherUser)->get("/books/{$book->id}/edit");
        $editPageResponse->assertStatus(403);

        $updateResponse = $this->actingAs($otherUser)->put("/books/{$book->id}", [
            'title' => '不正更新',
            'author' => '著者名',
            'isbn' => $book->isbn,
            'published_date' => '2025-01-01',
            'genres' => [$genre->id],
        ]);
        $updateResponse->assertStatus(403);
    }

    public function test_書籍所有者のみが削除でき_削除後に書籍一覧にリダイレクトされ_d_bから削除されること(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($owner)->delete("/books/{$book->id}");

        $response->assertRedirect('/');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_書籍削除で他ユーザーがアクセスした場合は403_forbiddenとなること(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($otherUser)->delete("/books/{$book->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}
