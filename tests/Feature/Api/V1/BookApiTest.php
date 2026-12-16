<?php

namespace Tests\Feature\Api\V1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ge_t_api_v1_books_および_books_book_が正しい_jso_n_data_meta_を返すこと(): void
    {
        $genre = Genre::factory()->create(['name' => '小説']);
        $book = Book::factory()->create(['title' => 'APIテスト書籍']);
        $book->genres()->attach($genre->id);

        $indexResponse = $this->getJson('/api/v1/books');
        $indexResponse->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'meta',
            ])
            ->assertJsonFragment(['title' => 'APIテスト書籍']);

        $showResponse = $this->getJson("/api/v1/books/{$book->id}");
        $showResponse->assertStatus(200)
            ->assertJsonStructure([
                'data',
            ])
            ->assertJsonFragment(['title' => 'APIテスト書籍']);
    }

    public function test_存在しない_i_dで404とエラー_jso_nを返すこと(): void
    {
        $response = $this->getJson('/api/v1/books/999999');

        $response->assertStatus(404)
            ->assertJsonStructure(['message']);
    }

    public function test_pos_t_api_v1_books_で正常データを送信したとき201が返り_booksとbook_genreに作成されること(): void
    {
        $user = User::factory()->create();
        $genres = Genre::factory()->count(2)->create();

        $response = $this->actingAs($user)->postJson('/api/v1/books', [
            'title' => 'API新規書籍',
            'author' => '著者名',
            'isbn' => '9781234567890',
            'published_date' => '2025-01-01',
            'url' => 'https://example.com',
            'genres' => $genres->pluck('id')->all(),
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['title' => 'API新規書籍']);

        $this->assertDatabaseHas('books', [
            'title' => 'API新規書籍',
        ]);

        $book = Book::where('title', 'API新規書籍')->first();
        foreach ($genres as $genre) {
            $this->assertDatabaseHas('book_genre', [
                'book_id' => $book->id,
                'genre_id' => $genre->id,
            ]);
        }
    }

    public function test_pos_t_api_v1_books_でバリデーションエラー時に422とエラーメッセージが返ること(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/books', [
            'title' => '',
            'isbn' => '123',
            'genres' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'isbn', 'genres']);
    }

    public function test_pu_t_api_v1_books_book_で正しいデータを送信したとき200が返り_d_bに反映されること(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->create([
            'user_id' => $user->id,
            'title' => '更新前API書籍',
            'isbn' => '9781111111111',
        ]);
        $book->genres()->attach($genre->id);

        $response = $this->actingAs($user)->putJson("/api/v1/books/{$book->id}", [
            'title' => '更新後API書籍',
            'author' => '更新後著者',
            'isbn' => '9781111111111',
            'published_date' => '2025-02-01',
            'url' => 'https://example.com/updated',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonFragment(['title' => '更新後API書籍']);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => '更新後API書籍',
        ]);
    }

    public function test_pu_t_api_v1_books_で存在しない_i_dで404が返ること(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $response = $this->actingAs($user)->putJson('/api/v1/books/999999', [
            'title' => '存在しない書籍',
            'author' => '著者名',
            'isbn' => '9781234567890',
            'published_date' => '2025-01-01',
            'genres' => [$genre->id],
        ]);

        $response->assertStatus(404);
    }

    public function test_delet_e_api_v1_books_book_で書籍を削除したとき204が返り_d_bから削除されること(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->deleteJson("/api/v1/books/{$book->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_delet_e_api_v1_books_で存在しない_i_dで404が返ること(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->deleteJson('/api/v1/books/999999');

        $response->assertStatus(404);
    }
}
