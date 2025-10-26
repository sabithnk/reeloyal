<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\Contribution;
use Tests\Traits\CleanupDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ContributionManagementTest extends TestCase
{
    use RefreshDatabase, WithFaker, CleanupDatabase;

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
    public function it_can_filter_contributions_by_date_range()
    {
        // Create contributions with different dates
        $oldContribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'payment_date' => now()->subMonths(3)
        ]);

        $recentContribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'payment_date' => now()
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions?' . http_build_query([
                'start_date' => now()->subMonths(2)->format('Y-m-d'),
                'end_date' => now()->format('Y-m-d')
            ]));

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $recentContribution->id);
    }

    /** @test */
    public function it_can_filter_contributions_by_amount_range()
    {
        // Create contributions with different amounts
        $smallContribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'amount' => 50.00
        ]);

        $largeContribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'amount' => 500.00
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions?' . http_build_query([
                'min_amount' => 100.00,
                'max_amount' => 1000.00
            ]));

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $largeContribution->id);
    }

    /** @test */
    public function it_can_export_contributions_to_csv()
    {
        // Create some contributions
        Contribution::factory()->count(5)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/export');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="contributions.csv"');
    }

    /** @test */
    public function it_can_upload_contribution_receipt()
    {
        Storage::fake('public');

        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id
        ]);

        $file = UploadedFile::fake()->image('receipt.jpg');

        $response = $this->actingAs($this->user)
            ->postJson("/api/contributions/{$contribution->id}/receipt", [
                'receipt' => $file
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'receipt_path'
                ]
            ]);

        Storage::disk('public')->assertExists('contribution-receipts/' . $file->hashName());
    }

    /** @test */
    public function it_can_get_contribution_statistics_by_month()
    {
        // Create contributions for different months
        Contribution::factory()->count(3)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'payment_date' => now()->startOfMonth(),
            'amount' => 100.00
        ]);

        Contribution::factory()->count(2)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'payment_date' => now()->subMonth()->startOfMonth(),
            'amount' => 150.00
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/stats/monthly');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'current_month' => [
                        'count',
                        'total_amount'
                    ],
                    'previous_month' => [
                        'count',
                        'total_amount'
                    ]
                ]
            ])
            ->assertJsonPath('data.current_month.count', 3)
            ->assertJsonPath('data.current_month.total_amount', 300.00)
            ->assertJsonPath('data.previous_month.count', 2)
            ->assertJsonPath('data.previous_month.total_amount', 300.00);
    }

    /** @test */
    public function it_can_get_contribution_statistics_by_type()
    {
        // Create contributions of different types
        Contribution::factory()->count(3)->membership()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'amount' => 100.00
        ]);

        Contribution::factory()->count(2)->event()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'amount' => 150.00
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/stats/by-type');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'membership' => [
                        'count',
                        'total_amount'
                    ],
                    'event' => [
                        'count',
                        'total_amount'
                    ]
                ]
            ])
            ->assertJsonPath('data.membership.count', 3)
            ->assertJsonPath('data.membership.total_amount', 300.00)
            ->assertJsonPath('data.event.count', 2)
            ->assertJsonPath('data.event.total_amount', 300.00);
    }

    /** @test */
    public function it_can_get_contribution_statistics_by_payment_method()
    {
        // Create contributions with different payment methods
        Contribution::factory()->count(3)->cash()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'amount' => 100.00
        ]);

        Contribution::factory()->count(2)->bankTransfer()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'amount' => 150.00
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/stats/by-payment-method');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'cash' => [
                        'count',
                        'total_amount'
                    ],
                    'bank_transfer' => [
                        'count',
                        'total_amount'
                    ]
                ]
            ])
            ->assertJsonPath('data.cash.count', 3)
            ->assertJsonPath('data.cash.total_amount', 300.00)
            ->assertJsonPath('data.bank_transfer.count', 2)
            ->assertJsonPath('data.bank_transfer.total_amount', 300.00);
    }

    /** @test */
    public function it_can_get_top_contributors()
    {
        // Create multiple members with different contribution amounts
        $member1 = Member::factory()->create(['chapter_id' => $this->chapter->id]);
        $member2 = Member::factory()->create(['chapter_id' => $this->chapter->id]);
        $member3 = Member::factory()->create(['chapter_id' => $this->chapter->id]);

        // Create contributions for each member
        Contribution::factory()->count(3)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $member1->id,
            'amount' => 100.00
        ]);

        Contribution::factory()->count(2)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $member2->id,
            'amount' => 150.00
        ]);

        Contribution::factory()->count(1)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $member3->id,
            'amount' => 200.00
        ]);

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/top-contributors');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'member_id',
                        'member_name',
                        'total_contributions',
                        'total_amount'
                    ]
                ]
            ])
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function it_can_get_contribution_trends()
    {
        // Create contributions for the last 6 months
        for ($i = 0; $i < 6; $i++) {
            Contribution::factory()->count(2)->create([
                'chapter_id' => $this->chapter->id,
                'member_id' => $this->member->id,
                'payment_date' => now()->subMonths($i),
                'amount' => 100.00
            ]);
        }

        $response = $this->actingAs($this->user)
            ->getJson('/api/contributions/trends');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'monthly_trends' => [
                        '*' => [
                            'month',
                            'count',
                            'total_amount'
                        ]
                    ],
                    'type_trends' => [
                        '*' => [
                            'type',
                            'count',
                            'total_amount'
                        ]
                    ]
                ]
            ])
            ->assertJsonCount(6, 'data.monthly_trends');
    }
} 