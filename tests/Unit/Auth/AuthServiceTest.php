<?php

namespace Tests\Unit\Auth;

use App\Models\User;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authService = new AuthService;
    }

    public function test_attempt_returns_user_and_token_for_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret123')]);

        [$resultUser, $token] = $this->authService->attempt($user->email, 'secret123');

        $this->assertTrue($resultUser->is($user));
        $this->assertNotEmpty($token);
    }

    public function test_attempt_throws_for_wrong_password(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret123')]);

        $this->expectException(ValidationException::class);

        $this->authService->attempt($user->email, 'wrong-password');
    }

    public function test_attempt_throws_for_inactive_account(): void
    {
        $user = User::factory()->inactive()->create(['password' => bcrypt('secret123')]);

        $this->expectException(ValidationException::class);

        $this->authService->attempt($user->email, 'secret123');
    }

    public function test_change_password_revokes_other_tokens_but_keeps_current(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret123')]);
        $currentToken = $user->createToken('current');
        $otherToken = $user->createToken('other');

        $user->withAccessToken($currentToken->accessToken);

        $this->authService->changePassword($user, 'secret123', 'newpassword123');

        $this->assertNotNull($user->tokens()->find($currentToken->accessToken->id));
        $this->assertNull($user->tokens()->find($otherToken->accessToken->id));
    }
}
