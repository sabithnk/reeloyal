<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\Contribution;
use App\Services\ContributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ContributionServiceTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $service;
    protected $user;
    protected $chapter;
    protected $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ContributionService::class);
        $this->user = User::factory()->create();
        $this->chapter = Chapter::factory()->create();
        $this->user->update(['chapter_id' => $this->chapter->id]);
        $this->member = Member::factory()->create([
            'chapter_id' => $this->chapter->id
        ]);
    }

    /** @test */
    public function it_can_create_a_contribution()
    {
        $data = [
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'type' => 'membership',
            'amount' => 100.00,
            'payment_method' => 'cash',
            'payment_reference' => 'REF123',
            'payment_date' => now(),
            'notes' => 'Test contribution'
        ];

        $contribution = $this->service->create($data);

        $this->assertInstanceOf(Contribution::class, $contribution);
        $this->assertEquals($data['member_id'], $contribution->member_id);
        $this->assertEquals($data['type'], $contribution->type);
        $this->assertEquals($data['amount'], $contribution->amount);
        $this->assertEquals('pending', $contribution->status);
    }

    /** @test */
    public function it_can_update_a_contribution()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id
        ]);

        $updateData = [
            'type' => 'event',
            'amount' => 150.00,
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'REF456',
            'payment_date' => now(),
            'notes' => 'Updated contribution'
        ];

        $updatedContribution = $this->service->update($contribution, $updateData);

        $this->assertEquals($updateData['type'], $updatedContribution->type);
        $this->assertEquals($updateData['amount'], $updatedContribution->amount);
        $this->assertEquals($updateData['payment_method'], $updatedContribution->payment_method);
    }

    /** @test */
    public function it_can_delete_a_contribution()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id
        ]);

        $this->service->delete($contribution);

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

        $updatedContribution = $this->service->markAsCompleted($contribution);

        $this->assertEquals('completed', $updatedContribution->status);
    }

    /** @test */
    public function it_cannot_mark_completed_contribution_as_completed()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'completed'
        ]);

        $this->expectException(\Exception::class);
        $this->service->markAsCompleted($contribution);
    }

    /** @test */
    public function it_can_mark_contribution_as_failed()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'pending'
        ]);

        $updatedContribution = $this->service->markAsFailed($contribution);

        $this->assertEquals('failed', $updatedContribution->status);
    }

    /** @test */
    public function it_cannot_mark_failed_contribution_as_failed()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'failed'
        ]);

        $this->expectException(\Exception::class);
        $this->service->markAsFailed($contribution);
    }

    /** @test */
    public function it_can_refund_a_completed_contribution()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'completed'
        ]);

        $updatedContribution = $this->service->refund($contribution);

        $this->assertEquals('refunded', $updatedContribution->status);
    }

    /** @test */
    public function it_cannot_refund_non_completed_contribution()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'pending'
        ]);

        $this->expectException(\Exception::class);
        $this->service->refund($contribution);
    }

    /** @test */
    public function it_can_get_pending_contributions()
    {
        Contribution::factory()->count(3)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'pending'
        ]);

        $contributions = $this->service->getPendingContributions($this->chapter);

        $this->assertCount(3, $contributions);
        $contributions->each(function ($contribution) {
            $this->assertEquals('pending', $contribution->status);
        });
    }

    /** @test */
    public function it_can_get_completed_contributions()
    {
        Contribution::factory()->count(3)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'completed'
        ]);

        $contributions = $this->service->getCompletedContributions($this->chapter);

        $this->assertCount(3, $contributions);
        $contributions->each(function ($contribution) {
            $this->assertEquals('completed', $contribution->status);
        });
    }

    /** @test */
    public function it_can_get_failed_contributions()
    {
        Contribution::factory()->count(3)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'failed'
        ]);

        $contributions = $this->service->getFailedContributions($this->chapter);

        $this->assertCount(3, $contributions);
        $contributions->each(function ($contribution) {
            $this->assertEquals('failed', $contribution->status);
        });
    }

    /** @test */
    public function it_can_get_refunded_contributions()
    {
        Contribution::factory()->count(3)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'refunded'
        ]);

        $contributions = $this->service->getRefundedContributions($this->chapter);

        $this->assertCount(3, $contributions);
        $contributions->each(function ($contribution) {
            $this->assertEquals('refunded', $contribution->status);
        });
    }

    /** @test */
    public function it_can_get_contribution_statistics()
    {
        Contribution::factory()->count(5)->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'status' => 'completed',
            'amount' => 100.00
        ]);

        $stats = $this->service->getContributionStats($this->chapter);

        $this->assertEquals(5, $stats['total_contributions']);
        $this->assertEquals(500.00, $stats['total_amount']);
        $this->assertArrayHasKey('by_status', $stats);
        $this->assertArrayHasKey('by_type', $stats);
        $this->assertArrayHasKey('by_payment_method', $stats);
        $this->assertArrayHasKey('monthly_stats', $stats);
    }

    /** @test */
    public function it_can_search_contributions()
    {
        $contribution = Contribution::factory()->create([
            'chapter_id' => $this->chapter->id,
            'member_id' => $this->member->id,
            'payment_reference' => 'UNIQUE123'
        ]);

        $results = $this->service->searchContributions($this->chapter, 'UNIQUE123');

        $this->assertCount(1, $results);
        $this->assertEquals($contribution->id, $results->first()->id);
    }

    /** @test */
    public function it_returns_contribution_types()
    {
        $types = $this->service->getContributionTypes();

        $this->assertIsArray($types);
        $this->assertCount(5, $types);
        $this->assertArrayHasKey('value', $types[0]);
        $this->assertArrayHasKey('label', $types[0]);
    }

    /** @test */
    public function it_returns_payment_methods()
    {
        $methods = $this->service->getPaymentMethods();

        $this->assertIsArray($methods);
        $this->assertCount(5, $methods);
        $this->assertArrayHasKey('value', $methods[0]);
        $this->assertArrayHasKey('label', $methods[0]);
    }

    /** @test */
    public function it_returns_contribution_statuses()
    {
        $statuses = $this->service->getContributionStatuses();

        $this->assertIsArray($statuses);
        $this->assertCount(4, $statuses);
        $this->assertArrayHasKey('value', $statuses[0]);
        $this->assertArrayHasKey('label', $statuses[0]);
    }
} 