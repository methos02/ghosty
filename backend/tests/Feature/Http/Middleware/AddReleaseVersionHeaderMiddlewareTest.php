<?php

namespace Tests\Feature\Http\Middleware;

use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AddReleaseVersionHeaderMiddlewareTest extends TestCase
{
    private string $versionFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->versionFile = sys_get_temp_dir().'/ghosty-release-'.uniqid();
        Config::set('ghosty.release.version_file', $this->versionFile);
    }

    protected function tearDown(): void
    {
        if (is_file($this->versionFile)) {
            unlink($this->versionFile);
        }

        parent::tearDown();
    }

    #[Test]
    public function announces_the_deployed_version_on_every_api_response(): void
    {
        file_put_contents($this->versionFile, '1.4.0');

        $this->getJson('/api/v1/genres')
            ->assertOk()
            ->assertHeader('X-App-Version', '1.4.0');
    }

    #[Test]
    public function announces_nothing_when_no_version_was_deployed(): void
    {
        $this->getJson('/api/v1/genres')
            ->assertOk()
            ->assertHeaderMissing('X-App-Version');
    }

    #[Test]
    public function lets_the_browser_read_the_version_across_origins(): void
    {
        $this->assertContains('X-App-Version', Config::array('cors.exposed_headers'));
    }
}
