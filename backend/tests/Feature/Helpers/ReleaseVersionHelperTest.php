<?php

namespace Tests\Unit\Helpers;

use App\Helpers\ReleaseVersionHelper;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReleaseVersionHelperTest extends TestCase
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
    public function reads_the_deployed_version_without_its_trailing_newline(): void
    {
        file_put_contents($this->versionFile, "1.4.0-main.abc1234\n");

        $this->assertSame('1.4.0-main.abc1234', ReleaseVersionHelper::current());
    }

    #[Test]
    public function has_no_version_when_nothing_was_deployed(): void
    {
        $this->assertNull(ReleaseVersionHelper::current());
    }

    #[Test]
    public function has_no_version_when_the_file_is_empty(): void
    {
        file_put_contents($this->versionFile, "\n");

        $this->assertNull(ReleaseVersionHelper::current());
    }
}
