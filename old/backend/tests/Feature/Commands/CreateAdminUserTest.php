<?php

namespace Tests\Feature\Commands;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class CreateAdminUserTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_can_create_admin_user()
    {
        $email = $this->faker->email;
        $password = 'password123';

        $this->artisan('admin:create', [
            'email' => $email,
            'password' => $password,
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'role' => 'admin',
        ]);
    }

    public function test_validates_email_format()
    {
        $this->artisan('admin:create', [
            'email' => 'invalid-email',
            'password' => 'password123',
        ])->assertFailed();
    }

    public function test_validates_password_length()
    {
        $this->artisan('admin:create', [
            'email' => $this->faker->email,
            'password' => 'short',
        ])->assertFailed();
    }

    public function test_validates_unique_email()
    {
        $email = $this->faker->email;
        User::factory()->create(['email' => $email]);

        $this->artisan('admin:create', [
            'email' => $email,
            'password' => 'password123',
        ])->assertFailed();
    }
} 