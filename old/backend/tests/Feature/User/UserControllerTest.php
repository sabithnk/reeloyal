<?php

namespace Tests\Feature\User;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class UserControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_user_can_get_profile()
    {
        $response = $this->actingAsUser()
            ->getJson('/api/users/profile');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'phone',
                    'address',
                    'city',
                    'state',
                    'country',
                    'postal_code',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_user_can_update_profile()
    {
        $updateData = [
            'name' => $this->faker->name,
            'phone' => $this->faker->phoneNumber,
            'address' => $this->faker->address,
            'city' => $this->faker->city,
            'state' => $this->faker->state,
            'country' => $this->faker->country,
            'postal_code' => $this->faker->postcode,
        ];

        $response = $this->actingAsUser()
            ->putJson('/api/users/profile', $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'phone',
                    'address',
                    'city',
                    'state',
                    'country',
                    'postal_code',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'name' => $updateData['name'],
            'phone' => $updateData['phone'],
            'address' => $updateData['address'],
            'city' => $updateData['city'],
            'state' => $updateData['state'],
            'country' => $updateData['country'],
            'postal_code' => $updateData['postal_code'],
        ]);
    }

    public function test_user_cannot_update_email()
    {
        $updateData = [
            'email' => $this->faker->unique()->safeEmail,
        ];

        $response = $this->actingAsUser()
            ->putJson('/api/users/profile', $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_change_password()
    {
        $user = User::factory()->create([
            'password' => Hash::make('old_password'),
        ]);

        $response = $this->actingAsUser($user)
            ->postJson('/api/users/change-password', [
                'current_password' => 'old_password',
                'new_password' => 'new_password',
                'new_password_confirmation' => 'new_password',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Password changed successfully',
            ]);

        // Verify new password works
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'new_password',
        ]);

        $loginResponse->assertStatus(200);
    }

    public function test_user_cannot_change_password_with_invalid_current_password()
    {
        $user = User::factory()->create([
            'password' => Hash::make('old_password'),
        ]);

        $response = $this->actingAsUser($user)
            ->postJson('/api/users/change-password', [
                'current_password' => 'wrong_password',
                'new_password' => 'new_password',
                'new_password_confirmation' => 'new_password',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);
    }

    public function test_user_can_upload_profile_picture()
    {
        $response = $this->actingAsUser()
            ->postJson('/api/users/profile-picture', [
                'profile_picture' => $this->faker->imageUrl(),
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'profile_picture_url',
                ],
            ]);
    }

    public function test_user_can_delete_account()
    {
        $response = $this->actingAsUser()
            ->deleteJson('/api/users/account');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Account deleted successfully',
            ]);

        $this->assertDatabaseMissing('users', [
            'id' => $this->user->id,
        ]);
    }
} 