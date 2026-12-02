<?php

namespace Tests\Feature\Http\Middleware;

use App\Helpers\DevAccessPassHelper;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DevAccessGateMiddlewareTest extends TestCase
{
    /** @var array<string, mixed> */
    protected array $datas = [
        'username' => 'newcomer',
        'email' => 'newcomer@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    /** @var array<string, string> */
    private array $credentials = [
        'identifier' => 'john@example.com',
        'password' => 'password123',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('ghosty.access.admins_only', true);
    }

    #[Test]
    public function lets_a_guest_read_the_api_without_any_pass_when_the_restriction_is_off(): void
    {
        Config::set('ghosty.access.admins_only', false);

        $response = $this->getJson('/api/v1/genres');

        $response->assertOk();
        $response->assertCookieMissing('ghosty_dev_access');
    }

    #[Test]
    public function rejects_a_guest_without_the_dev_pass(): void
    {
        $this->getJson('/api/v1/genres')
            ->assertForbidden()
            ->assertJsonPath('message', __('security.admins_only'));
    }

    #[Test]
    public function rejects_a_signed_in_reader_without_the_dev_pass(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->getJson('/api/v1/genres')->assertForbidden();
    }

    #[Test]
    public function lets_a_guest_holding_the_dev_pass_through(): void
    {
        $this->withCredentials()
            ->withUnencryptedCookie('ghosty_dev_access', (string) DevAccessPassHelper::make()->getValue())
            ->getJson('/api/v1/genres')
            ->assertOk();
    }

    #[Test]
    public function lets_a_signed_in_reader_holding_the_dev_pass_through(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->withCredentials()
            ->withUnencryptedCookie('ghosty_dev_access', (string) DevAccessPassHelper::make()->getValue())
            ->getJson('/api/v1/genres')
            ->assertOk();
    }

    #[Test]
    public function renews_the_dev_pass_on_every_request_so_it_only_expires_after_inactivity(): void
    {
        $this->freezeTime();

        $response = $this->withCredentials()
            ->withUnencryptedCookie('ghosty_dev_access', (string) DevAccessPassHelper::make()->getValue())
            ->getJson('/api/v1/genres');

        $renewedPass = $response->getCookie('ghosty_dev_access', false);
        $this->assertNotNull($renewedPass);
        $this->assertSame(now()->addMinutes(15)->timestamp, $renewedPass->getExpiresTime());
    }

    #[Test]
    public function rejects_an_expired_dev_pass(): void
    {
        $expiredPass = Crypt::encryptString((string) now()->subMinute()->timestamp);

        $this->withCredentials()
            ->withUnencryptedCookie('ghosty_dev_access', $expiredPass)
            ->getJson('/api/v1/genres')
            ->assertForbidden();
    }

    #[Test]
    public function rejects_a_forged_dev_pass(): void
    {
        $this->withCredentials()
            ->withUnencryptedCookie('ghosty_dev_access', '1')
            ->getJson('/api/v1/genres')
            ->assertForbidden();
    }

    #[Test]
    public function rejects_a_guest_registration_without_the_dev_pass(): void
    {
        $this->postJson('/api/v1/auth/register', $this->getDatas())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => $this->datas['email']]);
    }

    #[Test]
    public function lets_a_guest_holding_the_dev_pass_register(): void
    {
        $this->withCredentials()
            ->withUnencryptedCookie('ghosty_dev_access', (string) DevAccessPassHelper::make()->getValue())
            ->postJson('/api/v1/auth/register', $this->getDatas())
            ->assertCreated();

        $this->assertDatabaseHas('users', ['email' => $this->datas['email']]);
    }

    #[Test]
    public function rejects_the_login_of_a_non_admin_without_the_dev_pass(): void
    {
        User::factory()->moderator()->create(['email' => 'john@example.com', 'password' => 'password123']);

        $response = $this->postJson('/api/v1/auth/login', $this->credentials);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['identifier' => __('security.admins_only')]);
        $response->assertCookieMissing('ghosty_token');
        $response->assertCookieMissing('ghosty_dev_access');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    #[Test]
    public function hands_the_dev_pass_to_an_admin_who_logs_in(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'john@example.com', 'password' => 'password123']);

        $response = $this->postJson('/api/v1/auth/login', $this->credentials);

        $response->assertOk();
        $response->assertJsonPath('user.id', $admin->id);
        $pass = $response->getCookie('ghosty_dev_access', false);
        $this->assertNotNull($pass);
        $this->assertTrue($pass->isHttpOnly());
    }

    #[Test]
    public function hands_no_dev_pass_to_an_admin_whose_password_is_wrong(): void
    {
        User::factory()->admin()->create(['email' => 'john@example.com', 'password' => 'password123']);

        $response = $this->postJson('/api/v1/auth/login', [...$this->credentials, 'password' => 'wrong-password']);

        $response->assertStatus(422);
        $response->assertCookieMissing('ghosty_dev_access');
    }

    #[Test]
    public function logs_in_a_non_admin_holding_the_dev_pass(): void
    {
        $reader = User::factory()->create(['email' => 'john@example.com', 'password' => 'password123']);

        $response = $this->withCredentials()
            ->withUnencryptedCookie('ghosty_dev_access', (string) DevAccessPassHelper::make()->getValue())
            ->postJson('/api/v1/auth/login', $this->credentials);

        $response->assertOk();
        $response->assertJsonPath('user.id', $reader->id);
    }

    #[Test]
    public function lets_a_signed_in_reader_log_out_without_the_dev_pass(): void
    {
        $token = User::factory()->create()->createToken('auth-token')->plainTextToken;

        $this->withCredentials()
            ->withUnencryptedCookie('ghosty_token', $token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }

    #[Test]
    public function keeps_the_dev_pass_on_logout_so_the_visitor_stays_on_the_dev_as_a_guest(): void
    {
        $token = User::factory()->admin()->create()->createToken('auth-token')->plainTextToken;

        $response = $this->withCredentials()
            ->withUnencryptedCookie('ghosty_token', $token)
            ->withUnencryptedCookie('ghosty_dev_access', (string) DevAccessPassHelper::make()->getValue())
            ->postJson('/api/v1/auth/logout');

        $response->assertOk();
        $response->assertCookieMissing('ghosty_dev_access');
    }
}
