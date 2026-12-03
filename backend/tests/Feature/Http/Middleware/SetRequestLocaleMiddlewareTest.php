<?php

namespace Tests\Feature\Http\Middleware;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SetRequestLocaleMiddlewareTest extends TestCase
{
    private string $route = '/api/v1/auth/login';

    /** @var array<string, string> */
    private array $credentials = [
        'identifier' => 'nobody@example.com',
        'password' => 'wrong-password',
    ];

    #[Test]
    public function answers_in_dutch_when_the_browser_prefers_dutch(): void
    {
        $response = $this->withHeader('Accept-Language', 'nl-BE,nl;q=0.9,fr;q=0.8')->postJson($this->route, $this->credentials);

        $response->assertJsonPath('errors.identifier.0', 'Gebruikersnaam, e-mailadres of wachtwoord onjuist');
    }

    #[Test]
    public function answers_in_french_without_any_language_preference(): void
    {
        $response = $this->postJson($this->route, $this->credentials);

        $response->assertJsonPath('errors.identifier.0', 'Pseudo, e-mail ou mot de passe incorrect');
    }

    #[Test]
    public function answers_in_french_when_the_preferred_language_is_not_offered(): void
    {
        $response = $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')->postJson($this->route, $this->credentials);

        $response->assertJsonPath('errors.identifier.0', 'Pseudo, e-mail ou mot de passe incorrect');
    }
}
