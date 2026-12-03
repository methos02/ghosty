<?php

namespace Tests\Feature\Api\V1\AccountController;

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Requests\UpdateLocaleRequest;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccountControllerUpdateLocaleTest extends TestCase
{
    private string $route = '/api/v1/me/account/locale';

    private User $user;

    /** @var array<string, mixed> */
    protected array $datas = [
        'locale' => 'nl',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    #[Test]
    public function uses_the_form_request(): void
    {
        $this->assertTrue($this->hasFormRequest(AccountController::class, 'updateLocale', UpdateLocaleRequest::class));
    }

    #[Test]
    public function has_middleware(): void
    {
        $route = Route::getRoutes()->getByAction(AccountController::class.'@updateLocale');
        $this->assertNotNull($route);

        $this->assertEqualsCanonicalizing(['api', 'auth:sanctum', 'throttle:account'], $route->gatherMiddleware());
    }

    #[Test]
    public function requires_authentication(): void
    {
        $this->putJson($this->route, $this->getDatas())->assertUnauthorized();
    }

    #[Test]
    public function stores_the_preferred_locale(): void
    {
        $this->actingAs($this->user)
            ->putJson($this->route, $this->getDatas())
            ->assertNoContent();

        $this->assertSame('nl', $this->user->refresh()->preferredLocale());
    }

    #[Test]
    public function rejects_a_locale_that_is_not_offered(): void
    {
        $this->actingAs($this->user)
            ->putJson($this->route, $this->getDatas(['locale' => 'de']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['locale' => 'Cette langue n\'est pas proposée']);

        $this->assertSame('fr', $this->user->refresh()->preferredLocale());
    }
}
