<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Business;
use App\Models\Wallet;
use App\Models\Chapter;
use App\Models\ChapterMember;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase, WithFaker;

    protected $user;
    protected $token;
    protected $business;
    protected $wallet;
    protected $chapter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = Auth::login($this->user);
        $this->business = Business::factory()->create([
            'user_id' => $this->user->id,
        ]);
        $this->wallet = Wallet::factory()->create([
            'user_id' => $this->user->id,
        ]);
        $this->chapter = Chapter::factory()->create();
    }

    protected function createUser(array $attributes = [])
    {
        return User::factory()->create($attributes);
    }

    protected function createBusiness(array $attributes = [])
    {
        return Business::factory()->create($attributes);
    }

    protected function createWallet(array $attributes = [])
    {
        return Wallet::factory()->create($attributes);
    }

    protected function createChapter(array $attributes = [])
    {
        return Chapter::factory()->create($attributes);
    }

    protected function createChapterMember(array $attributes = [])
    {
        return ChapterMember::factory()->create($attributes);
    }

    protected function actingAsUser(User $user = null)
    {
        $user = $user ?? $this->user;
        $token = Auth::login($user);
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ]);
    }

    protected function assertJsonStructure($response, $structure)
    {
        $response->assertJsonStructure($structure);
    }

    protected function assertJsonFragment($response, $data)
    {
        $response->assertJsonFragment($data);
    }

    protected function assertJsonMissing($response, $data)
    {
        $response->assertJsonMissing($data);
    }

    protected function assertValidationError($response, $field)
    {
        $response->assertStatus(422)
            ->assertJsonValidationErrors([$field]);
    }

    protected function assertForbidden($response)
    {
        $response->assertStatus(403);
    }

    protected function assertNotFound($response)
    {
        $response->assertStatus(404);
    }

    protected function assertUnauthorized($response)
    {
        $response->assertStatus(401);
    }

    protected function assertOk($response)
    {
        $response->assertStatus(200);
    }

    protected function assertCreated($response)
    {
        $response->assertStatus(201);
    }

    protected function assertNoContent($response)
    {
        $response->assertStatus(204);
    }
}
