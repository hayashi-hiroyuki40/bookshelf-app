<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_認証済みユーザーがログインページにアクセスした場合_ホームにリダイレクトされること(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/');
    }

    public function test_ゲストはログインページにアクセス可能であること(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }
}
