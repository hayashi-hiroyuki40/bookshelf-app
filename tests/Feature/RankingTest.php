<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ランキングページ_ranking_が正常に表示され_レビューのある書籍タイトルが含まれること(): void
    {
        $reviewedBook = Book::factory()->create(['title' => '高評価の本']);
        Book::factory()->create(['title' => 'レビューなしの本']);
        Review::factory()->create([
            'book_id' => $reviewedBook->id,
            'rating' => 5,
        ]);

        $response = $this->get('/ranking');

        $response->assertStatus(200);
        $response->assertSee('高評価の本');
    }

    public function test_書籍が平均評価の降順で正しく並ぶこと(): void
    {
        $lowBook = Book::factory()->create(['title' => '平均2点の本']);
        $highBook = Book::factory()->create(['title' => '平均4.5点の本']);
        $midBook = Book::factory()->create(['title' => '平均3点の本']);

        Review::factory()->create(['book_id' => $lowBook->id, 'rating' => 2]);
        Review::factory()->create(['book_id' => $highBook->id, 'rating' => 5]);
        Review::factory()->create(['book_id' => $highBook->id, 'rating' => 4]);
        Review::factory()->create(['book_id' => $midBook->id, 'rating' => 3]);

        $response = $this->get('/ranking');

        $response->assertStatus(200);
        $response->assertSeeInOrder([
            '平均4.5点の本',
            '平均3点の本',
            '平均2点の本',
        ]);
    }
}
