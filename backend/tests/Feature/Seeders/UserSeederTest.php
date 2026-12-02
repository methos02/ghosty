<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    #[Test]
    public function gives_the_admin_account_the_configured_password(): void
    {
        Config::set('ghosty.seed.admin_password', 'dev-secret');

        $this->seed(UserSeeder::class);

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->assertTrue(Hash::check('dev-secret', $admin->password));
    }

    #[Test]
    public function gives_the_other_demo_accounts_the_shared_demo_password(): void
    {
        Config::set('ghosty.seed.admin_password', 'dev-secret');

        $this->seed(UserSeeder::class);

        $author = User::query()->where('username', 'auteur1')->firstOrFail();
        $this->assertTrue(Hash::check('password', $author->password));
    }
}
