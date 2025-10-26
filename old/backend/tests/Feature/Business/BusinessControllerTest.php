<?php

namespace Tests\Feature\Business;

use Tests\TestCase;
use App\Models\User;
use App\Models\Business;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;

class BusinessControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $token;
    protected $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = Auth::login($this->user);
        $this->business = Business::factory()->create([
            'user_id' => $this->user->id,
        ]);
    }

    protected function actingAsUser()
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ]);
    }

    public function test_user_can_list_businesses()
    {
        // Create some businesses for the user
        $this->createBusiness(['user_id' => $this->user->id]);
        $this->createBusiness(['user_id' => $this->user->id]);
        $this->createBusiness(['user_id' => $this->user->id]);

        $response = $this->actingAsUser()
            ->getJson('/api/businesses');

        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'message',
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'description',
                    'type',
                    'address',
                    'city',
                    'state',
                    'country',
                    'postal_code',
                    'phone',
                    'email',
                    'website',
                    'status',
                    'verification_status',
                    'created_at',
                    'updated_at',
                ],
            ],
        ]);
    }

    public function test_user_can_create_business()
    {
        $businessData = [
            'name' => $this->faker->company,
            'description' => $this->faker->paragraph,
            'type' => $this->faker->randomElement(['retail', 'service', 'manufacturing']),
            'address' => $this->faker->address,
            'city' => $this->faker->city,
            'state' => $this->faker->state,
            'country' => $this->faker->country,
            'postal_code' => $this->faker->postcode,
            'phone' => $this->faker->phoneNumber,
            'email' => $this->faker->companyEmail,
            'website' => $this->faker->url,
        ];

        $response = $this->actingAsUser()
            ->postJson('/api/businesses', $businessData);

        $this->assertCreated($response);
        $this->assertJsonStructure($response, [
            'message',
            'data' => [
                'id',
                'name',
                'description',
                'type',
                'address',
                'city',
                'state',
                'country',
                'postal_code',
                'phone',
                'email',
                'website',
                'status',
                'verification_status',
                'created_at',
                'updated_at',
            ],
        ]);

        $this->assertDatabaseHas('businesses', [
            'user_id' => $this->user->id,
            'name' => $businessData['name'],
            'type' => $businessData['type'],
        ]);
    }

    public function test_user_can_view_business()
    {
        $response = $this->actingAsUser()
            ->getJson('/api/businesses/' . $this->business->id);

        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'business' => [
                'id',
                'name',
                'description',
                'status',
                'user',
                'wallet',
            ],
        ]);
    }

    public function test_user_can_update_business()
    {
        $business = $this->createBusiness([
            'user_id' => $this->user->id,
        ]);

        $updateData = [
            'name' => $this->faker->company,
            'description' => $this->faker->paragraph,
            'type' => $this->faker->randomElement(['retail', 'service', 'manufacturing']),
            'address' => $this->faker->address,
            'city' => $this->faker->city,
            'state' => $this->faker->state,
            'country' => $this->faker->country,
            'postal_code' => $this->faker->postcode,
            'phone' => $this->faker->phoneNumber,
            'email' => $this->faker->companyEmail,
            'website' => $this->faker->url,
        ];

        $response = $this->actingAsUser()
            ->putJson("/api/businesses/{$business->id}", $updateData);

        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'message',
            'data' => [
                'id',
                'name',
                'description',
                'type',
                'address',
                'city',
                'state',
                'country',
                'postal_code',
                'phone',
                'email',
                'website',
                'status',
                'verification_status',
                'created_at',
                'updated_at',
            ],
        ]);

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'name' => $updateData['name'],
            'type' => $updateData['type'],
        ]);
    }

    public function test_user_can_delete_business()
    {
        $business = $this->createBusiness([
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAsUser()
            ->deleteJson("/api/businesses/{$business->id}");

        $this->assertOk($response);
        $this->assertJsonFragment($response, [
            'message' => 'Business deleted successfully',
        ]);

        $this->assertDatabaseMissing('businesses', [
            'id' => $business->id,
        ]);
    }

    public function test_user_can_verify_business()
    {
        $response = $this->actingAsUser()
            ->postJson('/api/businesses/' . $this->business->id . '/verify');

        $this->assertOk($response);
        $this->assertJsonFragment($response, [
            'message' => 'Business verification request submitted',
        ]);
    }

    public function test_user_can_get_business_wallet()
    {
        $wallet = $this->createWallet([
            'business_id' => $this->business->id,
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/businesses/' . $this->business->id . '/wallet');

        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'wallet' => [
                'id',
                'balance',
                'currency',
                'status',
            ],
        ]);
    }

    public function test_user_can_get_business_transactions()
    {
        $wallet = $this->createWallet([
            'business_id' => $this->business->id,
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/businesses/' . $this->business->id . '/transactions');

        $this->assertOk($response);
        $this->assertJsonStructure($response, [
            'transactions' => [
                '*' => [
                    'id',
                    'type',
                    'amount',
                    'description',
                    'status',
                    'created_at',
                ],
            ],
        ]);
    }

    public function test_user_can_get_business_members()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/businesses/' . $this->business->id . '/members');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'members' => [
                    '*' => [
                        'id',
                        'email',
                        'first_name',
                        'last_name',
                        'role',
                        'status',
                    ],
                ],
            ]);
    }

    public function test_user_can_add_business_member()
    {
        $newUser = User::factory()->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/businesses/' . $this->business->id . '/members', [
            'user_id' => $newUser->id,
            'role' => 'employee',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Member added successfully',
            ]);
    }

    public function test_user_can_remove_business_member()
    {
        $member = User::factory()->create();
        $this->business->members()->attach($member->id, [
            'role' => 'employee',
            'status' => 'active',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson('/api/businesses/' . $this->business->id . '/members/' . $member->id);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Member removed successfully',
            ]);
    }

    public function test_user_can_update_business_member_role()
    {
        $member = User::factory()->create();
        $this->business->members()->attach($member->id, [
            'role' => 'employee',
            'status' => 'active',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson('/api/businesses/' . $this->business->id . '/members/' . $member->id . '/role', [
            'role' => 'manager',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Member role updated successfully',
            ]);
    }

    public function test_user_cannot_access_other_users_business()
    {
        $otherUser = $this->createUser();
        $business = $this->createBusiness([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAsUser()
            ->getJson("/api/businesses/{$business->id}");

        $this->assertForbidden($response);
    }

    public function test_user_cannot_update_other_users_business()
    {
        $otherUser = $this->createUser();
        $business = $this->createBusiness([
            'user_id' => $otherUser->id,
        ]);

        $updateData = [
            'name' => $this->faker->company,
        ];

        $response = $this->actingAsUser()
            ->putJson("/api/businesses/{$business->id}", $updateData);

        $this->assertForbidden($response);
    }

    public function test_user_cannot_delete_other_users_business()
    {
        $otherUser = $this->createUser();
        $business = $this->createBusiness([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAsUser()
            ->deleteJson("/api/businesses/{$business->id}");

        $this->assertForbidden($response);
    }
} 