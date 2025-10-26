<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\Contribution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ContributionControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $chapter;
    protected $member;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a user with a chapter
        $this->user = User::factory()->create();
        $this->chapter = Chapter::factory()->create();
        $this->user->update(['chapter_id' => $this->chapter->id]);

        // Create a member
        $this->member = Member::factory()->create([
            'chapter_id' => $this->chapter->id
        ]);
    }

    /** @test */
    public function it_can_list_contributions()
    {
        Contribution::factory()->count(3)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'uuid',
                            'chapter_id',
                            'member_id',
                            'type',
                            'amount',
                            'payment_method',
                            'status',
                            'created_at',
                            'updated_at'
                        ]
                    ],
                    'current_page',
                    'total'
                ]
            ]);
    }

    /** @test */
    public function it_can_create_a_contribution()
    {
        $contributionData = [
            'member_id' => $this->member->id,
            'type' => 'membership',
            'amount' => 100.00,
            'payment_method' => 'cash',
            'payment_reference' => 'REF123',
            'payment_date' => now()->format('Y-m-d'),
            'notes' => 'Test contribution'
        ];

        $response = $this->actingAs($this->user)
            ->postJson('/api/contributions', $contributionData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'uuid',
                    'chapter_id',
                    'member_id',
                    'type',
                    'amount',
                    'payment_method',
                    'status',
                    'created_at',
                    'updated_at'
                ]
            ]);

        $this->assertDatabaseHas('contributions', [
            'member_id' => $this->member->id,
            'type' => 'membership',
            'amount' => 100.00,
            'payment_method' => 'cash'
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_contribution()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/contributions', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['member_id', 'type', 'amount', 'payment_method', 'payment_date']);
    }

    /** @test */
    public function it_can_show_contribution_details()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/contributions/{$contribution->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'id',
                    'uuid',
                    'chapter_id',
                    'member_id',
                    'type',
                    'amount',
                    'payment_method',
                    'status',
                    'created_at',
                    'updated_at'
                ]
            ]);
    }

    /** @test */
    public function it_can_update_a_contribution()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id
        ]);

        $updateData = [
            'member_id' => $this->member->id,
            'type' => 'event',
            'amount' => 150.00,
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'REF456',
            'payment_date' => now()->format('Y-m-d'),
            'notes' => 'Updated contribution'
        ];

        $response = $this->actingAs($this->user)
            ->putJson("/api/contributions/{$contribution->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'uuid',
                    'chapter_id',
                    'member_id',
                    'type',
                    'amount',
                    'payment_method',
                    'status',
                    'created_at',
                    'updated_at'
                ]
            ]);

        $this->assertDatabaseHas('contributions', [
            'id' => $contribution->id,
            'type' => 'event',
            'amount' => 150.00,
            'payment_method' => 'bank_transfer'
        ]);
    }

    /** @test */
    public function it_can_delete_a_contribution()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/contributions/{$contribution->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message'
            ]);

        $this->assertSoftDeleted('contributions', ['id' => $contribution->id]);
    }

    /** @test */
    public function it_can_mark_contribution_as_completed()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'pending'
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/contributions/{$contribution->id}/complete");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('contributions', [
            'id' => $contribution->id,
            'status' => 'completed'
        ]);
    }

    /** @test */
    public function it_can_mark_contribution_as_failed()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'pending'
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/contributions/{$contribution->id}/fail");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('contributions', [
            'id' => $contribution->id,
            'status' => 'failed'
        ]);
    }

    /** @test */
    public function it_can_refund_a_completed_contribution()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'completed'
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/contributions/{$contribution->id}/refund");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('contributions', [
            'id' => $contribution->id,
            'status' => 'refunded'
        ]);
    }

    /** @test */
    public function it_cannot_refund_non_completed_contribution()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'pending'
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/contributions/{$contribution->id}/refund");

        $response->assertStatus(500)
            ->assertJsonStructure([
                'status',
                'message',
                'error'
            ]);
    }

    /** @test */
    public function it_can_get_contribution_statistics()
    {
        Contribution::factory()->count(5)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'completed'
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'total_contributions',
                    'total_amount',
                    'by_status',
                    'by_type',
                    'by_payment_method',
                    'monthly_stats'
                ]
            ]);
    }

    /** @test */
    public function it_can_search_contributions()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'payment_reference' => 'UNIQUE123'
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/search?query=UNIQUE123');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'uuid',
                        'chapter_id',
                        'member_id',
                        'type',
                        'amount',
                        'payment_method',
                        'status'
                    ]
                ]
            ]);
    }

    /** @test */
    public function it_can_get_contribution_types()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/types');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'value',
                        'label'
                    ]
                ]
            ]);
    }

    /** @test */
    public function it_can_get_payment_methods()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/payment-methods');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'value',
                        'label'
                    ]
                ]
            ]);
    }

    /** @test */
    public function it_can_get_contribution_statuses()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/statuses');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'value',
                        'label'
                    ]
                ]
            ]);
    }
} 