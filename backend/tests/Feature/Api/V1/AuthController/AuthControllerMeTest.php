<?php

namespace Tests\Feature\Api\V1\AuthController;

use App\Http\Controllers\Api\V1\AuthController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthControllerMeTest extends TestCase
{
    private string $route = '/api/v1/auth/me';

    #[Test]
    public function has_middleware(): void
    {
        $route = Route::getRoutes()->getByAction(AuthController::class.'@me');
        $this->assertNotNull($route);

        $this->assertEqualsCanonicalizing(['api', 'auth:sanctum'], $route->gatherMiddleware());
    }

    #[Test]
    public function requires_authentication(): void
    {
        $this->getJson($this->route)->assertUnauthorized();
    }

    #[Test]
    public function expires_the_auth_cookies_of_a_session_that_no_longer_exists(): void
    {
        $response = $this->withCredentials()
            ->withUnencryptedCookie('ghosty_token', 'revoked-token')
            ->withUnencryptedCookie('ghosty_session', '1')
            ->getJson($this->route);

        $response->assertUnauthorized();
        $response->assertCookieExpired('ghosty_token');
        $response->assertCookieExpired('ghosty_session');
    }

    #[Test]
    public function sets_no_cookie_for_a_visitor_who_never_signed_in(): void
    {
        $response = $this->getJson($this->route);

        $response->assertUnauthorized();
        $response->assertCookieMissing('ghosty_token');
        $response->assertCookieMissing('ghosty_session');
    }

    #[Test]
    public function rejects_a_valid_token_sent_as_a_bearer_header(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth-token')->plainTextToken;

        $this->withToken($token)->getJson($this->route)->assertUnauthorized();
    }

    #[Test]
    public function accepts_a_token_cookie_within_its_lifetime(): void
    {
        $token = User::factory()->create()->createToken('auth-token');
        $token->accessToken->forceFill(['created_at' => now()->subDays(29)])->save();

        $this->withCredentials()
            ->withUnencryptedCookie('ghosty_token', $token->plainTextToken)
            ->getJson($this->route)
            ->assertOk();
    }

    #[Test]
    public function rejects_a_token_cookie_older_than_its_lifetime(): void
    {
        $token = User::factory()->create()->createToken('auth-token');
        $token->accessToken->forceFill(['created_at' => now()->subDays(31)])->save();

        $this->withCredentials()
            ->withUnencryptedCookie('ghosty_token', $token->plainTextToken)
            ->getJson($this->route)
            ->assertUnauthorized();
    }

    #[Test]
    public function returns_authenticated_user(): void
    {
        $user = User::factory()->create(['username' => 'JohnDoe', 'slug' => 'joh123', 'email' => 'john@example.com']);
        Sanctum::actingAs($user);

        $response = $this->getJson($this->route);

        $response->assertOk();
        $response->assertJsonPath('user.id', $user->id);
        $response->assertJsonPath('user.username', 'JohnDoe');
        $response->assertJsonPath('user.slug', 'joh123');
        $response->assertJsonPath('user.profile_slug', 'joh123-johndoe');
        $response->assertJsonPath('user.is_deleted', false);
        $response->assertJsonPath('user.avatar_url', null);
        $response->assertJsonPath('user.email', 'john@example.com');
        $response->assertJsonMissingPath('user.password');
    }
}
