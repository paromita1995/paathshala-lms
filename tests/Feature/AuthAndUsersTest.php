<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_logout_and_token_flow(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Password123'])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', $user->email)->assertDontSee('password');
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_wrong_password_unknown_and_inactive_accounts_get_the_same_answer(): void
    {
        $user = User::factory()->create();
        $inactive = User::factory()->create(['is_active' => false]);

        $answers = collect([[$user->email, 'nope'], ['nobody@x.test', 'Password123'], [$inactive->email, 'Password123']])
            ->map(fn ($c) => $this->postJson('/api/v1/auth/login', ['email' => $c[0], 'password' => $c[1]])->assertUnprocessable()->getContent());

        $this->assertCount(1, $answers->unique());
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/v1/auth/login', ['email' => 'a@x.test', 'password' => 'x'])->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'a@x.test', 'password' => 'x'])->assertTooManyRequests();
    }

    public function test_deactivation_ends_an_open_session(): void
    {
        $user = User::factory()->create()->fresh();
        $this->actingAs($user)->get('/')->assertOk();
        $user->update(['is_active' => false]);

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_only_administrators_manage_users_and_roles_cannot_be_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $body = ['name' => 'New', 'email' => 'new@x.test', 'timezone' => 'Asia/Kolkata', 'role' => 'admin', 'password' => 'Password123', 'password_confirmation' => 'Password123'];

        foreach ([$student, User::factory()->instructor()->create()] as $user) {
            $this->actingAs($user, 'sanctum')->getJson('/api/v1/users')->assertForbidden();
            $this->actingAs($user, 'sanctum')->postJson('/api/v1/users', $body)->assertForbidden();
            $this->actingAs($user)->get('/users')->assertForbidden();
        }
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/users', $body)->assertCreated();
        $this->putJson("/api/v1/users/{$student->id}", $body)->assertUnprocessable()->assertJsonValidationErrors('role');
    }
}
