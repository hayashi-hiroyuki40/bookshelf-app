<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    public function test_ジャンル一覧ページが正常に表示されること(): void
    {
        $user = User::factory()->create();
        Genre::factory()->create(['name' => '小説']);
        Genre::factory()->create(['name' => '技術書']);

        $response = $this->actingAs($user)->get('/genres');

        $response->assertStatus(200);
        $response->assertSee('小説');
        $response->assertSee('技術書');
    }

    public function test_認証ユーザーがジャンル登録フォーム_genres_create_を表示できること(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/genres/create');

        $response->assertStatus(200);
    }

    public function test_認証ユーザーがジャンルを作成でき_genresテーブルにレコードが作成されること(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/genres', [
            'name' => 'ミステリー',
        ]);

        $response->assertRedirect('/genres');
        $this->assertDatabaseHas('genres', [
            'name' => 'ミステリー',
        ]);
    }

    public function test_ジャンル登録のバリデーションエラー時は適切にエラーが返されること(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/genres', [
            'name' => '',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_ジャンル詳細ページ_genres_genre_でジャンルに紐づく書籍タイトルが表示されること(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => 'ファンタジー']);
        $book = Book::factory()->create(['title' => '異世界']);
        $genre->books()->attach($book->id);

        $response = $this->actingAs($user)->get("/genres/{$genre->id}");

        $response->assertStatus(200);
        $response->assertSee('異世界');
    }

    public function test_認証ユーザーがジャンル名を更新でき_genresテーブルのレコードが更新されること_編集フォームが表示できること(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '更新前ジャンル']);

        $editResponse = $this->actingAs($user)->get("/genres/{$genre->id}/edit");
        $editResponse->assertStatus(200);

        $updateResponse = $this->actingAs($user)->put("/genres/{$genre->id}", [
            'name' => '更新後ジャンル',
        ]);
        $updateResponse->assertRedirect('/genres');
        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
            'name' => '更新後ジャンル',
        ]);
    }

    public function test_書籍が紐付いているジャンルは削除できず_エラーメッセージが表示されること(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '紐付きありジャンル']);
        $book = Book::factory()->create();
        $genre->books()->attach($book->id);

        $response = $this->actingAs($user)->delete("/genres/{$genre->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('genres', [
            'id' => $genre->id,
        ]);
    }

    public function test_紐付きがないジャンルは正常に削除できること(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create(['name' => '紐付きなしジャンル']);

        $response = $this->actingAs($user)->delete("/genres/{$genre->id}");

        $response->assertRedirect('/genres');
        $this->assertDatabaseMissing('genres', [
            'id' => $genre->id,
        ]);
    }
}
