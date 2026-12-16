<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_書籍一覧ページ_books_が正常に表示されること(): void
    {
        $genre = Genre::factory()->create(['name' => '小説']);
        $books = Book::factory()->count(15)->create();

        foreach ($books as $book) {
            $book->genres()->attach($genre->id);
        }

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('小説');
    }

    public function test_認証ユーザーのみが書籍登録フォーム_books_create_を表示でき_ゲストはログインにリダイレクトされること(): void
    {
        $guestResponse = $this->get('/books/create');
        $guestResponse->assertRedirect('/login');

        $user = User::factory()->create();
        $authResponse = $this->actingAs($user)->get('/books/create');
        $authResponse->assertStatus(200);
    }
}
