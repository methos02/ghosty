<?php

namespace Tests\Feature\Http\Middleware;

use App\Models\User;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VerifyRequestOriginMiddlewareTest extends TestCase
{
    private string $route = '/api/v1/me/notifications/read-all';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('cors.allowed_origins', ['https://ghosty.team']);
        Sanctum::actingAs(User::factory()->create());
    }

    #[Test]
    public function refuses_a_write_from_a_foreign_origin(): void
    {
        $this->withHeader('Origin', 'https://evil.example')
            ->patchJson($this->route)
            ->assertForbidden()
            ->assertJsonPath('message', 'Requête refusée : elle ne provient pas d\'un site autorisé');
    }

    #[Test]
    public function accepts_a_write_from_an_allowed_origin(): void
    {
        $this->withHeader('Origin', 'https://ghosty.team')
            ->patchJson($this->route)
            ->assertOk();
    }

    #[Test]
    public function refuses_a_write_whose_referer_is_foreign_when_the_origin_is_missing(): void
    {
        $this->withHeader('Referer', 'https://evil.example/page')
            ->patchJson($this->route)
            ->assertForbidden();
    }

    #[Test]
    public function accepts_a_write_whose_referer_is_allowed_when_the_origin_is_missing(): void
    {
        $this->withHeader('Referer', 'https://ghosty.team/novels/la-nuit')
            ->patchJson($this->route)
            ->assertOk();
    }

    #[Test]
    public function accepts_a_write_without_origin_nor_referer(): void
    {
        $this->patchJson($this->route)->assertOk();
    }

    #[Test]
    public function refuses_an_opaque_origin(): void
    {
        $this->withHeader('Origin', 'null')
            ->patchJson($this->route)
            ->assertForbidden();
    }

    #[Test]
    public function lets_a_read_from_a_foreign_origin_through(): void
    {
        $this->withHeader('Origin', 'https://evil.example')
            ->getJson('/api/v1/me/notifications')
            ->assertOk();
    }
}
