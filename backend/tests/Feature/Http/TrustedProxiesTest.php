<?php

namespace Tests\Feature\Http;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    private const EDGE_PROXY_ADDRESS = '172.30.0.2';

    private const VISITOR_ADDRESS = '203.0.113.7';

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/client', fn (Request $request) => [
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
        ]);
    }

    #[Test]
    public function uses_the_visitor_address_forwarded_by_the_edge_proxy(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => self::EDGE_PROXY_ADDRESS])
            ->withHeaders(['X-Forwarded-For' => self::VISITOR_ADDRESS, 'X-Forwarded-Proto' => 'https'])
            ->getJson('/_test/client')
            ->assertExactJson(['ip' => self::VISITOR_ADDRESS, 'secure' => true]);
    }

    #[Test]
    public function ignores_forwarded_headers_sent_from_a_public_address(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.4'])
            ->withHeaders(['X-Forwarded-For' => self::VISITOR_ADDRESS, 'X-Forwarded-Proto' => 'https'])
            ->getJson('/_test/client')
            ->assertExactJson(['ip' => '198.51.100.4', 'secure' => false]);
    }
}
