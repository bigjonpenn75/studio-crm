<?php

namespace Tests;

use App\Models\Artist;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); // tests do not need the built assets
        Setting::flush();
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create(['email' => 'admin@example.test']);
    }

    protected function frontDesk(): User
    {
        return User::factory()->create(['email' => 'desk@example.test']);
    }

    /** An artist login with a linked artist profile working Tue–Sat 10:00–18:00. */
    protected function artistUser(): User
    {
        $user = User::factory()->artist()->create(['email' => 'artist@example.test']);
        Artist::factory()->working()->create(['user_id' => $user->id, 'name' => 'Alex Ink']);

        return $user;
    }
}
